<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\FeeClearance;
use Illuminate\Support\Facades\Storage;

class FeeClearanceController extends Controller
{
    public function showProof(FeeClearance $feeClearance)
    {
        $application = $feeClearance->application;
        $reviewer = auth()->user()->canReviewRequirements() || auth()->user()->canRecordEvaluation();
        abort_unless($reviewer && $feeClearance->proof_path, 404);

        return Storage::disk('local')->response($feeClearance->proof_path, $feeClearance->proof_original_name);
    }
}