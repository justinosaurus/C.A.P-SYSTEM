<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('academic_year', 20)->nullable()->after('course_applied');
            $table->string('term', 20)->nullable()->after('academic_year');
            $table->string('cat_reference_no', 100)->nullable()->after('term');
            $table->timestamp('cat_passed_at')->nullable()->after('cat_reference_no');
        });

        $now = now();
        foreach ([
            'registered' => ['eligibility_pending', ['cat_status' => 'pending_confirmation']],
            'approved' => ['accepted_for_clearance', []],
            'batched' => ['eligible_for_official_enrollment', [
                'eligible_for_official_enrollment_at' => $now,
                'prism_status' => 'pending',
            ]],
        ] as $oldStage => [$newStage, $extra]) {
            DB::table('applications')->where('stage', $oldStage)->orderBy('id')->chunkById(500, function ($applications) use ($oldStage, $newStage, $extra, $now) {
                foreach ($applications as $application) {
                    DB::table('applications')->where('id', $application->id)->update(array_merge($extra, [
                        'stage' => $newStage,
                        'stage_changed_at' => $now,
                    ]));
                    DB::table('application_status_logs')->insert([
                        'application_id' => $application->id,
                        'actor_user_id' => null,
                        'actor_role' => 'system',
                        'action' => 'legacy_stage_mapped',
                        'from_stage' => $oldStage,
                        'to_stage' => $newStage,
                        'old_values' => json_encode(['stage' => $oldStage]),
                        'new_values' => json_encode(array_merge(['stage' => $newStage], $extra)),
                        'reason' => $oldStage === 'registered'
                            ? 'Legacy registered stage mapped to eligibility_pending; CAT eligibility remains unconfirmed.'
                            : 'Legacy application stage mapped to the corresponding target workflow stage.',
                        'created_at' => $now,
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['academic_year', 'term', 'cat_reference_no', 'cat_passed_at']);
        });

        DB::table('applications')->where('stage', 'eligibility_pending')->update(['stage' => 'registered']);
        DB::table('applications')->where('stage', 'accepted_for_clearance')->update(['stage' => 'approved']);
        DB::table('applications')->where('stage', 'eligible_for_official_enrollment')->whereNull('officially_enrolled_at')->update(['stage' => 'batched']);
    }
};
