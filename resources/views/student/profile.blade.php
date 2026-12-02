@extends('layouts.app')
@section('title', 'Personal Information')
@section('content')
<div class="card">
    <h1 style="font-size:1.55rem;margin-top:0">Personal information</h1>
    <p class="muted">These details are managed by admissions staff. Contact the CICS admissions office if something needs correction.</p>

    <dl class="profile-details">
        @foreach ([
            'First name' => $profile->first_name,
            'Middle name' => $profile->middle_name,
            'Last name' => $profile->last_name,
            'Birthdate' => $profile->birthdate?->format('F j, Y'),
            'Sex' => $profile->sex,
            'Contact number' => $profile->contact_number,
            'Address' => $profile->address,
            'Previous school' => $profile->previous_school,
            'Parent / Guardian' => $profile->guardian_name,
            'Guardian contact' => $profile->guardian_contact,
            'Applicant status' => $profile->student_status,
            'Course applied' => $profile->course_applied,
            'Email' => auth()->user()->email,
        ] as $label => $value)
            <div class="profile-detail">
                <dt>{{ $label }}</dt>
                <dd>{{ filled($value) ? $value : '—' }}</dd>
            </div>
        @endforeach
    </dl>
</div>
@endsection
