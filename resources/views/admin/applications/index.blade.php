@extends('layouts.app')
@section('title', 'Applications')
@section('content')
<div class="card">
    <form class="grid-form" method="GET">
        <div><label>Search</label><input name="q" value="{{ request('q') }}" placeholder="Name or email"></div>
        <div><label>Work queue</label><select name="queue"><option value="">All queues</option><option value="requirements" @selected(request('queue')==='requirements')>Requirements review</option><option value="results" @selected(request('queue')==='results')>Results to release</option><option value="fees" @selected(request('queue')==='fees')>Fee clearance</option><option value="prism" @selected(request('queue')==='prism')>PRISM handoff</option></select></div>
        <div><label>Stage</label><select name="stage"><option value="">All stages</option>@foreach ($stages as $k => $l)<option value="{{ $k }}" @selected(request('stage')===$k)>{{ \Illuminate\Support\Str::before($l, ' - ') }}</option>@endforeach</select></div>
        <div><label>Exam date</label><input type="date" name="exam_date" value="{{ request('exam_date') }}"></div>
        <div><label>Interview date</label><input type="date" name="interview_date" value="{{ request('interview_date') }}"></div>
        <div style="align-self:end"><button class="btn">Filter</button></div>
    </form>
</div>
<div class="card table-scroll" role="region" aria-label="Applications" tabindex="0">
    <table class="mobile-table-cards">
        <thead><tr><th>Student</th><th>Applicant type</th><th>Stage</th><th>Exam</th><th>Interview</th><th>Action</th></tr></thead>
        <tbody>
        @forelse ($applications as $a)
            <tr>
                <td data-label="Student">{{ $a->user->name }}<br><span class="muted">{{ $a->user->email }}</span></td>
                <td data-label="Applicant type">{{ $a->user->profile?->student_status ?? '—' }}<br><span class="muted">{{ $a->user->profile?->course_applied }}</span></td>
                <td data-label="Stage"><span class="badge" title="{{ $a->stage_label }}">{{ \Illuminate\Support\Str::before($a->stage_label, ' - ') }}</span></td>
                <td data-label="Exam">{{ $a->examAppointment?->appointment_date->format('M j, Y') ?? '—' }}<br>@if($a->exam_result)<span class="badge {{ $a->exam_result==='passed'?'ok':'bad' }}">{{ $a->exam_result }}</span>@endif</td>
                <td data-label="Interview">{{ $a->interviewAppointment?->appointment_date->format('M j, Y') ?? '—' }}</td>
                <td data-label="Action"><a class="btn ghost sm" href="{{ route('admin.applications.show', $a) }}" aria-label="Open application for {{ $a->user->name }}">Open application</a></td>
            </tr>
        @empty <tr><td colspan="6" class="muted">No applications found.</td></tr> @endforelse
        </tbody>
    </table>
    {{ $applications->links() }}
</div>
@endsection
