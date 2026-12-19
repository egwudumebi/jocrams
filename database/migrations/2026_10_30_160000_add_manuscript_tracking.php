<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_submissions', function (Blueprint $table): void {
            $table->string('manuscript_code', 40)->nullable()->unique()->after('slug');
        });

        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->string('manuscript_id', 40)->nullable()->after('event');
            $table->index('manuscript_id');
        });

        $prefix = strtoupper((string) (config('jocrams.manuscript_prefix') ?: config('sec.manuscript_prefix') ?: 'MS'));

        foreach (DB::table('journal_submissions')->orderBy('id')->cursor() as $row) {
            if (filled($row->manuscript_code ?? null)) {
                continue;
            }

            $year = filled($row->created_at ?? null) ? substr((string) $row->created_at, 0, 4) : now()->format('Y');
            DB::table('journal_submissions')->where('id', $row->id)->update([
                'manuscript_code' => sprintf('%s-%s-%04d', $prefix, $year, $row->id),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->dropIndex(['manuscript_id']);
            $table->dropColumn('manuscript_id');
        });

        Schema::table('journal_submissions', function (Blueprint $table): void {
            $table->dropUnique(['manuscript_code']);
            $table->dropColumn('manuscript_code');
        });
    }
};
