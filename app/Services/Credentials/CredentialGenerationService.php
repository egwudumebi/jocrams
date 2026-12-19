<?php

namespace App\Services\Credentials;

use App\Enums\CredentialType;
use App\Enums\Visibility;
use App\Models\DigitalCredential;
use App\Models\MediaFile;
use App\Models\Member;
use App\Support\Auth\ProfileImageUrl;
use App\Support\Credentials\CardAsset;
use App\Support\Settings\SiteBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CredentialGenerationService
{
    public function issueMembershipCard(Member $member): DigitalCredential
    {
        $templateKey = $this->resolveMembershipCardTemplate($member);
        $title = $member->isSicamaMember()
            ? 'SICAMA Membership Card'
            : ($member->isSecMember() ? 'SEC Membership Card' : 'Membership Card');

        return $this->issue($member, CredentialType::MembershipCard, $title, $templateKey);
    }

    public function issueCertificate(Member $member, string $title, ?string $templateKey = null): DigitalCredential
    {
        $templateKey = $this->resolveCertificateTemplate($member, $templateKey);

        return $this->issue($member, CredentialType::Certificate, $title, $templateKey);
    }

    public function issueWelcomeLetter(Member $member, string $templateKey = 'welcome_letter'): DigitalCredential
    {
        $title = $member->isSicamaMember()
            ? 'SICAMA Official Welcome Letter'
            : ($member->isSecMember() ? 'SEC Official Welcome Letter' : 'Official Welcome Letter');

        return $this->issue($member, CredentialType::WelcomeLetter, $title, $templateKey);
    }

    private function resolveMembershipCardTemplate(Member $member): string
    {
        if ($member->isSicamaMember()) {
            return 'sicama_membership_card';
        }

        if ($member->isSecMember()) {
            return 'sec_membership_card';
        }

        return $member->membershipCardTemplateKey();
    }

    private function resolveCertificateTemplate(Member $member, ?string $templateKey): string
    {
        if ($member->isSicamaMember()) {
            return 'sicama_certificate';
        }

        if ($member->isSecMember()) {
            return 'sec_certificate';
        }

        return $templateKey ?: 'certificate';
    }

    public function issue(Member $member, CredentialType $type, string $title, string $templateKey): DigitalCredential
    {
        $token = Str::random(64);
        $verifyUrl = url("/api/v1/public/verify/{$token}");
        $publicVerifyUrl = url("/verify/{$token}");

        [$qrImage, $qrMime] = $this->qrCodeDataUri($publicVerifyUrl);

        $pdf = $this->makePdf(
            templateKey: $templateKey,
            viewData: $this->viewData(
                member: $member->load('user.profile', 'tier'),
                title: $title,
                verifyUrl: $verifyUrl,
                publicVerifyUrl: $publicVerifyUrl,
                qrImage: $qrImage,
                qrMime: $qrMime,
                issuedAt: now(),
                expiresAt: $member->expires_at,
            ),
        );

        $filename = Str::uuid().'.pdf';
        $path = "credentials/{$member->uuid}/{$filename}";
        $disk = config('downloads.private_disk', 'local');

        Storage::disk($disk)->put($path, $pdf->output());

        $mediaFile = MediaFile::query()->create([
            'uploaded_by' => $member->user_id,
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'original_filename' => "{$title}.pdf",
            'mime_type' => 'application/pdf',
            'size' => Storage::disk($disk)->size($path),
            'collection' => 'credentials',
            'visibility' => Visibility::Private,
            'mediable_type' => Member::class,
            'mediable_id' => $member->id,
        ]);

        return DigitalCredential::query()->create([
            'member_id' => $member->id,
            'type' => $type,
            'title' => $title,
            'template_key' => $templateKey,
            'verification_token' => $token,
            'file_media_id' => $mediaFile->id,
            'issued_at' => now(),
            'expires_at' => $member->expires_at,
            'metadata' => ['verify_url' => $verifyUrl],
        ]);
    }

    public function renderPdf(DigitalCredential $credential): \Barryvdh\DomPDF\PDF
    {
        $credential->loadMissing(['member.user.profile', 'member.tier']);
        $member = $credential->member;
        $templateKey = $this->resolveTemplateKeyForCredential($credential);
        $publicVerifyUrl = url("/verify/{$credential->verification_token}");

        [$qrImage, $qrMime] = $this->qrCodeDataUri($publicVerifyUrl);

        return $this->makePdf(
            templateKey: $templateKey,
            viewData: $this->viewData(
                member: $member,
                title: $credential->title,
                verifyUrl: $credential->metadata['verify_url'] ?? url("/api/v1/public/verify/{$credential->verification_token}"),
                publicVerifyUrl: $publicVerifyUrl,
                qrImage: $qrImage,
                qrMime: $qrMime,
                issuedAt: $credential->issued_at ?? now(),
                expiresAt: $credential->expires_at ?? $member->expires_at,
            ),
        );
    }

    private function resolveTemplateKeyForCredential(DigitalCredential $credential): string
    {
        $member = $credential->member;
        $type = $credential->type instanceof CredentialType
            ? $credential->type
            : CredentialType::from((string) $credential->type);

        return match ($type) {
            CredentialType::MembershipCard => $this->resolveMembershipCardTemplate($member),
            CredentialType::Certificate => $this->resolveCertificateTemplate($member, $credential->template_key),
            default => (string) $credential->template_key,
        };
    }

    public function downloadResponse(DigitalCredential $credential): \Illuminate\Http\Response
    {
        $filename = Str::slug($credential->title).'.pdf';

        return $this->renderPdf($credential)->download($filename);
    }

    public function refreshStoredFile(DigitalCredential $credential): DigitalCredential
    {
        $credential->loadMissing(['member.user.profile', 'member.tier', 'file']);
        $templateKey = $this->resolveTemplateKeyForCredential($credential);
        $pdfOutput = $this->renderPdf($credential)->output();

        if ($credential->template_key !== $templateKey) {
            $credential->update(['template_key' => $templateKey]);
        }

        $media = $credential->file;

        if ($media) {
            Storage::disk($media->disk)->put($media->path, $pdfOutput);
            $media->update(['size' => strlen($pdfOutput)]);

            return $credential->fresh(['file', 'member.tier']);
        }

        return $credential->fresh(['file', 'member.tier']);
    }

    public function verify(string $token, ?string $ip = null, ?string $userAgent = null): array
    {
        $credential = DigitalCredential::query()
            ->where('verification_token', $token)
            ->with(['member.user', 'member.tier'])
            ->first();

        if (! $credential) {
            return ['valid' => false, 'result' => 'not_found', 'credential' => null];
        }

        $valid = $credential->isValid() && $credential->member->isActive();
        $result = $valid ? 'valid' : ($credential->revoked_at ? 'revoked' : 'expired');

        $credential->verifications()->create([
            'result' => $result,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'verified_at' => now(),
        ]);

        return [
            'valid' => $valid,
            'result' => $result,
            'credential' => $credential,
        ];
    }

    /** @return array<string, mixed> */
    private function viewData(
        Member $member,
        string $title,
        string $verifyUrl,
        string $publicVerifyUrl,
        string $qrImage,
        string $qrMime,
        \DateTimeInterface $issuedAt,
        ?\DateTimeInterface $expiresAt,
    ): array {
        $logoDataUri = SiteBranding::logoDataUri()
            ?? CardAsset::publicImageDataUri('images/sicama-logo.png');

        $validUntil = $expiresAt ?? $member->expires_at;
        $role = $member->cardRoleTitle() ?: 'Member';

        return [
            'member' => $member,
            'title' => $title,
            'verifyUrl' => $verifyUrl,
            'publicVerifyUrl' => $publicVerifyUrl,
            'qrImage' => $qrImage,
            'qrMime' => $qrMime,
            'siteName' => $member->isSicamaMember() ? 'SICAMA' : SiteBranding::siteName(),
            'logoDataUri' => $logoDataUri,
            'profileImageDataUri' => ProfileImageUrl::dataUriForUser($member->user),
            'issuedAt' => $issuedAt,
            'expiresAt' => $expiresAt,
            'cardRoleTitle' => $role,
            'certificateRole' => $role,
            'validUntilLabel' => $validUntil
                ? CardAsset::ordinalDayMonthYear($validUntil)
                : 'No expiry date',
            'certificateDatedLabel' => CardAsset::datedThisDayLabel($issuedAt),
            'membershipPeriodLabel' => CardAsset::membershipPeriodLabel($issuedAt, $validUntil),
            'certificateBadgeNumberHtml' => CardAsset::certificateBadgeNumberHtml(
                (string) $member->membership_number
            ),
            'certificateBgDataUri' => CardAsset::publicImageDataUri('images/credentials/sicama-certificate-bg.jpg'),
            'chairmanSignatureDataUri' => CardAsset::publicImageDataUri('images/signatures/bot-chairman.png'),
            'presidentSignatureDataUri' => CardAsset::publicImageDataUri('images/signatures/president.png'),
        ];
    }

    /** @param  array<string, mixed>  $viewData */
    private function makePdf(string $templateKey, array $viewData): \Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView('credentials.'.$templateKey, $viewData);

        if (in_array($templateKey, ['sicama_membership_card', 'sec_membership_card'], true)) {
            // Match the physical association card PDF page size (pts).
            // Slightly taller than the physical card to avoid DomPDF bottom-edge clipping.
            $pdf->setPaper([0.0, 0.0, 242.64, 155.0], 'portrait');
        }

        if (in_array($templateKey, ['sicama_certificate', 'sec_certificate'], true)) {
            // Official association certificate is landscape letter-like (864×612 pt).
            $pdf->setPaper([0.0, 0.0, 864.0, 612.0], 'landscape');
        }

        return $pdf;
    }

    /** @return array{0: string, 1: string} */
    private function qrCodeDataUri(string $url): array
    {
        if (extension_loaded('imagick')) {
            return [
                base64_encode(QrCode::format('png')->size(160)->margin(1)->generate($url)),
                'image/png',
            ];
        }

        return [
            base64_encode(QrCode::format('svg')->size(160)->margin(1)->generate($url)),
            'image/svg+xml',
        ];
    }
}
