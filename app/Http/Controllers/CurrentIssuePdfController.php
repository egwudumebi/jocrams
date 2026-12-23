<?php

namespace App\Http\Controllers;

use App\Enums\Visibility;
use App\Models\Download;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CurrentIssuePdfController extends Controller
{
    public static function resolveDownload(): ?Download
    {
        $baseQuery = Download::query()
            ->where('is_active', true)
            ->where('visibility', Visibility::Public)
            ->with('mediaFile')
            ->whereHas('mediaFile', fn ($q) => $q->where('mime_type', 'application/pdf'))
            ->latest('published_at')
            ->latest('id');

        $matched = (clone $baseQuery)
            ->where(function ($q): void {
                $q->where('title', 'like', '%Complete%')
                    ->orWhere('slug', 'like', '%complete%')
                    ->orWhere('title', 'like', '%Issue%');
            })
            ->first();

        return $matched ?? $baseQuery->first();
    }

    public function __invoke(): BinaryFileResponse
    {
        $download = self::resolveDownload();

        abort_if(! $download || ! $download->mediaFile, 404, 'Complete issue PDF is not available yet.');

        $media = $download->mediaFile;
        $disk = $media->disk ?: 'local';

        abort_unless(Storage::disk($disk)->exists($media->path), 404, 'Complete issue PDF file not found.');

        $download->increment('download_count');

        $filename = $media->original_filename ?: ($download->slug.'.pdf');
        $path = Storage::disk($disk)->path($media->path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
