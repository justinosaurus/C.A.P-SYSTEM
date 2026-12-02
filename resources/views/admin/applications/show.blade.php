@extends('layouts.app')
@section('title', $application->user->name)
@section('content')
@php $p = $application->user->profile; $actor = auth()->user(); @endphp
<p><a href="{{ route('admin.applications.index') }}">← All applications</a></p>

<div class="grid">
    <section class="card">
        <h3>Applicant overview</h3>
        <h2>{{ $p?->full_name ?? $application->user->name }}</h2>
        <p>{{ $p?->student_status }} · {{ $p?->course_applied }}<br>{{ $application->user->email }} · {{ $p?->contact_number }}<br>{{ $p?->address }}</p>
        <p class="muted">CAT: {{ $application->cat_status ?? '—' }} {{ $application->cat_reference_no ? ' · Ref '.$application->cat_reference_no : '' }}</p>
        @if($application->stage === 'eligibility_pending' && $actor->canReviewRequirements())
            <form method="POST" action="{{ route('admin.applications.eligibility', $application) }}" class="row">
                @csrf @method('PATCH')
                <label class="sr-only" for="cat-reference">CAT reference number</label><input id="cat-reference" type="text" name="cat_reference_no" placeholder="CAT reference number" required>
                <button class="btn sm">Confirm CAT eligibility</button>
            </form>
        @endif
    </section>

    <section class="card">
        <h3>Current status and next action</h3>
        <p><span class="badge">{{ $application->stage_label }}</span></p>
        <p class="muted">
            @if($application->stage === 'eligibility_pending') CAT eligibility is awaiting confirmation.
            @elseif(in_array($application->stage, ['requirements_submitted','requirements_in_review'], true)) Review the submitted requirements below.
            @elseif($application->stage === 'exam_scheduled') Record the exam result when evaluation is complete.
            @elseif($application->stage === 'exam_passed') The applicant may schedule an interview.
            @elseif($application->stage === 'interview_scheduled') Record the interview decision when evaluation is complete.
            @elseif($application->stage === 'accepted_for_clearance') Verify required fee clearances below.
            @elseif(in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true)) Authorized PRISM staff can record the official handoff below.
            @else Review the information below. Actions appear only when permitted by the current workflow stage and your role.
            @endif
        </p>
    </section>
</div>

<section class="card detail-section">
        <h3>Requirements (manual review)</h3>
        @forelse ($application->documents->sortByDesc('id')->unique('label') as $d)
            <div class="review-item">
                <div><a href="{{ route('admin.documents.show', $d) }}" target="_blank" rel="noopener">{{ $d->label }}</a> <span class="muted">({{ $d->original_name }})</span></div>
                <div>Status: <span class="badge {{ $d->isApprovedOrWaived() ? 'ok' : (in_array($d->status,['rejected','resubmission_requested']) ? 'bad' : 'warn') }}">{{ str_replace('_', ' ', $d->status) }}</span></div>
                @if($d->student_visible_note)<div class="muted">Note: {{ $d->student_visible_note }}</div>@endif
                @if($actor->canReviewRequirements() && in_array($application->stage, ['requirements_submitted','requirements_in_review','requirements_returned'], true))
                    <form method="POST" action="{{ route('admin.applications.documents.review', [$application, $d]) }}" class="review-form">
                        @csrf @method('PATCH')
                        <div><label for="review-status-{{ $d->id }}">Review decision</label><select id="review-status-{{ $d->id }}" name="status">
                            @foreach (['approved','rejected','resubmission_requested','waived'] as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select></div>
                        <div><label for="review-note-{{ $d->id }}">Staff note <span class="muted">(required for reject or resubmission)</span></label><input id="review-note-{{ $d->id }}" type="text" name="note" placeholder="Explain what the student needs to know"></div>
                        <button class="btn sm">Save review</button>
                    </form>
                @endif
            </div>
        @empty <p class="muted">No documents uploaded.</p> @endforelse
</section>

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

<section class="card detail-section">
    <h3>Pre-PRISM Fee Clearance</h3>
    @forelse ($application->feeClearances as $fee)
        <div class="review-item">
            <p><strong>{{ $fee->label }}</strong> — <span class="badge {{ $fee->isCleared() ? 'ok' : ($fee->status === 'pending_verification' ? 'warn' : 'bad') }}">{{ str_replace('_', ' ', $fee->status) }}</span></p>
            <p class="muted">Ref: {{ $fee->reference_no ?? '—' }} {{ $fee->proof_path ? ' · proof uploaded' : '' }}</p>
            @if($actor->canReviewRequirements())
                <form method="POST" action="{{ route('admin.applications.fees.verify', [$application, $fee]) }}" class="row" style="margin-top:.25rem">
                    @csrf @method('PATCH')
                    <div><label for="fee-status-{{ $fee->id }}">Verification status</label><select id="fee-status-{{ $fee->id }}" name="status"><option value="verified_paid">Verified paid</option><option value="pending_verification">Still verifying</option><option value="unpaid">Unpaid / rejected</option></select></div>
                    <div><label for="fee-note-{{ $fee->id }}">Verification note</label><input id="fee-note-{{ $fee->id }}" type="text" name="notes" placeholder="Optional context for the record"></div>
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
    <h3>PRISM Handoff</h3>
    <p>PRISM status: <span class="badge">{{ str_replace('_', ' ', $application->prism_status ?? 'not_ready') }}</span></p>
    @if($application->prism_reference_no)<p>Reference: <strong>{{ $application->prism_reference_no }}</strong> · encoded {{ $application->prism_encoded_at?->format('M j, Y g:i A') }}</p>@endif
    @if(in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true) && $actor->canEncodePrism())
        @if($application->stage === 'eligible_for_official_enrollment')
            <form method="POST" action="{{ route('admin.applications.prism.pending', $application) }}" style="margin-bottom:.5rem">@csrf <button class="btn sm ghost">Mark PRISM encoding in progress</button></form>
        @endif
        <form method="POST" action="{{ route('admin.applications.prism.enroll', $application) }}">
            @csrf
            <div class="row">
                <div><label for="prism-reference">PRISM reference number</label><input id="prism-reference" type="text" name="prism_reference_no" required></div>
                <div><label for="prism-notes">Notes (optional)</label><input id="prism-notes" type="text" name="prism_notes"></div>
                <button class="btn ok sm" onclick="return confirm('Record PRISM encoding and mark officially enrolled?')">Record Official Enrollment</button>
            </div>
        </form>
    @elseif($application->stage === 'officially_enrolled')
        <p><span class="badge ok">OFFICIALLY ENROLLED</span></p>
    @else
        <p class="muted">PRISM handoff becomes available when all gates and fee clearances are satisfied.</p>
    @endif
</section>

<details class="card detail-section">
    <summary style="cursor:pointer;font-weight:650;font-size:1.05rem">Audit history</summary>
    @forelse($application->statusLogs->take(20) as $log)
        <div class="review-item">
            <strong>{{ $log->action }}</strong> <span class="muted">{{ $log->created_at?->format('M j, Y g:i A') }} · {{ $log->actor?->name ?? 'System' }} ({{ $log->actor_role ?? 'n/a' }})</span>
            @if($log->from_stage || $log->to_stage)<div class="muted">{{ $log->from_stage }} → {{ $log->to_stage }}</div>@endif
            @if($log->reason)<div class="muted">Reason: {{ $log->reason }}</div>@endif
        </div>
    @empty
        <p class="muted">No audit entries yet.</p>
    @endforelse
</details>
@endsection
