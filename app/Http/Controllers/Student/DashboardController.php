<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $application = $user->application()->with(['examAppointment', 'interviewAppointment', 'feeClearances'])->firstOrFail();
        $catEvidence = $application->documents()->where('requirement_key', 'cat_pass_evidence')->latest('id')->first();

        return view('student.dashboard', [
            'user'          => $user,
            'profile'       => $user->profile,
            'application'   => $application,
            'catEvidence'   => $catEvidence,
            'announcements' => Announcement::latest()->take(3)->get(),
            'notifications' => $user->notifications()->latest()->take(5)->get(),
        ]);
    }
}
