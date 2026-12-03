@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<div class="row" style="justify-content:space-between;margin-bottom:1rem">
    <div><h1 style="margin:0;font-size:1.65rem">Admissions work queue</h1><p class="muted" style="margin:.25rem 0 0">Items that need staff attention are shown first.</p></div>
    <a class="btn ghost" href="{{ route('admin.applications.index') }}">Search applications</a>
</div>

<h2 class="section-heading">Action needed</h2>
<p class="muted" style="margin:.25rem 0 .8rem">Open a queue to see the applicants and available actions.</p>
<div class="grid work-queue">
    <a class="card {{ $awaitingReview ? 'needs-attention' : '' }}" href="{{ route('admin.applications.index', ['queue' => 'requirements']) }}"><div class="queue-title">Requirements awaiting review</div><div class="queue-count">{{ $awaitingReview }}</div><p class="queue-hint">Review submitted documents and notes</p></a>
    <a class="card {{ $readyToRelease ? 'needs-attention' : '' }}" href="{{ route('admin.applications.index', ['queue' => 'results']) }}"><div class="queue-title">Exam results ready to release</div><div class="queue-count">{{ $readyToRelease }}</div><p class="queue-hint">Saved results waiting for publication</p></a>
    <a class="card {{ $awaitingClearance ? 'needs-attention' : '' }}" href="{{ route('admin.applications.index', ['queue' => 'fees']) }}"><div class="queue-title">Applicants in fee clearance</div><div class="queue-count">{{ $awaitingClearance }}</div><p class="queue-hint">Verify fees or record an allowed waiver</p></a>
    <a class="card {{ $awaitingPrism ? 'needs-attention' : '' }}" href="{{ route('admin.applications.index', ['queue' => 'prism']) }}"><div class="queue-title">Ready for enrollment</div><div class="queue-count">{{ $awaitingPrism }}</div><p class="queue-hint">All requirements and fee clearances are complete</p></a>
</div>

<div class="grid">
    <div class="card"><div class="muted">Exams scheduled today</div><h2 style="margin:.25rem 0 0">{{ $todayExam }} <span class="muted" style="font-size:1rem;font-weight:500">/ {{ $slots }} slots</span></h2></div>
    <div class="card"><div class="muted">Interviews scheduled today</div><h2 style="margin:.25rem 0 0">{{ $todayInterview }} <span class="muted" style="font-size:1rem;font-weight:500">/ {{ $slots }} slots</span></h2></div>
</div>

<div class="card">
    <div class="row" style="justify-content:space-between;align-items:flex-end;margin-bottom:1rem">
        <div><h3 style="margin:0">Applications by stage</h3><p class="muted" style="margin:.25rem 0 0">Select a stage to see the applicants in it.</p></div>
        <a class="btn ghost sm" href="{{ route('admin.applications.index') }}">View all applications</a>
    </div>
    <div class="stage-board">
        @foreach (\App\Models\Application::STAGE_GROUPS as $group => $stageKeys)
            @php
                $groupTotal = collect($stageKeys)->sum(fn ($key) => (int) ($counts[$key] ?? 0));
                $isTerminalGroup = $group === 'Closed';
                $displayGroup = $group === 'Fee Clearance & PRISM' ? 'Enrollment' : $group;
            @endphp
            <section class="stage-group">
                <div class="stage-group-head"><h4>{{ $displayGroup }}</h4><span class="stage-group-total">{{ $groupTotal }} {{ \Illuminate\Support\Str::plural('applicant', $groupTotal) }}</span></div>
                <div class="stage-list">
                    @foreach ($stageKeys as $key)
                        @php
                            $count = (int) ($counts[$key] ?? 0);
                            $label = match ($key) {
                                'prism_pending' => 'Enrollment in progress',
                                'officially_enrolled' => 'Enrolled',
                                default => \App\Models\Application::STAGES[$key] ?? $key,
                            };
                            $shortLabel = \Illuminate\Support\Str::before($label, ' - ');
                        @endphp
                        @php $attentionStage = in_array($key, ['eligibility_pending', 'requirements_submitted', 'requirements_in_review', 'exam_scheduled', 'interview_scheduled', 'accepted_for_clearance', 'eligible_for_official_enrollment', 'prism_pending'], true); @endphp
                        <a class="stage-row {{ $isTerminalGroup ? 'is-terminal' : '' }} {{ $count > 0 ? 'is-active' : '' }} {{ $attentionStage && $count > 0 ? 'is-attention' : '' }}" href="{{ route('admin.applications.index', ['stage' => $key]) }}">
                            <span class="stage-name">{{ $shortLabel }}</span><span class="stage-count {{ $count > 0 ? 'has-items' : '' }} {{ $isTerminalGroup ? 'is-terminal' : '' }} {{ $attentionStage && $count > 0 ? 'is-attention' : '' }}">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>

<div class="card {{ $readyToRelease ? 'needs-attention' : '' }}">
    <h3>Release exam results</h3>
    <p class="muted">This publishes all saved pass/fail exam results to students. Failed applications receive a {{ config('cics.dispose_days') }}-day disposal date.</p>
    <form method="POST" action="{{ route('admin.results.release') }}" onsubmit="return confirm('Release all saved exam results now?')">
        @csrf <button class="btn" @disabled(!$readyToRelease)>Release {{ $readyToRelease }} result(s)</button>
    </form>
</div>
@endsection
