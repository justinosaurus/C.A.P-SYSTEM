# CICS Pre-Enrollment Evaluation System

A Laravel application for managing CICS applicants after the university CAT exam and before manual PRISM enrollment. PRISM remains the official university system of record; authorized college staff record the handoff here.

## Offline presentation setup

The `dev-offline` branch uses local Laravel email/password authentication and the project's MySQL/MariaDB database. It does not contact Firebase or require an email service at runtime. Page styles and scripts are served from the app itself.

Use a machine where the PHP dependencies are already installed (the `vendor` directory is present) and MySQL/MariaDB is running. In PowerShell, from the project folder:

1. Copy `.env.example` to `.env`.
2. Create a local database named `cics_admissions` in phpMyAdmin or MySQL.
3. Confirm `.env` uses the local database host, name, username, and password. The example defaults are `127.0.0.1:3306`, database `cics_admissions`, username `root`, and a blank password.
4. Run:

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open the local URL printed by `php artisan serve`. To reset the presentation data and demo staff account, run `php artisan migrate:fresh --seed`.

### Presentation accounts

The seeder creates the staff account:

- Email: `admin@cics.test`
- Password: `ChangeMe123!`

Use **Register a student account** to create an applicant. Local presentation accounts are marked verified immediately, so the student can sign in without email. Use a second browser profile or a private window to sign in as staff and demonstrate review, evaluation, fee clearance, and PRISM handoff.

## Workflow overview

- Student registration starts at `eligibility_pending`; the student uploads CAT pass evidence, then staff review it and confirm eligibility.
- After CAT eligibility is confirmed, students upload the remaining required documents. Uploading does not approve a document; staff review each submission.
- Exam scheduling is available only after required documents are approved or waived.
- Interview scheduling is available only after the exam is passed.
- Students pay Department and Insurance fees in person. Staff record each payment or authorized waiver before PRISM eligibility.
- Authorized staff manually record PRISM encoding and the official enrollment reference/date.
- Workflow transitions are recorded in the application status log.

## Requirements

- PHP 8.3 or newer with PDO MySQL enabled
- A local MySQL/MariaDB server
- Composer dependencies installed locally

No Node/npm build is needed for the current inline-CSS and local JavaScript interface. Do not run `composer install` during an offline presentation; it may need to download packages.

## Useful commands

```powershell
php artisan route:list
php artisan migrate:status
php artisan serve
```

For the feature tests when a local test environment is available:

```powershell
php artisan test
```
