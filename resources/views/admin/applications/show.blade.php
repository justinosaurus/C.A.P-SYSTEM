@extends('layouts.app')
@section('title', $application->user->name)
@section('content')
@php
    $p = $application->user->profile;
    $catEvidence = $application->documents->where('requirement_key', 'cat_pass_evidence')->sortByDesc('id')->first();
    $actor = auth()->user();
    $canReview = $actor->canReviewRequirements();
    $canEvaluate = $actor->canRecordEvaluation();
    $canEncode = $actor->canEncodePrism();
    $displayStage = match ($application->stage) {
        'prism_pending' => 'Enrollment in progress',
        'officially_enrolled' => 'Enrolled',
        default => $application->stage_label,
    };
    $enrollmentStatus = match ($application->prism_status) {
        'pending' => 'In progress',
        'encoded' => 'Enrolled',
        default => 'Not ready',
    };
    $phase = match (true) {
        in_array($application->stage, ['eligibility_pending', 'eligible'], true) => ['number' => 1, 'label' => 'CAT eligibility'],
        in_array($application->stage, ['requirements_submitted', 'requirements_in_review', 'requirements_returned', 'requirements_approved'], true) => ['number' => 2, 'label' => 'Requirements'],
        in_array($application->stage, ['exam_scheduled', 'exam_passed', 'exam_failed'], true) => ['number' => 3, 'label' => 'CICS exam'],
        in_array($application->stage, ['interview_scheduled', 'not_approved'], true) => ['number' => 4, 'label' => 'Interview'],
        $application->stage === 'accepted_for_clearance' => ['number' => 5, 'label' => 'Fee clearance'],
        in_array($application->stage, ['eligible_for_official_enrollment', 'prism_pending', 'officially_enrolled'], true) => ['number' => 6, 'label' => 'Enrollment'],
        default => ['number' => 7, 'label' => 'Closed'],
    };
    $stageTone = in_array($application->stage, ['officially_enrolled'], true) ? 'complete' : (in_array($application->stage, ['exam_failed', 'not_approved', 'closed_rejected', 'closed_ineligible', 'closed_failed', 'closed_withdrawn', 'closed_expired'], true) ? 'closed' : 'attention');
    $nextAction = match ($application->stage) {
        'eligibility_pending' => $catEvidence ? 'Review the uploaded CAT result and record its reference.' : 'Waiting for the applicant to upload CAT pass evidence.',
        'eligible' => 'Waiting for the applicant to upload and submit requirements.',
        'requirements_submitted', 'requirements_in_review' => 'Review every current document and save the decisions together.',
        'requirements_returned' => 'Waiting for the applicant to replace the returned documents.',
        'requirements_approved' => 'Waiting for the applicant to schedule the CICS exam.',
        'exam_scheduled' => $application->exam_result ? 'Release the saved exam result to the applicant.' : 'Record the exam result after evaluation.',
        'exam_passed' => 'Waiting for the applicant to schedule an interview.',
        'exam_failed' => 'Evaluation ended because the applicant did not pass the exam.',
        'interview_scheduled' => 'Record the interview decision and notes.',
        'accepted_for_clearance' => 'Verify both fee clearances or record an authorized waiver.',
        'not_approved' => 'Evaluation ended. Review the audit history for the decision.',
        'eligible_for_official_enrollment' => 'College staff can begin recording enrollment.',
        'prism_pending' => 'Record the enrollment reference when processing is complete.',
        'officially_enrolled' => 'Enrollment is complete.',
        default => 'This application is closed. Review the audit history for details.',
    };
    $needsStaffAction = match ($application->stage) {
        'eligibility_pending' => $canReview && $catEvidence !== null,
        'requirements_submitted', 'requirements_in_review', 'accepted_for_clearance' => $canReview,
        'exam_scheduled', 'interview_scheduled' => $canEvaluate,
        'eligible_for_official_enrollment', 'prism_pending' => $canEncode,
        default => false,
    };
    if (in_array($application->stage, ['eligibility_pending', 'requirements_submitted', 'requirements_in_review', 'accepted_for_clearance'], true) && !$canReview) {
        $nextAction = 'Waiting for admissions staff to complete this step.';
    } elseif (in_array($application->stage, ['exam_scheduled', 'interview_scheduled'], true) && !$canEvaluate) {
        $nextAction = 'Waiting for evaluation staff to complete this step.';
    } elseif (in_array($application->stage, ['eligible_for_official_enrollment', 'prism_pending'], true) && !$canEncode) {
        $nextAction = 'Waiting for authorized enrollment staff to complete this step.';
    }
    $isClosedStage = $phase['number'] === 7;
