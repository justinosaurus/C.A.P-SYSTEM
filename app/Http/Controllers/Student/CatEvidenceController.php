<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;

class CatEvidenceController extends Controller
{
    public function create()
    {
        $application = auth()->user()->application()->firstOrFail();
        abort_unless($application->stage === 'eligibility_pending', 404);

        $catEvidence = $application->documents()
            ->where('requirement_key', 'cat_pass_evidence')
            ->latest('id')
            ->first();

        return view('student.cat-evidence', compact('application', 'catEvidence'));
    }

    public function store(Request $request)
    {
        $application = auth()->user()->application()->firstOrFail();
        abort_unless($application->stage === 'eligibility_pending', 403, 'CAT evidence can only be uploaded while eligibility is pending.');

        $data = $request->validate([
            'cat_evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'cat_evidence.max' => 'The CAT result file must be 5 MB or smaller.',
            'cat_evidence.mimes' => 'The CAT result must be a PDF, JPG, or PNG file.',
        ]);

        $latest = $application->documents()
            ->where('requirement_key', 'cat_pass_evidence')
            ->latest('id')
            ->first();
        $file = $data['cat_evidence'];
        $path = $file->store("cat-evidence/{$application->id}", 'local');

        $application->documents()->create([
            'label' => 'CAT Pass Evidence',
            'requirement_key' => 'cat_pass_evidence',
            'version' => $latest ? $latest->version + 1 : 1,
            'status' => Document::STATUS_UPLOADED,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'replaces_document_id' => $latest?->id,
        ]);

        return back()->with('success', 'CAT result uploaded. College staff can now review your eligibility.');
    }
}