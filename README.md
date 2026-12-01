# CampusSphere — Smart Campus Logistics, Academic & Peer Resource Platform

**Course:** CSE470 (Software Engineering) | **Section:** 02 | **Group:** 01  
**Faculty:** Nazmul Islam (`nazmul.islam1@bracu.ac.bd`)

## Team Members & Assigned Modules
- **Farzana Rahman Prity (`23301614`):** Module 1 — Peer Resource Exchange & Rental Logistics (`F1–F5`)
- **Syed MD. Habibul Bashar (`22201739`):** Module 2 — Campus Facility Logistics, Attendance & Account Governance (`F6–F10`)
- **Dilsad Reza Ornob (`22299159`):** Module 3 — Peer Tutoring Services & Handover Verification (`F11–F15`)
- **Nazifa Islam Mouly (`21201608`):** Module 4 — Academic Operations & Online Examination Engine (`F16–F20`)

## Technology Stack & Architecture
- **Architecture:** Strict Model-View-Controller (MVC) + Domain Services (`app/Services/`)
- **Backend Framework:** Laravel 12 (PHP 8.2+)
- **Frontend (View Layer):** Blade Templates, HTML5, CSS3, Bootstrap 5, Vanilla JS
- **Database:** MySQL 8.0 / MariaDB (SQLite supported for local dev/testing) via Eloquent ORM
- **Packages:** `simplesoftwareio/simple-qrcode` (QR graphic rendering for `F8`)

## Environment Requirements & Setup
1. PHP >= 8.2 with `pdo_sqlite`, `pdo_mysql`, `gd`, `zip`, `mbstring`, and `openssl` enabled
2. Composer 2.x
3. Clone & run locally:
   ```bash
   git clone https://github.com/Sydhabib/CSE470-Section-2-Group-1.git
   cd CSE470-Section-2-Group-1
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
