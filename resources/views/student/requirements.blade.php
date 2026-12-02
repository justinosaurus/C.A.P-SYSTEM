@extends('layouts.app')
@section('title', 'Upload Requirements')
@section('content')
<div class="card">
    <h2>Requirements &amp; Manual Review</h2>
    <p class="muted">Upload PDF, JPG, or PNG files (max 5 MB each). Files are reviewed manually by college staff; uploading does not mean approved.</p>
    @if ($errors->any()) <div class="alert error">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div> @endif

    <form method="POST" action="{{ route('student.requirements.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="table-scroll" role="region" aria-label="Requirement uploads">
        <table class="mobile-table-cards">
            <thead><tr><th>Requirement</th><th>Upload and review</th><th>Staff note</th><th>Upload action</th></tr></thead>
            <tbody>
            @foreach ($requirements as $label)
                @php $doc = $uploaded[$label] ?? null; @endphp
                <tr>
                    <td data-label="Requirement"><strong>{{ $label }}</strong></td>
                    <td data-label="Upload and review">
                        @if($doc)
                            <div><span class="badge {{ $doc->isApprovedOrWaived() ? 'ok' : (in_array($doc->status,['rejected','resubmission_requested']) ? 'bad' : 'warn') }}">{{ str_replace('_', ' ', $doc->status) }}</span></div>
                            <a href="{{ route('student.documents.show', $doc) }}" target="_blank" rel="noopener">{{ $doc->original_name }}</a>
                        @else
                            <span class="badge warn">Not uploaded</span>
                        @endif
                    </td>
                    <td data-label="Staff note">{{ $doc?->student_visible_note ?: 'No note from staff' }}</td>
                    <td data-label="Upload action">
                        @if($canUpload && (!$doc || $doc->canBeReplacedByStudent()))
                            <label class="sr-only" for="file-{{ $loop->index }}">Upload {{ $label }}</label><input id="file-{{ $loop->index }}" type="file" name="files[{{ $label }}]" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="upload-help">
                        @else
                            <span class="muted">Locked</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p class="muted" id="upload-help">Accepted files: PDF, JPG, PNG. Maximum 5 MB per file. Uploaded files remain pending until college staff review them.</p>
        <p>
            @if($canUpload)
                <button class="btn">Save uploads</button>
            @endif
            <a class="btn ghost" href="{{ route('student.dashboard') }}">Back to dashboard</a>
        </p>
    </form>

    @if($canSubmit)
        <form method="POST" action="{{ route('student.requirements.submit') }}" style="margin-top:1rem">
            @csrf
            <button class="btn ok" onclick="return confirm('Submit all required documents for manual review?')">Submit for Review</button>
        </form>
    @endif
</div>
@endsection
