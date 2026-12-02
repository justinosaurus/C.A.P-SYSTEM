<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('student.profile', ['profile' => auth()->user()->profile]);
    }

    public function update()
    {
        abort(403, 'Personal information is managed by admissions staff.');
    }
}
