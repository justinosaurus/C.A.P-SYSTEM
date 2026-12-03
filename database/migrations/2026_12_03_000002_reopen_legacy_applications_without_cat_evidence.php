<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('applications')
            ->where('stage', 'eligible')
            ->where(function ($query) {
                $query->whereNull('cat_status')
                    ->orWhere('cat_status', '!=', 'passed')
                    ->orWhereNull('cat_reference_no');
            })
            ->orderBy('id')
            ->chunkById(500, function ($applications) use ($now) {
                foreach ($applications as $application) {
                    DB::table('applications')->where('id', $application->id)->update([
                        'stage' => 'eligibility_pending',
                        'cat_status' => 'pending_confirmation',
                        'stage_changed_at' => $now,
                    ]);
                    DB::table('application_status_logs')->insert([
                        'application_id' => $application->id,
                        'actor_role' => 'system',
                        'action' => 'legacy_cat_gate_reopened',
                        'from_stage' => 'eligible',
                        'to_stage' => 'eligibility_pending',
                        'old_values' => json_encode([
                            'stage' => 'eligible',
                            'cat_status' => $application->cat_status,
                            'cat_reference_no' => $application->cat_reference_no,
                        ]),
                        'new_values' => json_encode([
                            'stage' => 'eligibility_pending',
                            'cat_status' => 'pending_confirmation',
                        ]),
                        'reason' => 'Eligibility reopened because legacy CAT pass evidence was not recorded.',
                        'created_at' => $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('application_status_logs')
            ->where('action', 'legacy_cat_gate_reopened')
            ->orderBy('id')
            ->chunkById(500, function ($logs) {
                foreach ($logs as $log) {
                    DB::table('applications')
                        ->where('id', $log->application_id)
                        ->where('stage', 'eligibility_pending')
                        ->where('cat_status', 'pending_confirmation')
                        ->whereNull('cat_verified_at')
                        ->update([
                            'stage' => 'eligible',
                            'cat_status' => $log->old_values ? data_get(json_decode($log->old_values, true), 'cat_status') : null,
                            'stage_changed_at' => now(),
                        ]);
                }
                DB::table('application_status_logs')->whereIn('id', $logs->pluck('id'))->delete();
            });
    }
};
