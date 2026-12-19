<?php

namespace App\Support\Journal;

use App\Models\JournalSubmission;

class ManuscriptCode
{
    public function ensure(JournalSubmission $submission): string
    {
        $existing = trim((string) $submission->manuscript_code);
        if ($existing !== '') {
            return $existing;
        }

        $code = $this->format($submission);
        $submission->forceFill(['manuscript_code' => $code])->save();

        return $code;
    }

    public function format(JournalSubmission $submission): string
    {
        $year = $submission->created_at?->format('Y') ?: now()->format('Y');
        $number = str_pad((string) $submission->id, 4, '0', STR_PAD_LEFT);

        return $this->prefix().'-'.$year.'-'.$number;
    }

    private function prefix(): string
    {
        foreach (['jocrams.manuscript_prefix', 'sec.manuscript_prefix'] as $key) {
            $value = config($key);
            if (is_string($value) && $value !== '') {
                return strtoupper($value);
            }
        }

        return 'MS';
    }
}
