# CampusSphere — Smart Campus Logistics, Academic & Peer Resource Platform

**Course:** CSE470 (Software Engineering) | **Section:** 02 | **Group:** 01  
**Faculty:** Nazmul Islam (`nazmul.islam1@bracu.ac.bd`)

## Team Members & Assigned Modules
- **Farzana Rahman Prity (`23301614`):** Module 1 — Peer Resource Exchange & Rental Logistics (`F1–F5`)
- **Syed MD. Habibul Bashar (`22201739`):** Module 2 — Campus Facility Logistics, Attendance & Account Governance (`F6–F10`)
- **Dilsad Reza Ornob (`22299159`):** Module 3 — Peer Tutoring Services & Handover Verification (`F11–F15`)
- **Nazifa Islam Mouly (`21201608`):** Module 4 — Academic Operations & Online Examination Engine (`F16–F20`)

## Feature Set (56 features, all live)
Every feature below has its own page in the sidebar (green LIVE pill). The list follows the group's feature list.

### 1. Verification & Access
- F1 Institutional Email Verification
- F2 Digital ID Verification
- F3 RBAC Permission Matrix
- F4 Trust & Reputation Engine
- F5 Suspension & Flagging

### 2. Resource Exchange
- F6 Resource & Textbook Catalog
- F7 Real-Time Stock Tracker
- F8 Deposit & Fee Calculator
- F9 Pre-Rental Photo Checklist
- F10 Post-Rental Inspection
- F11 Condition Photo Hashing
- F12 4-Digit PIN Handshake
- F13 Rental Calendar Booking
- F14 Deposit Hold & Release
- F15 Damage Dispute Audit Log

### 3. Peer Tutoring
- F16 Micro-Tutoring Directory
- F17 Course Code Matching
- F18 Tutor Availability Grid
- F19 Session Booking & Confirm
- F20 Tutor Rating & Feedback

### 4. Academic & Exams
- F21 Tagged Question Bank
- F22 Rule-Based Exam Builder
- F23 Timed Auto-Save Engine
- F24 Session Resume Recovery
- F25 Objective Auto-Grading
- F26 Short-Answer & Essay Grader
- F27 Instructor Score Override
- F28 Tab-Switch Detection
- F29 Similarity / Plagiarism Check
- F30 Performance Analytics
- F31 Re-Evaluation Workflow

### 5. Facility Logistics
- F32 Room Availability (F6)
- F33 Conflict-Free Booking (F7)
- F34 Timetable Generator
- F35 Exam Seat Plan Generator
- F36 QR Attendance & Entrance
- F37 Consultation Scheduling
- F38 AV Equipment Lending Log
- F39 Overdue Late Fee Engine
- F40 Maintenance Reporting

### 6. Campus Transit
- F41 Shuttle Route Directory
- F42 Fleet Vehicle GPS Map
- F43 Occupancy Capacity Monitor
- F44 Stop-by-Stop ETA Engine
- F45 Driver Shift Scheduler
- F46 Delay & Emergency Alerts

### 7. Governance & Reports
- F47 Booking-Linked Messaging
- F48 Double-Entry Token Ledger
- F49 Escrow Hold & Release
- F50 Dispute Arbitration Panel
- F51 Notice Broadcast Engine
- F52 Safety & Misconduct Tool
- F53 Club Proposal Workflow
- F54 Utilization Analytics
- F55 Immutable Audit Logger
- F56 Semester PDF Exporter

## Technology Stack & Architecture
- **Architecture:** MVC + domain services in `app/Services/` (ledger, escrow, trust score, exam engine, similarity, timetable, seat plan, transit ETA, audit log)
- **Backend:** Laravel 12 (PHP 8.2+), Eloquent ORM, SQLite locally / MySQL in production
- **Frontend:** Blade templates, plain CSS and JS, Leaflet + OpenStreetMap for the fleet map
- **Packages:** `simplesoftwareio/simple-qrcode` (QR codes), `barryvdh/laravel-dompdf` (semester report PDF)

## Key Algorithms
- **Token ledger (F48, F49):** double-entry; every transfer writes one debit and one credit, a balance is credits minus debits, and the trial balance must be zero. Rental deposits sit in escrow until return.
- **Audit log (F55):** append-only, each row stores the SHA-256 of the previous row, so editing any old row breaks the chain (verify button on the audit page).
- **Trust score (F4):** weighted from on-time returns, ratings, disputes and flags; it changes the rental deposit multiplier.
- **Photo checks (F9 to F11):** SHA-256 for exact copies plus an 8x8 average hash with Hamming distance for near copies (computed in the browser when GD is missing).
- **Exam engine (F22 to F26):** ported from Nazifa's `exam_engine.py`: quota-based question selection, MCQ exact match, multi-select partial credit `max(0, (tp - 0.5 fp) / n)`, written score `0.5 keyword + 0.35 cosine + 0.15 depth`.
- **Peer tutoring (F16 to F20):** follows Ornob's design: slot overlap check, session status flow, code normalisation, rating average.
- **Similarity (F29):** `0.6 x Jaccard of word 3-grams + 0.4 x cosine`, code normalised first so renamed variables still match.
- **Timetable (F34) and seat plan (F35):** greedy conflict-free slot filling; seats alternate courses by column.
- **Attendance (F36):** rotating HMAC QR code valid for a 30-second window.
- **Transit (F41 to F46):** haversine distance x 1.3 road factor + stop dwell time for ETAs; driver shifts cannot overlap or exceed 10 hours a day.

## Environment Requirements & Setup
1. PHP >= 8.2 with `pdo_sqlite`, `mbstring`, `openssl` (`gd` optional)
2. Composer 2.x
3. Run locally:
   ```bash
   composer install            # add --ignore-platform-req=ext-gd if GD is missing
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```
4. Tests: `php artisan test` (every page for every role, the main forms, workflows and the algorithms).

## Demo Accounts (seeded, password `password123`)
| Role | Email |
| --- | --- |
| Admin | admin@campussphere.edu |
| Faculty | faculty@campussphere.edu |
| Tutor | tutor@campussphere.edu |
| Student | habib@campussphere.edu, farzana@campussphere.edu, ornob@campussphere.edu, nazifa@campussphere.edu |
| Driver | driver1@campussphere.edu |

New accounts register with a `@g.bracu.ac.bd` (student) or `@bracu.ac.bd` (faculty) email and confirm a 6-digit code.
