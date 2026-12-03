@extends('layouts.app')
@section('title', $application->user->name)
@section('content')
@php
    $p = $application->user->profile;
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
@endphp
<p><a href="{{ route('admin.applications.index') }}">← All applications</a></p>

<div class="grid">
    <section class="card">
        <h3>Applicant overview</h3>
        <h2>{{ $p?->full_name ?? $application->user->name }}</h2>
        <p>{{ $p?->student_status }} · {{ $p?->course_applied }}@unless($canEncode && !$canReview && !$canEvaluate)<br>{{ $application->user->email }}@endunless</p>
        @if($canReview || $canEvaluate)
            <p>{{ $p?->contact_number }}<br>{{ $p?->address }}</p>
            <p class="muted">CAT: {{ $application->cat_status ?? '—' }} {{ $application->cat_reference_no ? ' · Ref '.$application->cat_reference_no : '' }}</p>
        @endif
        @if($application->stage === 'eligibility_pending' && $canReview)
            <form method="POST" action="{{ route('admin.applications.eligibility', $application) }}" class="row">
                @csrf @method('PATCH')
                <label class="sr-only" for="cat-reference">CAT reference number</label><input id="cat-reference" type="text" name="cat_reference_no" placeholder="CAT reference number" required>
                <button class="btn sm">Confirm CAT eligibility</button>
            </form>
        @endif
    </section>

    <section class="card">
        <h3>Current status and next action</h3>
        <p><span class="badge">{{ $displayStage }}</span></p>
        <p class="muted">
            @if($application->stage === 'eligibility_pending') CAT eligibility is awaiting confirmation.
            @elseif(in_array($application->stage, ['requirements_submitted','requirements_in_review'], true)) Review the submitted requirements below.
            @elseif($application->stage === 'exam_scheduled') Record the exam result when evaluation is complete.
            @elseif($application->stage === 'exam_passed') The applicant may schedule an interview.
            @elseif($application->stage === 'interview_scheduled') Record the interview decision when evaluation is complete.
            @elseif($application->stage === 'accepted_for_clearance') Verify required fee clearances below.
            @elseif(in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true)) Authorized college staff can record the enrollment below.
            @else Review the information below. Actions appear only when permitted by the current workflow stage and your role.
            @endif
        </p>
    </section>
</div>

@if($canReview)
<section class="card detail-section">
        <h3>Requirements (manual review)</h3>
        @if($actor->canReviewRequirements() && in_array($application->stage, ['requirements_submitted','requirements_in_review'], true))
        <form method="POST" action="{{ route('admin.applications.documents.review', $application) }}">
            @csrf @method('PATCH')
        @endif
        @forelse ($application->documents->sortByDesc('id')->unique('label') as $d)
            <div class="review-item">
                <div><a href="{{ route('admin.documents.show', $d) }}" target="_blank" rel="noopener">{{ $d->label }}</a> <span class="muted">({{ $d->original_name }})</span></div>
                <div>Status: <span class="badge {{ $d->isApprovedOrWaived() ? 'ok' : (in_array($d->status,['rejected','resubmission_requested']) ? 'bad' : 'warn') }}">{{ str_replace('_', ' ', $d->status) }}</span></div>
                @if($d->student_visible_note)<div class="muted">Note: {{ $d->student_visible_note }}</div>@endif
                @if($actor->canReviewRequirements() && in_array($application->stage, ['requirements_submitted','requirements_in_review'], true))
                        <div class="review-form">
                        <div><label for="review-status-{{ $d->id }}">Review decision</label><select id="review-status-{{ $d->id }}" name="documents[{{ $d->id }}][status]" required>
                            <option value="" selected disabled>Select a decision</option>
                            @foreach (['approved','rejected','resubmission_requested','waived'] as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select></div>
                        <div><label for="review-note-{{ $d->id }}">Staff note <span class="muted">(required for reject or resubmission)</span></label><input id="review-note-{{ $d->id }}" type="text" name="documents[{{ $d->id }}][note]" placeholder="Explain what the student needs to know"></div>
                        </div>
                @endif
            </div>
        @empty <p class="muted">No documents uploaded.</p> @endforelse
        @if($actor->canReviewRequirements() && in_array($application->stage, ['requirements_submitted','requirements_in_review'], true) && $application->documents->isNotEmpty())
            <button class="btn sm">Save review</button>
        @endif
        @if($actor->canReviewRequirements() && in_array($application->stage, ['requirements_submitted','requirements_in_review'], true))
        </form>
        @endif
</section>
@endif

@if($canReview || $canEvaluate)
<section class="card detail-section">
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
<section class="card detail-section">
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

<section class="card detail-section">
    <h3>Pre-enrollment Fee Clearance</h3>
    @forelse ($application->feeClearances as $fee)
        <div class="review-item">
            <p><strong>{{ $fee->label }}</strong> — <span class="badge {{ $fee->isCleared() ? 'ok' : ($fee->status === 'pending_verification' ? 'warn' : 'bad') }}">{{ str_replace('_', ' ', $fee->status) }}</span></p>
            @if($canReview || $canEvaluate)
                <p class="muted">Ref: {{ $fee->reference_no ?? '—' }}
                    @if($fee->proof_path) · <a href="{{ route('admin.fee-proofs.show', $fee) }}" target="_blank" rel="noopener">View payment proof</a>@endif
                </p>
            @endif
            @if($actor->canReviewRequirements())
                <form method="POST" action="{{ route('admin.applications.fees.verify', [$application, $fee]) }}" class="row" style="margin-top:.25rem">
                    @csrf @method('PATCH')
                    <div><label for="fee-status-{{ $fee->id }}">Verification status</label><select id="fee-status-{{ $fee->id }}" name="status"><option value="verified_paid">Verified paid</option><option value="pending_verification">Still verifying</option><option value="unpaid">Unpaid / rejected</option></select></div>
                    <div><label for="fee-note-{{ $fee->id }}">Verification note</label><input id="fee-note-{{ $fee->id }}" type="text" name="notes" placeholder="Required when confirming payment"></div>
                    <button class="btn sm">Update verification</button>
                </form>
            @endif
            @if($actor->canRecordEvaluation() && !$fee->isCleared())
                <form method="POST" action="{{ route('admin.applications.fees.waive', [$application, $fee]) }}" class="row" style="margin-top:.25rem">
                    @csrf @method('PATCH')
                    <label class="sr-only" for="fee-waiver-{{ $fee->id }}">Reason for fee waiver</label><input id="fee-waiver-{{ $fee->id }}" type="text" name="reason" placeholder="Reason for fee waiver (required)" required>
                    <button class="btn sm warn" onclick="return confirm('Record a waiver for this fee?')">Waive fee</button>
                </form>
            @endif
        </div>
    @empty
        <p class="muted">Fee clearances are created after interview acceptance.</p>
    @endforelse
</section>

<section class="card detail-section">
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
