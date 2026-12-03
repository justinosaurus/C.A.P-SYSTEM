<?php

return [
    'daily_slots'     => 50,
    'booking_window'  => 30,
    'dispose_days'    => 30,
    'max_fee_batches' => 3,

    'student_statuses' => ['Freshman', 'Transferee', 'Shifter', 'Irregular'],

    'courses' => [
        'BSIT' => 'Bachelor of Science in Information Technology',
        'BSIS' => 'Bachelor of Science in Information Systems',
    ],

    'requirements' => [
        'Freshman' => [
            'Form 138 / Report Card', 'Certificate of Good Moral Character',
            'PSA Birth Certificate', '2x2 ID Pictures',
        ],
        'Transferee' => [
            'Transcript of Records', 'Honorable Dismissal',
            'Certificate of Good Moral Character', 'PSA Birth Certificate', '2x2 ID Pictures',
        ],
        'Shifter' => [
            'Approved Shifting Form', 'Copy of Grades',
            'Certificate of Good Moral Character', '2x2 ID Pictures',
        ],
        'Irregular' => [
            'Copy of Grades', 'Study Load / Advising Form',
            'Certificate of Good Moral Character', '2x2 ID Pictures',
        ],
    ],

    'fee_clearances' => [
        'department_fee' => ['label' => 'Department Fee', 'required' => true],
        'insurance_fee' => ['label' => 'Insurance Fee', 'required' => true],
    ],

    'reminders' => [
        'Print this slip and bring it on your appointment date as evidence.',
        'Arrive at least 30 minutes before your scheduled time.',
        'Bring a valid ID and the original copies of your requirements.',
        'This slip is invalid without the reference number and the CICS stamp.',
    ],
];