@endphp
<p><a href="{{ route('admin.applications.index') }}">← All applications</a></p>

<section class="stage-summary {{ $stageTone }} {{ $needsStaffAction ? 'needs-attention' : '' }}" aria-labelledby="stage-summary-title">
    <div class="stage-summary-top">
        <div><p class="eyebrow">{{ $isClosedStage ? 'Application workflow closed' : 'Application stage · Phase '.$phase['number'].' of 6' }}</p><h1 id="stage-summary-title">{{ $phase['label'] }}</h1></div>
        <span class="badge {{ $needsStaffAction ? 'warn' : ($stageTone === 'complete' ? 'ok' : ($stageTone === 'closed' ? 'bad' : '')) }}">{{ $displayStage }}</span>
    </div>
    @if(!$isClosedStage)
    <ol class="stage-progress" aria-label="Application workflow progress">
        @foreach (['CAT eligibility', 'Requirements', 'CICS exam', 'Interview', 'Fee clearance', 'Enrollment'] as $stepIndex => $stepLabel)
            <li class="{{ $stepIndex + 1 < $phase['number'] ? 'is-done' : ($stepIndex + 1 === $phase['number'] ? 'is-current' : '') }}"><span>{{ $stepIndex + 1 }}</span>{{ $stepLabel }}</li>
        @endforeach
    </ol>
    @endif
    <div class="stage-next"><strong>{{ $needsStaffAction ? 'Staff action needed' : 'What happens next' }}</strong><p>{{ $nextAction }}</p></div>
</section>

<div class="grid">
    <section class="card {{ $application->stage === 'eligibility_pending' && $canReview ? 'needs-attention' : '' }}">
        <h3>Applicant overview</h3>
        <h2>{{ $p?->full_name ?? $application->user->name }}</h2>
        <p>{{ $p?->student_status }} · {{ $p?->course_applied }}@unless($canEncode && !$canReview && !$canEvaluate)<br>{{ $application->user->email }}@endunless</p>
        @if($canReview || $canEvaluate)
            <p>{{ $p?->contact_number }}<br>{{ $p?->address }}</p>
            <p class="muted">CAT: {{ $application->cat_status ?? '—' }} {{ $application->cat_reference_no ? ' · Ref '.$application->cat_reference_no : '' }}</p>
            <p>CAT pass evidence: @if($catEvidence)<a href="{{ route('admin.documents.show', $catEvidence) }}" target="_blank" rel="noopener">{{ $catEvidence->original_name }}</a> <span class="muted">(version {{ $catEvidence->version }})</span>@else<span class="muted">Waiting for student upload</span>@endif</p>
        @endif
        @if($application->stage === 'eligibility_pending' && $canReview && $catEvidence)
            <form method="POST" action="{{ route('admin.applications.eligibility', $application) }}" class="row">
                @csrf @method('PATCH')
                <label class="sr-only" for="cat-reference">CAT reference number</label><input id="cat-reference" type="text" name="cat_reference_no" placeholder="CAT reference number" required>
                <button class="btn sm">Confirm CAT eligibility</button>
            </form>
        @elseif($application->stage === 'eligibility_pending' && $canReview)
            <p class="muted">Eligibility review opens after the applicant uploads CAT pass evidence.</p>
        @endif
    </section>

