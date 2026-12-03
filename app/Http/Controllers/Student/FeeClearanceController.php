<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\FeeClearance;
use App\Services\ApplicationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FeeClearanceController extends Controller
{
    public function __construct(private readonly ApplicationWorkflow $workflow)
    {
    }

    public function submitProof(Request $request, FeeClearance $feeClearance)
    {
        $application = auth()->user()->application()->firstOrFail();
        abort_unless($feeClearance->application_id === $application->id, 403);

        $data = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:100'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $previousProofPath = $feeClearance->proof_path;
        $newProofPath = null;
        if ($request->hasFile('proof')) {
            $file = $request->file('proof');
            $newProofPath = $file->store("fee-proofs/{$application->id}", 'local');
            $data['proof_path'] = $newProofPath;
            $data['proof_original_name'] = $file->getClientOriginalName();
        }

        try {
            $this->workflow->submitFeeProof($application, $feeClearance, auth()->user(), $data);
        } catch (\Throwable $exception) {
            if ($newProofPath) {
                Storage::disk('local')->delete($newProofPath);
            }
            throw $exception;
        }
        if ($previousProofPath && $newProofPath && $previousProofPath !== $newProofPath) {
            Storage::disk('local')->delete($previousProofPath);
        }

        return back()->with('success', 'Fee proof submitted for staff verification.');
    }

    public function showProof(FeeClearance $feeClearance)
    {
        $application = $feeClearance->application;
        $owner = $application->user_id === auth()->id();
        $reviewer = auth()->user()->canReviewRequirements() || auth()->user()->canRecordEvaluation();
        abort_unless(($owner || $reviewer) && $feeClearance->proof_path, 404);

        return Storage::disk('local')->response($feeClearance->proof_path, $feeClearance->proof_original_name);
    }
}
