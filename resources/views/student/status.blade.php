@extends('layouts.app')
@section('title', 'Status')
@section('content')
@php
    $steps = ['Eligibility confirmed','Requirements approved','CICS exam passed','Interview approved','Fee clearance complete','Eligible for enrollment','Officially enrolled'];
    $rank = $application->rank;
    $done = [
        $rank >= 2,
        $rank >= 4,
        in_array($application->stage, ['exam_passed','interview_scheduled','accepted_for_clearance','eligible_for_official_enrollment','prism_pending','officially_enrolled'], true),
        in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending','officially_enrolled'], true),
        $application->hasAllRequiredFeeClearances(),
        in_array($application->stage, ['eligible_for_official_enrollment','prism_pending','officially_enrolled'], true),
        $application->stage === 'officially_enrolled',
    ];
    $failedAt = match ($application->stage) { 'exam_failed','closed_failed' => 3, 'not_approved' => 4, 'closed_rejected','closed_ineligible' => 1, default => null };
    $currentStep = $failedAt ? null : collect($done)->search(false);
@endphp
<div class="card">
    <h2>My Application Status</h2>
    <p><span class="badge">{{ $application->stage_label }}</span></p>
    <h3>Application progress</h3>
    <ol class="progress-timeline" aria-label="Application progress from eligibility to official enrollment">
        @foreach ($steps as $i => $label)
            @php
                $isDone = $done[$i];
                $isStopped = $failedAt === ($i + 1);
                $isCurrent = $currentStep === $i;
                $state = $isStopped ? 'stopped' : ($isDone ? 'complete' : ($isCurrent ? 'current' : 'upcoming'));
                $stateLabel = ['complete' => 'Completed', 'current' => 'Current step', 'upcoming' => 'Upcoming', 'stopped' => 'Stopped here'][$state];
            @endphp
            <li class="progress-timeline-item is-{{ $state }}">
                <span class="progress-marker" aria-hidden="true">{{ $isStopped ? '!' : ($isDone ? '✓' : $i + 1) }}</span>
                <div class="progress-copy">
                    <strong>{{ $label }}</strong>
                    <span class="progress-state">{{ $stateLabel }}</span>
                </div>
            </li>
        @endforeach
    </ol>
</div>

<div class="card">
    <h3>CICS Evaluation Exam</h3>
    @if ($application->examAppointment) <p>Scheduled: {{ $application->examAppointment->appointment_date->format('F j, Y') }} · Ref <code>{{ $application->examAppointment->reference_no }}</code></p> @endif
    @if ($application->exam_result_released_at)
        @if ($application->exam_result === 'passed')
            <p><span class="badge ok">PASSED</span> You may proceed according to the next gate.</p>
        @else
            <p><span class="badge bad">FAILED</span></p>
            <div class="alert error">This account will be handled according to disposal policy{{ $application->dispose_at ? ' on '.$application->dispose_at->format('F j, Y') : '' }}.</div>
        @endif
    @else
        <p class="muted">{{ $application->examAppointment ? 'Your result has not been released yet.' : 'No exam scheduled yet.' }}</p>
    @endif
</div>

<div class="card">
    <h3>Interview &amp; Final Evaluation</h3>
    @if ($application->interviewAppointment)
        <p>Scheduled: {{ $application->interviewAppointment->appointment_date->format('F j, Y') }} · Ref <code>{{ $application->interviewAppointment->reference_no }}</code></p>
    @else
        <p class="muted">Not scheduled yet.</p>
    @endif

    @if (in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending','officially_enrolled']))
        <p><span class="badge ok">APPROVED / ACCEPTED FOR CLEARANCE</span></p>
    @elseif ($application->stage === 'not_approved')
        <p><span class="badge bad">NOT APPROVED</span> Please contact the CICS office.</p>
    @elseif ($application->stage === 'interview_scheduled')
        <p class="muted">Awaiting evaluation after your interview.</p>
    @endif
</div>

<div class="card">
    <h3>Pre-PRISM Fee Clearance</h3>
    @if ($application->feeClearances->isEmpty())
        <p class="muted">Fee clearance records will appear after interview acceptance.</p>
    @else
        @foreach ($application->feeClearances as $fee)
            <div class="{{ !$fee->isCleared() && in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending'], true) ? 'fee-clearance-attention' : '' }}" style="border-top:1px solid #eee;padding:.75rem 0">
                <p><strong>{{ $fee->label }}</strong> — <span class="badge {{ $fee->isCleared() ? 'ok' : ($fee->status === 'pending_verification' ? 'warn' : 'bad') }}">{{ $fee->status }}</span></p>
                @if($fee->reference_no)<p class="muted">Reference: {{ $fee->reference_no }}</p>@endif
                @if($fee->proof_path)<p><a href="{{ route('student.fee-proofs.show', $fee) }}">View submitted proof</a></p>@endif
                @if($fee->student_visible_note ?? false)<p class="muted">{{ $fee->student_visible_note }}</p>@endif
                @if(!$fee->isCleared() && in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending'], true))
                    <form method="POST" action="{{ route('student.fee-clearances.proof', $fee) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <input type="text" name="payment_method" placeholder="Payment method" value="{{ old('payment_method', $fee->payment_method) }}">
                            <input type="text" name="reference_no" placeholder="Receipt/reference no." value="{{ old('reference_no', $fee->reference_no) }}">
                            <input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png">
                            <button class="btn sm">Submit proof</button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    @endif
</div>

<div class="card">
    <h3>PRISM Enrollment Handoff</h3>
    @if ($application->stage === 'officially_enrolled')
        <p><span class="badge ok">OFFICIALLY ENROLLED</span></p>
        <p>PRISM reference: <strong>{{ $application->prism_reference_no }}</strong></p>
        <p class="muted">Encoded at {{ $application->prism_encoded_at?->format('F j, Y g:i A') }}</p>
    @elseif (in_array($application->stage, ['eligible_for_official_enrollment','prism_pending'], true))
        <p><span class="badge ok">ELIGIBLE FOR ENROLLMENT</span></p>
        <p class="muted">College staff will record the manual PRISM encoding.</p>
    @else
        <p class="muted">Not yet eligible for enrollment.</p>
    @endif
</div>
@endsection