</div>

@if($canReview)
@php
    $latestDocuments = $application->documents->reject(fn ($document) => $document->requirement_key === 'cat_pass_evidence' || $document->label === 'Admission Test Result')->sortByDesc('id')->unique('label');
    $reviewableDocuments = $latestDocuments->reject(fn ($document) => $document->isApprovedOrWaived());
    $canSubmitDocumentReview = $actor->canReviewRequirements()
        && in_array($application->stage, ['requirements_submitted','requirements_in_review'], true)
        && $reviewableDocuments->isNotEmpty();
@endphp
<section class="card detail-section {{ in_array($application->stage, ['requirements_submitted','requirements_in_review'], true) ? 'needs-attention' : '' }}">
        <h3>Requirements (manual review)</h3>
        @if($canSubmitDocumentReview)
        <form method="POST" action="{{ route('admin.applications.documents.review', $application) }}">
            @csrf @method('PATCH')
        @endif
        @forelse ($latestDocuments as $d)
            <div class="review-item">
                <div><a href="{{ route('admin.documents.show', $d) }}" target="_blank" rel="noopener">{{ $d->label }}</a> <span class="muted">({{ $d->original_name }})</span></div>
                <div>Status: <span class="badge {{ $d->isApprovedOrWaived() ? 'ok' : (in_array($d->status,['rejected','resubmission_requested']) ? 'bad' : 'warn') }}">{{ str_replace('_', ' ', $d->status) }}</span></div>
                @if($d->student_visible_note)<div class="muted">Note: {{ $d->student_visible_note }}</div>@endif
                @if($canSubmitDocumentReview && !$d->isApprovedOrWaived())
                        <div class="review-form">
                        <div><label for="review-status-{{ $d->id }}">Review decision</label><select id="review-status-{{ $d->id }}" name="documents[{{ $d->id }}][status]" required>
                            <option value="" selected disabled>Select a decision</option>
                            @foreach (['approved','rejected','resubmission_requested','waived'] as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select></div>
                        <div><label for="review-note-{{ $d->id }}">Staff note <span class="muted">(required for reject or resubmission)</span></label><input id="review-note-{{ $d->id }}" type="text" name="documents[{{ $d->id }}][note]" placeholder="Explain what the student needs to know"></div>
                        </div>
                @elseif($d->isApprovedOrWaived())
                    <div class="muted">This document is already approved and does not need another review.</div>
                @endif
            </div>
        @empty <p class="muted">No documents uploaded.</p> @endforelse
        @if($canSubmitDocumentReview)
            <button class="btn sm">Save review</button>
        @endif
        @if($canSubmitDocumentReview)
        </form>
        @endif
</section>
@endif

@if($canReview || $canEvaluate)
<section class="card detail-section {{ $application->stage === 'exam_scheduled' && $actor->canRecordEvaluation() ? 'needs-attention' : '' }}">
    <h3>Exam</h3>
    <p>Date: {{ $application->examAppointment?->appointment_date->format('F j, Y') ?? '—' }} · Ref: {{ $application->examAppointment?->reference_no ?? '—' }}</p>
    @if ($application->stage === 'exam_scheduled' && $actor->canRecordEvaluation())
        <form method="POST" action="{{ route('admin.applications.exam-result', $application) }}" class="row">
            @csrf @method('PATCH')
            <div><label for="exam-result">Exam result</label><select id="exam-result" name="exam_result"><option value="passed" @selected($application->exam_result==='passed')>Passed</option><option value="failed" @selected($application->exam_result==='failed')>Failed</option></select></div>
            <div><label for="exam-score">Score (optional)</label><input id="exam-score" type="number" name="exam_score" step="0.01" min="0" max="100" placeholder="0–100" value="{{ $application->exam_score }}"></div>
            <button class="btn sm">Save result (not visible until released)</button>
        </form>
    @elseif ($application->exam_result)
        <p>Result: <span class="badge {{ $application->exam_result==='passed'?'ok':'bad' }}">{{ $application->exam_result }}</span> · released {{ $application->exam_result_released_at?->format('M j, Y g:i A') ?? 'not yet' }}</p>
    @endif
</section>
@endif

@if($canEvaluate)
<section class="card detail-section {{ $application->stage === 'interview_scheduled' && $actor->canRecordEvaluation() ? 'needs-attention' : '' }}">
    <h3>Interview &amp; Final Evaluation</h3>
    <p>Date: {{ $application->interviewAppointment?->appointment_date->format('F j, Y') ?? '—' }} · Ref: {{ $application->interviewAppointment?->reference_no ?? '—' }}</p>
    @if ($application->stage === 'interview_scheduled' && $actor->canRecordEvaluation())
        <form method="POST" action="{{ route('admin.applications.interview-result', $application) }}" style="margin-top:.5rem">
            @csrf @method('PATCH')
            <div><label for="interview-notes">Interview notes</label><textarea id="interview-notes" name="interview_notes" rows="3">{{ old('interview_notes') }}</textarea></div>
            <div class="row" style="margin-top:.5rem">
                <button name="interview_result" value="approved" class="btn ok sm">Approve for clearance</button>
                <button name="interview_result" value="not_approved" class="btn bad sm" onclick="return confirm('Mark as NOT approved?')">Not approved</button>
            </div>
        </form>
    @elseif($application->interview_result)
        <p>Result: <span class="badge {{ $application->interview_result==='approved'?'ok':'bad' }}">{{ $application->interview_result }}</span></p>
        @if($application->interview_notes)<p class="muted">{{ $application->interview_notes }}</p>@endif
    @endif
</section>
@endif

<section class="card detail-section {{ $application->stage === 'accepted_for_clearance' && $actor->canReviewRequirements() ? 'needs-attention' : '' }}">
    <h3>Pre-enrollment Fee Clearance</h3>
    @forelse ($application->feeClearances as $fee)
        <div class="review-item">
            <p><strong>{{ $fee->label }}</strong> — <span class="badge {{ $fee->isCleared() ? 'ok' : ($fee->status === 'pending_verification' ? 'warn' : 'bad') }}">{{ $fee->status === 'verified_paid' ? 'Approved' : ($fee->status === 'waived' ? 'Waived' : str_replace('_', ' ', $fee->status)) }}</span></p>
            @if(!$fee->isCleared())
            @if($canReview || $canEvaluate)
                <p class="muted">Ref: {{ $fee->reference_no ?? '—' }}
                    @if($fee->proof_path) · <a href="{{ route('admin.fee-proofs.show', $fee) }}" target="_blank" rel="noopener">View payment proof</a>@endif
                </p>
            @endif
            @if($actor->canReviewRequirements())
                <form method="POST" action="{{ route('admin.applications.fees.verify', [$application, $fee]) }}" class="row" style="margin-top:.25rem">
                    @csrf @method('PATCH')
                    <div><label for="fee-status-{{ $fee->id }}">In-person payment status</label><select id="fee-status-{{ $fee->id }}" name="status" required><option value="" disabled selected>Select payment status</option><option value="verified_paid">Payment received in person</option><option value="unpaid">Not paid yet</option></select></div>
                    <div><label for="fee-reference-{{ $fee->id }}">Receipt/reference no. (optional)</label><input id="fee-reference-{{ $fee->id }}" type="text" name="reference_no" maxlength="100" value="{{ $fee->reference_no }}"></div>
                    <div><label for="fee-note-{{ $fee->id }}">Staff payment note</label><input id="fee-note-{{ $fee->id }}" type="text" name="notes" placeholder="Who received payment or cashier receipt reference"></div>
                    <button class="btn sm">Record payment status</button>
                </form>
            @endif
            @if($actor->canRecordEvaluation() && !$fee->isCleared())
                <form method="POST" action="{{ route('admin.applications.fees.waive', [$application, $fee]) }}" class="row" style="margin-top:.25rem">
                    @csrf @method('PATCH')
                    <label class="sr-only" for="fee-waiver-{{ $fee->id }}">Reason for fee waiver</label><input id="fee-waiver-{{ $fee->id }}" type="text" name="reason" placeholder="Reason for fee waiver (required)" required>
                    <button class="btn sm warn" onclick="return confirm('Record a waiver for this fee?')">Waive fee</button>
                </form>
            @endif
            @endif
        </div>
    @empty
        <p class="muted">Fee clearances are created after interview acceptance.</p>
    @endforelse
</section>

<section class="card detail-section {{ in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true) && $actor->canEncodePrism() ? 'needs-attention' : '' }}">
    <h3>Enrollment</h3>
    <p>Enrollment status: <span class="badge">{{ $enrollmentStatus }}</span></p>
    @if($application->prism_reference_no)<p>Enrollment reference: <strong>{{ $application->prism_reference_no }}</strong> · recorded {{ $application->prism_encoded_at?->format('M j, Y g:i A') }}</p>@endif
    @if(in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true) && $actor->canEncodePrism())
        @if($application->stage === 'eligible_for_official_enrollment')
            <form method="POST" action="{{ route('admin.applications.prism.pending', $application) }}" style="margin-bottom:.5rem">@csrf <button class="btn sm ghost">Mark enrollment in progress</button></form>
        @endif
        <form method="POST" action="{{ route('admin.applications.prism.enroll', $application) }}">
            @csrf
            <div class="row">
                <div><label for="prism-reference">Enrollment reference number</label><input id="prism-reference" type="text" name="prism_reference_no" required></div>
                <div><label for="prism-notes">Notes (optional)</label><input id="prism-notes" type="text" name="prism_notes"></div>
                <button class="btn ok sm" onclick="return confirm('Record enrollment and mark this applicant enrolled?')">Mark as enrolled</button>
            </div>
        </form>
    @elseif($application->stage === 'officially_enrolled')
        <p><span class="badge ok">OFFICIALLY ENROLLED</span></p>
    @else
        <p class="muted">Enrollment becomes available when all requirements and fee clearances are complete.</p>
    @endif
