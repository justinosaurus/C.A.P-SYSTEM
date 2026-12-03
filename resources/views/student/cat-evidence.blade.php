@extends('layouts.app')
@section('title', 'CAT Eligibility')
@section('content')
<div class="card">
    <p class="eyebrow">Step 1 · CAT eligibility</p>
    <h1>Upload your CAT pass result</h1>
    <p class="muted">College staff will review this evidence before you can continue to the CICS requirements.</p>

    @if ($errors->any()) <div class="alert error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif

    @if($catEvidence)
        <div class="alert success">
            <strong>CAT evidence uploaded</strong>
            <p><a href="{{ route('student.documents.show', $catEvidence) }}" target="_blank" rel="noopener">{{ $catEvidence->original_name }}</a> · uploaded {{ $catEvidence->created_at->format('M j, Y g:i A') }}</p>
            <p class="muted">You can replace the file while staff review is pending.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('student.cat-evidence.store') }}" enctype="multipart/form-data">
        @csrf
        <label for="cat-evidence">CAT result / proof of passing</label>
        <input id="cat-evidence" type="file" name="cat_evidence" accept=".pdf,.jpg,.jpeg,.png" required>
        <p class="muted">Accepted files: PDF, JPG, or PNG. Maximum 5 MB.</p>
        <div class="row">
            <button class="btn">{{ $catEvidence ? 'Replace CAT result' : 'Upload CAT result' }}</button>
            <a class="btn ghost" href="{{ route('student.dashboard') }}">Back to dashboard</a>
        </div>
    </form>
</div>
@endsection