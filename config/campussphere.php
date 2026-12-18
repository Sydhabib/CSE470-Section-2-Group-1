<?php

return [
    // F1: only institutional emails can register. The domain decides the starting role.
    'email_domains' => [
        'g.bracu.ac.bd' => 'student',
        'bracu.ac.bd' => 'faculty',
        'campussphere.edu' => 'student', // demo domain used by the seeded accounts
    ],

    // show the email verification code on screen while APP_ENV=local (no mail server in the lab)
    'show_codes_locally' => env('CAMPUS_SHOW_CODES', true),

    'roles' => ['student', 'tutor', 'faculty', 'driver', 'admin'],

    // F3: every permission the app checks, grouped for the matrix page
    'permissions' => [
        'Resource exchange' => [
            'resources.list' => 'List items for rent',
            'rentals.request' => 'Request a rental',
        ],
        'Tutoring' => [
            'tutoring.offer' => 'Offer tutoring (tutor profile)',
            'tutoring.book' => 'Book a tutoring session',
        ],
        'Exams' => [
            'exams.manage' => 'Question bank and exam builder',
            'exams.grade' => 'Override scores and handle regrades',
            'exams.take' => 'Take online exams',
        ],
        'Facilities' => [
            'rooms.book' => 'Reserve rooms',
            'timetable.generate' => 'Generate timetables and seat plans',
            'attendance.run' => 'Open QR attendance sessions',
            'consultation.host' => 'Publish consultation hours',
            'assets.issue' => 'Issue and receive AV equipment',
            'maintenance.manage' => 'Assign and resolve maintenance reports',
        ],
        'Transit' => [
            'transit.drive' => 'Driver console (GPS, occupancy)',
            'transit.manage' => 'Routes, shifts and alerts',
        ],
        'Governance' => [
            'notices.publish' => 'Publish notices',
            'clubs.advise' => 'Review club proposals as advisor',
            'reports.view' => 'Analytics and semester reports',
        ],
    ],

    // default matrix written by the seeder (admin always has everything)
    'default_permissions' => [
        'student' => ['resources.list', 'rentals.request', 'tutoring.offer', 'tutoring.book', 'exams.take', 'rooms.book'],
        'tutor' => ['resources.list', 'rentals.request', 'tutoring.offer', 'tutoring.book', 'exams.take', 'rooms.book'],
        'faculty' => ['exams.manage', 'exams.grade', 'rooms.book', 'attendance.run', 'consultation.host', 'notices.publish', 'clubs.advise', 'reports.view', 'timetable.generate'],
        'driver' => ['transit.drive'],
    ],

    'resource_categories' => ['textbook', 'lab_gear', 'electronics', 'calculator', 'stationery', 'sports', 'other'],
    'conditions' => ['new' => 1.0, 'good' => 0.85, 'fair' => 0.7, 'worn' => 0.5],

    // F9/F10: the inspection checklist used before and after a rental
    'inspection_checklist' => [
        'cover' => 'Cover / body has no new damage',
        'pages' => 'Pages / parts complete',
        'markings' => 'No new writing or markings',
        'function' => 'Works as described',
        'accessories' => 'Accessories included',
    ],

    // starting wallet for every new account (F48)
    'welcome_tokens' => 2000,


    // sidebar: module => features [number, label, route, guard]; guard = permission name or "admin"
    'modules' => [
        ['1. Verification & Access', [
            [1, 'Institutional Email Verification', 'account.show', null],
            [2, 'Digital ID Verification', 'id.show', null],
            [3, 'RBAC Permission Matrix', 'permissions.index', 'admin'],
            [4, 'Trust & Reputation Engine', 'trust.index', null],
            [5, 'Suspension & Flagging', 'admin.users.index', 'admin'],
        ]],
        ['2. Resource Exchange', [
            [6, 'Resource & Textbook Catalog', 'resources.index', null],
            [7, 'Real-Time Stock Tracker', 'resources.stock', null],
            [8, 'Deposit & Fee Calculator', 'resources.calculator', null],
            [9, 'Pre-Rental Photo Checklist', 'rentals.pre_rental', null],
            [10, 'Post-Rental Inspection', 'rentals.returns', null],
            [11, 'Condition Photo Hashing', 'rentals.hashes', null],
            [12, '4-Digit PIN Handshake', 'rentals.pin', null],
            [13, 'Rental Calendar Booking', 'resources.calendar', null],
            [14, 'Deposit Hold & Release', 'rentals.deposits', null],
            [15, 'Damage Dispute Audit Log', 'disputes.index', null],
        ]],
        ['3. Peer Tutoring', [
            [16, 'Micro-Tutoring Directory', 'tutors.index', null],
            [17, 'Course Code Matching', 'tutors.match', null],
            [18, 'Tutor Availability Grid', 'tutors.me', 'tutoring.offer'],
            [19, 'Session Booking & Confirm', 'tutoring.sessions', null],
            [20, 'Tutor Rating & Feedback', 'tutoring.ratings', null],
        ]],
        ['4. Academic & Exams', [
            [21, 'Tagged Question Bank', 'questions.index', 'exams.manage'],
            [22, 'Rule-Based Exam Builder', 'exams.builder', 'exams.manage'],
            [23, 'Timed Auto-Save Engine', 'exams.index', null],
            [24, 'Session Resume Recovery', 'exams.resume', null],
            [25, 'Objective Auto-Grading', 'exams.objective', null],
            [26, 'Short-Answer & Essay Grader', 'exams.subjective', null],
            [27, 'Instructor Score Override', 'grading.index', 'exams.grade'],
            [28, 'Tab-Switch Detection', 'grading.integrity_log', 'exams.grade'],
            [29, 'Similarity / Plagiarism Check', 'grading.similarity', 'exams.grade'],
            [30, 'Performance Analytics', 'analytics.students', null],
            [31, 'Re-Evaluation Workflow', 'regrades.index', null],
        ]],
        ['5. Facility Logistics', [
            [32, 'Room Availability', 'rooms.index', null],
            [33, 'Conflict-Free Booking', 'bookings.index', null],
            [34, 'Timetable Generator', 'timetable.index', null],
            [35, 'Exam Seat Plan Generator', 'seatplans.index', null],
            [36, 'QR Attendance & Entrance', 'attendance.index', null],
            [37, 'Consultation Scheduling', 'consultations.index', null],
            [38, 'AV Equipment Lending Log', 'assets.index', null],
            [39, 'Overdue Late Fee Engine', 'assets.overdue', null],
            [40, 'Maintenance Reporting', 'maintenance.index', null],
        ]],
        ['6. Campus Transit', [
            [41, 'Shuttle Route Directory', 'transit.index', null],
            [42, 'Fleet Vehicle GPS Map', 'transit.map', null],
            [43, 'Occupancy Capacity Monitor', 'transit.occupancy', null],
            [44, 'Stop-by-Stop ETA Engine', 'transit.eta', null],
            [45, 'Driver Shift Scheduler', 'transit.shifts', 'transit.manage'],
            [46, 'Delay & Emergency Alerts', 'transit.alerts', null],
        ]],
        ['7. Governance & Reports', [
            [47, 'Booking-Linked Messaging', 'messages.index', null],
            [48, 'Double-Entry Token Ledger', 'wallet.index', null],
            [49, 'Escrow Hold & Release', 'escrow.index', null],
            [50, 'Dispute Arbitration Panel', 'arbitration.index', 'admin'],
            [51, 'Notice Broadcast Engine', 'notices.index', null],
            [52, 'Safety & Misconduct Tool', 'safety.index', null],
            [53, 'Club Proposal Workflow', 'clubs.index', null],
            [54, 'Utilization Analytics', 'analytics.dashboard', 'reports.view'],
            [55, 'Immutable Audit Logger', 'audit.index', 'admin'],
            [56, 'Semester PDF Exporter', 'reports.exporter', 'reports.view'],
        ]],
    ],

    'weekdays' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
];