</section>

<details class="card detail-section">
    <summary style="cursor:pointer;font-weight:650;font-size:1.05rem">Audit history</summary>
    @forelse($application->statusLogs->when($canEncode && !$canReview && !$canEvaluate, fn ($logs) => $logs->whereIn('action', ['eligible_for_official_enrollment', 'prism_encoding_started', 'prism_encoded_officially_enrolled']))->take(20) as $log)
        @php
            $auditAction = match ($log->action) {
                'prism_encoding_started' => 'Enrollment recording started',
                'prism_encoded_officially_enrolled' => 'Enrollment recorded',
                default => str_replace('_', ' ', $log->action),
            };
            $fromStage = $log->from_stage ? ($log->from_stage === 'prism_pending' ? 'Enrollment in progress' : \Illuminate\Support\Str::headline($log->from_stage)) : null;
            $toStage = $log->to_stage ? ($log->to_stage === 'prism_pending' ? 'Enrollment in progress' : \Illuminate\Support\Str::headline($log->to_stage)) : null;
        @endphp
        <div class="review-item">
            <strong>{{ $auditAction }}</strong> <span class="muted">{{ $log->created_at?->format('M j, Y g:i A') }} · {{ $log->actor?->name ?? 'System' }} ({{ $log->actor_role ?? 'n/a' }})</span>
            @if($log->from_stage || $log->to_stage)<div class="muted">{{ $fromStage }} → {{ $toStage }}</div>@endif
            @if($log->reason)<div class="muted">Reason: {{ $log->reason }}</div>@endif
        </div>
    @empty
        <p class="muted">No audit entries yet.</p>
    @endforelse
</details>
@endsection
