<?php

namespace App\Console\Commands;

use App\Enums\CredentialType;
use App\Models\DigitalCredential;
use App\Models\User;
use App\Services\Credentials\MembershipCredentialPackDeliveryService;
use Illuminate\Console\Command;

class ResendMembershipCredentialPackEmailCommand extends Command
{
    protected $signature = 'membership:resend-credential-pack-email {email : The member login email}';

    protected $description = 'Resend the membership credential pack email (ID card, certificate, welcome letter PDFs)';

    public function handle(MembershipCredentialPackDeliveryService $delivery): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user?->member) {
            $this->error('No member record found for that email.');

            return self::FAILURE;
        }

        $member = $user->member->load(['user.profile', 'tier']);

        $credentials = DigitalCredential::query()
            ->where('member_id', $member->id)
            ->whereNull('revoked_at')
            ->whereIn('type', [
                CredentialType::MembershipCard,
                CredentialType::Certificate,
                CredentialType::WelcomeLetter,
            ])
            ->with('file')
            ->get()
            ->all();

        if ($credentials === []) {
            $this->error('Member has no active credential pack documents to attach.');

            return self::FAILURE;
        }

        $organization = strtolower((string) data_get($member->metadata, 'organization', 'sicama'));
        if (! in_array($organization, ['sicama', 'sec'], true)) {
            $organization = 'sicama';
        }

        $delivery->send($member, $credentials, $organization);

        $this->info("Credential pack email sent to {$email}.");

        return self::SUCCESS;
    }
}
