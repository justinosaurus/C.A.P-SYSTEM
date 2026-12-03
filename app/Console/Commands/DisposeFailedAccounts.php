<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\ApplicationStatusLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Step 6: accounts that FAILED are disposed within 30 days of result release. */
class DisposeFailedAccounts extends Command
{
    protected $signature = 'applications:dispose-failed';
    protected $description = 'Anonymize failed student accounts after the 30-day retention period while preserving workflow audit history';

    public function handle(): int
    {
        $count = 0;

        Application::with(['user.profile', 'documents', 'feeClearances'])
            ->where('stage', 'exam_failed')
            ->whereNotNull('dispose_at')
            ->where('dispose_at', '<=', now())
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->each(function (Application $application) use (&$count) {
                foreach ($application->documents as $doc) {
                    Storage::disk('local')->delete($doc->path);
                    $doc->delete();
                }
                foreach ($application->feeClearances as $fee) {
                    if ($fee->proof_path) {
                        Storage::disk('local')->delete($fee->proof_path);
                    }
                    $fee->update([
                        'proof_document_id' => null,
                        'proof_path' => null,
                        'proof_original_name' => null,
                        'reference_no' => null,
                        'payment_method' => null,
                        'notes' => null,
                        'waiver_reason' => null,
                    ]);
                }
                $user = $application->user;
                if (! $user) {
                    return;
                }

                $user->notifications()->delete();
                $user->profile()->delete();
                if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                    \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
                }
                $user->forceFill([
                    'name' => 'Anonymized applicant ' . $user->id,
                    'email' => 'disposed+' . $user->id . '@invalid.local',
                    'firebase_uid' => null,
                    'password' => Hash::make(Str::random(64)),
                    'is_active' => false,
                ])->save();
                $application->update(['cat_reference_no' => null]);
                ApplicationStatusLog::create([
                    'application_id' => $application->id,
                    'actor_role' => 'system',
                    'action' => 'failed_account_anonymized',
                    'from_stage' => $application->stage,
                    'to_stage' => $application->stage,
                    'old_values' => ['identity' => 'retained'],
                    'new_values' => ['identity' => 'anonymized', 'files_removed' => true],
                    'reason' => 'Retention period elapsed; applicant identity and uploaded files removed while preserving audit history.',
                    'created_at' => now(),
                ]);
                $count++;
            });

        $this->info("Disposed {$count} account(s).");

        return self::SUCCESS;
    }
}
