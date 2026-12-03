<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationStatusLog;
use App\Models\Appointment;
use App\Models\Document;
use App\Models\FeeClearance;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\ApplicationWorkflow;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkflowGatesTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(string $stage = 'eligible'): array
    {
        $user = User::create([
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'password',
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ]);
        StudentProfile::create([
            'user_id' => $user->id,
            'first_name' => 'Student',
            'last_name' => 'One',
            'birthdate' => '2000-01-01',
            'sex' => 'Male',
            'contact_number' => '09170000000',
            'address' => 'Test Address',
            'student_status' => 'Freshman',
            'course_applied' => 'BSIT',
        ]);
        $application = Application::create([
            'user_id' => $user->id,
            'stage' => $stage,
            'stage_changed_at' => now(),
            'cat_status' => $stage === 'eligibility_pending' ? 'pending_confirmation' : 'passed',
        ]);
        return [$user, $application->fresh()];
    }

    private function makeStaff(string $role = User::ROLE_ADMISSIONS_ADMIN): User
    {
        return User::create([
            'name' => 'Staff User',
            'email' => $role . '@example.com',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_requirements_upload_does_not_auto_approve_or_advance_to_approved(): void
    {
        Storage::fake('local');
        [$user, $application] = $this->makeStudent('eligible');

        $response = $this->actingAs($user)->post(route('student.requirements.store'), [
            'files' => [
                'Admission Test Result' => UploadedFile::fake()->create('atr.pdf', 100, 'application/pdf'),
            ],
        ]);

        $response->assertRedirect();
        $application->refresh();
        $this->assertSame('eligible', $application->stage);
        $doc = $application->documents()->first();
        $this->assertNotNull($doc);
        $this->assertSame(Document::STATUS_UPLOADED, $doc->status);
    }

    public function test_interview_cannot_be_scheduled_before_exam_passed(): void
    {
        [$user, $application] = $this->makeStudent('requirements_approved');

        $response = $this->actingAs($user)->get(route('student.appointments.create', 'interview'));
        $response->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_prism_handoff_requires_fee_clearance_and_is_idempotent(): void
    {
        $staff = $this->makeStaff(User::ROLE_PRISM_ENCODER);
        [$student, $application] = $this->makeStudent('eligible');
        $application->update(['stage' => 'eligible_for_official_enrollment', 'prism_status' => 'pending']);

        FeeClearance::create(['application_id' => $application->id, 'fee_type' => FeeClearance::DEPARTMENT, 'label' => 'Department Fee', 'status' => 'verified_paid', 'currency' => 'PHP']);
        FeeClearance::create(['application_id' => $application->id, 'fee_type' => FeeClearance::INSURANCE, 'label' => 'Insurance Fee', 'status' => 'unpaid', 'currency' => 'PHP']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ApplicationWorkflow::class)->markOfficiallyEnrolled($application, $staff, 'PRISM-001');
    }

    public function test_prism_handoff_is_idempotent_for_same_reference(): void
    {
        $staff = $this->makeStaff(User::ROLE_PRISM_ENCODER);
        [$student, $application] = $this->makeStudent('eligible');
        $application->update(['stage' => 'eligible_for_official_enrollment', 'prism_status' => 'pending']);
        FeeClearance::create(['application_id' => $application->id, 'fee_type' => FeeClearance::DEPARTMENT, 'label' => 'Department Fee', 'status' => 'verified_paid', 'currency' => 'PHP']);
        FeeClearance::create(['application_id' => $application->id, 'fee_type' => FeeClearance::INSURANCE, 'label' => 'Insurance Fee', 'status' => 'waived', 'currency' => 'PHP']);

        $workflow = app(ApplicationWorkflow::class);
        $first = $workflow->markOfficiallyEnrolled($application->fresh(), $staff, 'PRISM-001');
        $second = $workflow->markOfficiallyEnrolled($first->fresh(), $staff, 'PRISM-001');

        $this->assertSame('officially_enrolled', $second->stage);
        $this->assertSame('PRISM-001', $second->prism_reference_no);
    }

    public function test_cat_confirmation_requires_a_reference_even_if_a_timestamp_is_supplied(): void
    {
        $staff = $this->makeStaff(User::ROLE_ADMISSIONS_STAFF);
        [$student, $application] = $this->makeStudent('eligibility_pending');
        $workflow = app(ApplicationWorkflow::class);

        try {
            $workflow->confirmEligibility($application, $staff, ['cat_verified_at' => now()]);
            $this->fail('Eligibility should require a CAT reference.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cat_reference_no', $exception->errors());
        }

        $this->assertSame('eligibility_pending', $application->fresh()->stage);
        $confirmed = $workflow->confirmEligibility($application->fresh(), $staff, ['cat_reference_no' => 'CAT-2026-0042']);
        $this->assertSame('eligible', $confirmed->stage);
        $this->assertSame('CAT-2026-0042', $confirmed->cat_reference_no);
        $this->assertDatabaseHas('application_status_logs', [
            'application_id' => $application->id,
            'action' => 'cat_eligibility_confirmed',
        ]);
    }

    public function test_workflow_rejects_unlisted_stage_changes(): void
    {
        $encoder = $this->makeStaff(User::ROLE_PRISM_ENCODER);
        [$student, $application] = $this->makeStudent('eligible');

        $this->expectException(\App\Exceptions\WorkflowException::class);
        app(ApplicationWorkflow::class)->transition(
            $application,
            'officially_enrolled',
            $encoder,
            'invalid_direct_enrollment'
        );
    }

    public function test_inactive_accounts_cannot_access_student_routes(): void
    {
        [$student, $application] = $this->makeStudent();
        $student->update(['is_active' => false]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }

    public function test_prism_encoder_cannot_download_requirement_documents(): void
    {
        $encoder = $this->makeStaff(User::ROLE_PRISM_ENCODER);
        [$student, $application] = $this->makeStudent();
        $document = $application->documents()->create([
            'label' => 'Admission Test Result',
            'path' => 'requirements/1/result.pdf',
            'original_name' => 'result.pdf',
            'status' => Document::STATUS_APPROVED,
        ]);

        $this->actingAs($encoder)
            ->get(route('admin.documents.show', $document))
            ->assertForbidden();
    }

    public function test_fee_payment_verification_requires_an_audit_note(): void
    {
        $staff = $this->makeStaff(User::ROLE_ADMISSIONS_STAFF);
        [$student, $application] = $this->makeStudent('accepted_for_clearance');
        $fee = FeeClearance::create([
            'application_id' => $application->id,
            'fee_type' => FeeClearance::DEPARTMENT,
            'label' => 'Department Fee',
            'status' => 'unpaid',
            'currency' => 'PHP',
        ]);

        $this->actingAs($staff)
            ->patch(route('admin.applications.fees.verify', [$application, $fee]), ['status' => 'verified_paid'])
            ->assertSessionHasErrors('notes');

        $this->assertSame('unpaid', $fee->fresh()->status);
    }

    public function test_student_cannot_reset_a_cleared_fee_by_submitting_new_proof(): void
    {
        [$student, $application] = $this->makeStudent('accepted_for_clearance');
        $fee = FeeClearance::create([
            'application_id' => $application->id,
            'fee_type' => FeeClearance::DEPARTMENT,
            'label' => 'Department Fee',
            'status' => 'verified_paid',
            'currency' => 'PHP',
            'verified_by' => $student->id,
            'verified_at' => now(),
        ]);

        try {
            app(ApplicationWorkflow::class)->submitFeeProof($application, $fee, $student, ['reference_no' => 'NEW-RECEIPT']);
            $this->fail('A cleared fee should not be reset by student submission.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fee', $exception->errors());
        }

        $this->assertSame('verified_paid', $fee->fresh()->status);
    }

    public function test_exam_result_release_only_returns_newly_released_applications(): void
    {
        $staff = $this->makeStaff(User::ROLE_ADMISSIONS_ADMIN);
        [$student, $application] = $this->makeStudent('exam_scheduled');
        $application->update(['exam_result' => 'passed']);
        $workflow = app(ApplicationWorkflow::class);

        $this->assertSame([$application->id], $workflow->releaseExamResults($staff));
        $this->assertSame([], $workflow->releaseExamResults($staff));
        $this->assertSame('exam_passed', $application->fresh()->stage);
        $this->assertSame(1, ApplicationStatusLog::where('application_id', $application->id)
            ->where('action', 'exam_result_released')->count());
    }

    public function test_resubmitting_requirements_keeps_old_rejected_versions_unchanged(): void
    {
        [$student, $application] = $this->makeStudent('requirements_returned');
        $labels = config('cics.requirements.Freshman');
        $oldRejected = null;
        $latestUploaded = null;

        foreach ($labels as $label) {
            if ($label === 'Admission Test Result') {
                $oldRejected = $application->documents()->create([
                    'label' => $label,
                    'path' => 'requirements/1/old.pdf',
                    'original_name' => 'old.pdf',
                    'version' => 1,
                    'status' => Document::STATUS_REJECTED,
                ]);
                $latestUploaded = $application->documents()->create([
                    'label' => $label,
                    'path' => 'requirements/1/new.pdf',
                    'original_name' => 'new.pdf',
                    'version' => 2,
                    'status' => Document::STATUS_UPLOADED,
                ]);
                continue;
            }
            $application->documents()->create([
                'label' => $label,
                'path' => 'requirements/1/' . str()->slug($label) . '.pdf',
                'original_name' => str()->slug($label) . '.pdf',
                'status' => Document::STATUS_APPROVED,
            ]);
        }

        app(ApplicationWorkflow::class)->submitRequirements($application, $student);

        $this->assertSame(Document::STATUS_REJECTED, $oldRejected->fresh()->status);
        $this->assertSame(Document::STATUS_SUBMITTED, $latestUploaded->fresh()->status);
        $this->assertSame('requirements_submitted', $application->fresh()->stage);
    }

    public function test_failed_account_disposal_anonymizes_and_preserves_audit_history(): void
    {
        Storage::fake('local');
        [$student, $application] = $this->makeStudent('exam_failed');
        $application->update(['dispose_at' => now()->subDay()]);
        $documentPath = 'requirements/' . $application->id . '/result.pdf';
        $proofPath = 'fee-proofs/' . $application->id . '/receipt.pdf';
        Storage::disk('local')->put($documentPath, 'requirement');
        Storage::disk('local')->put($proofPath, 'receipt');
        $application->documents()->create([
            'label' => 'Admission Test Result',
            'path' => $documentPath,
            'original_name' => 'result.pdf',
        ]);
        FeeClearance::create([
            'application_id' => $application->id,
            'fee_type' => FeeClearance::DEPARTMENT,
            'label' => 'Department Fee',
            'status' => 'unpaid',
            'currency' => 'PHP',
            'proof_path' => $proofPath,
            'proof_original_name' => 'receipt.pdf',
        ]);
        ApplicationStatusLog::create([
            'application_id' => $application->id,
            'actor_user_id' => null,
            'actor_role' => 'system',
            'action' => 'prior_audit_entry',
            'from_stage' => 'exam_scheduled',
            'to_stage' => 'exam_failed',
            'created_at' => now(),
        ]);

        Artisan::call('applications:dispose-failed');

        $this->assertDatabaseHas('applications', ['id' => $application->id, 'stage' => 'exam_failed']);
        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->profile);
        $this->assertDatabaseHas('application_status_logs', ['application_id' => $application->id, 'action' => 'prior_audit_entry']);
        $this->assertDatabaseHas('application_status_logs', ['application_id' => $application->id, 'action' => 'failed_account_anonymized']);
        $this->assertSame(0, $application->documents()->count());
        $this->assertNull($application->feeClearances()->first()->proof_path);
        Storage::disk('local')->assertMissing($documentPath);
        Storage::disk('local')->assertMissing($proofPath);
    }
}
