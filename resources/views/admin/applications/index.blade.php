@extends('layouts.app')
@section('title', 'Applications')
@section('content')
@php $encoderOnly = auth()->user()->canEncodePrism() && !auth()->user()->canReviewRequirements() && !auth()->user()->canRecordEvaluation(); @endphp
<div class="card">
    <form class="grid-form" method="GET">
        <div><label>Search</label><input name="q" value="{{ request('q') }}" placeholder="{{ $encoderOnly ? 'Name' : 'Name or email' }}"></div>
        <div><label>Work queue</label><select name="queue"><option value="">All queues</option><option value="requirements" @selected(request('queue')==='requirements')>Requirements review</option><option value="results" @selected(request('queue')==='results')>Results to release</option><option value="fees" @selected(request('queue')==='fees')>Fee clearance</option><option value="prism" @selected(request('queue')==='prism')>Enrollment</option></select></div>
        <div><label>Stage</label><select name="stage"><option value="">All stages</option>@foreach ($stages as $k => $l)@php $displayLabel = match ($k) { 'prism_pending' => 'Enrollment in progress', 'officially_enrolled' => 'Enrolled', default => $l }; @endphp<option value="{{ $k }}" @selected(request('stage')===$k)>{{ \Illuminate\Support\Str::before($displayLabel, ' - ') }}</option>@endforeach</select></div>
        <div><label>Exam date</label><input type="date" name="exam_date" value="{{ request('exam_date') }}"></div>
        <div><label>Interview date</label><input type="date" name="interview_date" value="{{ request('interview_date') }}"></div>
        <div style="align-self:end"><button class="btn">Filter</button></div>
    </form>
</div>
<div class="card table-scroll" role="region" aria-label="Applications" tabindex="0">
    <table class="mobile-table-cards">
        <thead><tr>
            <th>Student</th><th>Applicant type</th><th>Stage</th>
            @unless($encoderOnly)<th>Exam</th><th>Interview</th>@endunless
            <th>Action</th>
        </tr></thead>
        <tbody>
        @forelse ($applications as $a)
            @php
                $needsAttention = match (true) {
                    in_array($a->stage, ['eligibility_pending', 'requirements_submitted', 'requirements_in_review', 'accepted_for_clearance'], true) => auth()->user()->canReviewRequirements(),
                    in_array($a->stage, ['exam_scheduled', 'interview_scheduled'], true) => auth()->user()->canRecordEvaluation(),
                    in_array($a->stage, ['eligible_for_official_enrollment', 'prism_pending'], true) => auth()->user()->canEncodePrism(),
                    default => false,
                };
            @endphp
            <tr class="{{ $needsAttention ? 'is-attention' : '' }}">
                <td data-label="Student">{{ $a->user->name }}@unless($encoderOnly)<br><span class="muted">{{ $a->user->email }}</span>@endunless</td>
                <td data-label="Applicant type">{{ $a->user->profile?->student_status ?? '—' }}<br><span class="muted">{{ $a->user->profile?->course_applied }}</span></td>
                @php $displayStage = match ($a->stage) { 'prism_pending' => 'Enrollment in progress', 'officially_enrolled' => 'Enrolled', default => $a->stage_label }; @endphp
                <td data-label="Stage"><span class="badge {{ $needsAttention ? 'warn' : (in_array($a->stage, ['officially_enrolled'], true) ? 'ok' : (in_array($a->stage, ['exam_failed','not_approved','closed_rejected','closed_ineligible','closed_failed','closed_withdrawn','closed_expired'], true) ? 'bad' : '')) }}" title="{{ $displayStage }}">{{ \Illuminate\Support\Str::before($displayStage, ' - ') }}</span></td>
                @unless($encoderOnly)
                    <td data-label="Exam">{{ $a->examAppointment?->appointment_date->format('M j, Y') ?? '—' }}<br>@if($a->exam_result)<span class="badge {{ $a->exam_result==='passed'?'ok':'bad' }}">{{ $a->exam_result }}</span>@endif</td>
                    <td data-label="Interview">{{ $a->interviewAppointment?->appointment_date->format('M j, Y') ?? '—' }}</td>
                @endunless
                <td data-label="Action"><a class="btn ghost sm" href="{{ route('admin.applications.show', $a) }}" aria-label="Open application for {{ $a->user->name }}">Open application</a></td>
            </tr>
        @empty <tr><td colspan="{{ $encoderOnly ? 4 : 6 }}" class="muted">No applications found.</td></tr> @endforelse
        </tbody>
    </table>
    {{ $applications->links() }}
</div>
@endsection
