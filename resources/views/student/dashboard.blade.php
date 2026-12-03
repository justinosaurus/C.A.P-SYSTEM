@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $steps = ['CAT eligibility','Requirements','CICS exam','Interview','Fee clearance','Enrollment','Officially enrolled'];
    $rank = $application->rank;
    $done = [
        $rank >= 2,
        $rank >= 4,
        in_array($application->stage, ['exam_passed','interview_scheduled','accepted_for_clearance','eligible_for_official_enrollment','prism_pending','officially_enrolled'], true),
        in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending','officially_enrolled'], true),
        $application->hasAllRequiredFeeClearances(),
        in_array($application->stage, ['prism_pending','officially_enrolled'], true),
        $application->stage === 'officially_enrolled',
    ];
    $failedAt = match ($application->stage) {
        'exam_failed', 'closed_failed' => 3,
        'not_approved' => 4,
        'closed_rejected', 'closed_ineligible' => 1,
        default => null,
    };
    $currentStep = $failedAt ? null : collect($done)->search(false);

    $nextAction = match ($application->stage) {
        'eligibility_pending' => ['title' => $catEvidence ? 'Your CAT result is ready for review' : 'Upload your CAT pass result', 'copy' => $catEvidence ? 'College staff will review your uploaded CAT result before you can continue to the CICS requirements.' : 'Upload your CAT pass result first. College staff will review it before you can continue to the CICS requirements.', 'label' => $catEvidence ? 'View or replace CAT result' : 'Upload CAT result', 'url' => route('student.cat-evidence.create'), 'kind' => 'action'],
        'eligible' => ['title' => 'Upload your CICS requirements', 'copy' => 'Add the required files below. They stay pending until you submit them for staff review.', 'label' => 'Open requirements', 'url' => route('student.requirements.create'), 'kind' => 'action'],
        'requirements_returned' => ['title' => 'Update your returned requirements', 'copy' => 'Review the staff notes, replace the requested files, and submit the set again for review.', 'label' => 'Review and resubmit', 'url' => route('student.requirements.create'), 'kind' => 'action'],
        'requirements_submitted', 'requirements_in_review' => ['title' => 'Your requirements are being reviewed', 'copy' => 'Your files are with college staff. You can check each document and any staff notes on the requirements page.', 'label' => 'View requirements', 'url' => route('student.requirements.create'), 'kind' => 'waiting'],
        'requirements_approved' => ['title' => 'Schedule your CICS evaluation exam', 'copy' => 'Your required documents are approved. Choose an available exam appointment to continue.', 'label' => 'Schedule exam', 'url' => route('student.appointments.create', 'exam'), 'kind' => 'action'],
        'exam_scheduled' => ['title' => 'Prepare for your CICS evaluation exam', 'copy' => 'Your appointment is set. Bring the details shown below and check back here after your result is released.', 'label' => null, 'url' => null, 'kind' => 'waiting'],
        'exam_passed' => ['title' => 'Schedule your interview', 'copy' => 'You passed the CICS evaluation exam. Book an interview to continue your application.', 'label' => 'Schedule interview', 'url' => route('student.appointments.create', 'interview'), 'kind' => 'action'],
        'interview_scheduled' => ['title' => 'Attend your interview', 'copy' => 'Your interview is scheduled. After it is completed, college staff will record the final evaluation.', 'label' => null, 'url' => null, 'kind' => 'waiting'],
        'accepted_for_clearance' => ['title' => 'Complete your fee clearance', 'copy' => 'Pay the Department Fee and Insurance Fee in person at CICS. Staff will record each payment before enrollment.', 'label' => 'View fee clearance', 'url' => route('student.status'), 'kind' => 'action'],
        'eligible_for_official_enrollment' => ['title' => 'Your application is ready for enrollment', 'copy' => 'All college requirements are complete. Authorized college staff will begin recording your enrollment.', 'label' => 'View enrollment status', 'url' => route('student.status'), 'kind' => 'waiting'],
        'prism_pending' => ['title' => 'Your enrollment is being recorded', 'copy' => 'College staff have started processing your enrollment. Your enrollment is complete once your enrollment reference appears here.', 'label' => 'View enrollment status', 'url' => route('student.status'), 'kind' => 'waiting'],
        'officially_enrolled' => ['title' => 'You’re officially enrolled', 'copy' => 'Your enrollment has been recorded. Keep your reference number for your records.', 'label' => 'View enrollment details', 'url' => route('student.status'), 'kind' => 'complete'],
        'exam_failed', 'closed_failed' => ['title' => 'The evaluation process has ended', 'copy' => 'Your CICS evaluation exam result was unsuccessful. Check your status details or contact the CICS office if you need help.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'closed'],
        'not_approved', 'closed_rejected' => ['title' => 'Your application was not approved', 'copy' => 'Please review your status details and contact the CICS office if you have questions.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'closed'],
        'closed_ineligible' => ['title' => 'Your application is closed', 'copy' => 'The college could not confirm eligibility for this evaluation cycle. Contact the CICS office if you need more information.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'closed'],
        'closed_withdrawn' => ['title' => 'Your application was withdrawn', 'copy' => 'This application is closed. Contact the CICS office if you would like to ask about your options.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'closed'],
        'closed_expired' => ['title' => 'Your application period has ended', 'copy' => 'This application is closed. Contact the CICS office if you need assistance.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'closed'],
        default => ['title' => 'Check your application status', 'copy' => 'Your application details and the latest updates are available on the status page.', 'label' => 'View status details', 'url' => route('student.status'), 'kind' => 'waiting'],
    };
@endphp

<section class="student-welcome">
    <div>
        <p class="eyebrow">CICS pre-enrollment evaluation</p>
        <h1>Welcome, {{ $user->name }}</h1>
        <p class="welcome-meta">{{ $profile->student_status }} <span aria-hidden="true">·</span> {{ $profile->course_applied }}</p>
    </div>
    <a class="welcome-link" href="{{ route('student.status') }}">Full application status <span aria-hidden="true">→</span></a>
</section>

<section class="next-step-card is-{{ $nextAction['kind'] }}" aria-labelledby="next-step-title">
    <div class="next-step-copy">
        <p class="eyebrow">Your next step</p>
        <h2 id="next-step-title">{{ $nextAction['title'] }}</h2>
        <p>{{ $nextAction['copy'] }}</p>
        <div class="next-step-actions">
            @if($nextAction['url'])
                <a class="btn {{ $nextAction['kind'] === 'complete' ? 'ok' : '' }}" href="{{ $nextAction['url'] }}">{{ $nextAction['label'] }} <span aria-hidden="true">→</span></a>
            @endif
            <a class="text-link" href="{{ route('student.checklist') }}">See the full checklist</a>
        </div>
    </div>
    <div class="next-step-status">
        <span class="status-caption">Current application status</span>
        <span class="badge {{ $nextAction['kind'] === 'complete' ? 'ok' : ($nextAction['kind'] === 'closed' ? 'bad' : '') }}">{{ $application->stage_label }}</span>
        @if($application->stage_changed_at)
            <span class="status-updated">Updated {{ $application->stage_changed_at->diffForHumans() }}</span>
        @endif
    </div>
</section>

<div class="dashboard-columns">
    <section class="card dashboard-progress" aria-labelledby="progress-title">
        <div class="section-topline">
            <div><p class="eyebrow">Your application</p><h2 id="progress-title">Progress timeline</h2></div>
            <a class="text-link" href="{{ route('student.status') }}">View details</a>
        </div>
        <ol class="progress-timeline dashboard-timeline" aria-label="Application progress from CAT confirmation to official enrollment">
            @foreach ($steps as $i => $label)
                @php
                    $isDone = $done[$i];
                    $isStopped = $failedAt === ($i + 1);
                    $isCurrent = $currentStep === $i;
                    $state = $isStopped ? 'stopped' : ($isDone ? 'complete' : ($isCurrent ? 'current' : 'upcoming'));
                    $stateLabel = ['complete' => 'Complete', 'current' => 'In progress', 'upcoming' => 'Up next', 'stopped' => 'Stopped here'][$state];
                @endphp
                <li class="progress-timeline-item is-{{ $state }}">
                    <span class="progress-marker" aria-hidden="true">{{ $isStopped ? '!' : ($isDone ? '✓' : $i + 1) }}</span>
                    <div class="progress-copy"><strong>{{ $label }}</strong><span class="progress-state">{{ $stateLabel }}</span></div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="dashboard-side">
        @foreach ([$application->examAppointment, $application->interviewAppointment] as $appt)
            @if ($appt)
                <section class="card appointment-card">
                    <p class="eyebrow">Upcoming appointment</p>
                    <h2>{{ $appt->label }}</h2>
                    <p class="appointment-date">{{ $appt->appointment_date->format('l, F j, Y') }}</p>
                    <p class="muted">Reference <code>{{ $appt->reference_no }}</code> <span aria-hidden="true">·</span> Slot {{ $appt->slot_number }}</p>
                    <a class="btn ghost sm" href="{{ route('student.appointments.slip', $appt) }}" target="_blank" rel="noopener">View or print appointment slip</a>
                </section>
            @endif
        @endforeach

        @if($application->feeClearances->isNotEmpty())
            <section class="card fee-summary-card">
                <div class="section-topline"><div><p class="eyebrow">Before enrollment</p><h2>Fee clearance</h2></div><a class="text-link" href="{{ route('student.status') }}">Details</a></div>
                @foreach($application->feeClearances as $fee)
                    <div class="fee-summary-row"><strong>{{ $fee->label }}</strong><span class="badge {{ $fee->isCleared() ? 'ok' : ($fee->status === 'pending_verification' ? 'warn' : 'bad') }}">{{ $fee->status === 'verified_paid' ? 'Paid in person' : str_replace('_', ' ', $fee->status) }}</span></div>
                @endforeach
                @if(!$application->hasAllRequiredFeeClearances() && in_array($application->stage, ['accepted_for_clearance','eligible_for_official_enrollment','prism_pending'], true))
                    <p class="muted">Pay in person at CICS; staff will update your clearance after receiving payment.</p>
                @endif
            </section>
        @endif

        <section class="card notification-card">
            <div class="section-topline"><div><p class="eyebrow">Updates</p><h2>Notifications</h2></div></div>
            @forelse ($notifications as $n)
                <article class="notification-item {{ !$n->read_at ? 'is-unread' : '' }}">
                    <div><strong>{{ $n->data['title'] ?? 'Notification' }}</strong><p>{{ $n->data['message'] ?? '' }}</p></div>
                    @if(!$n->read_at)
                        <form method="POST" action="{{ route('student.notifications.read', $n->id) }}">@csrf <button class="text-button">Mark read</button></form>
                    @endif
                </article>
            @empty
                <p class="muted empty-note">You’re all caught up. New application updates will appear here.</p>
            @endforelse
        </section>
    </div>
</div>

<section class="card announcement-card">
    <div class="section-topline"><div><p class="eyebrow">From the college</p><h2>Latest announcements</h2></div><a class="text-link" href="{{ route('student.announcements') }}">View all <span aria-hidden="true">→</span></a></div>
    @forelse ($announcements as $a)
        <article class="announcement-item"><div><h3>{{ $a->title }}</h3><p>{{ \Illuminate\Support\Str::limit($a->body, 190) }}</p></div><time class="muted" datetime="{{ $a->created_at->toIso8601String() }}">{{ $a->created_at->diffForHumans() }}</time></article>
    @empty <p class="muted empty-note">There are no announcements right now.</p> @endforelse
</section>
@endsection