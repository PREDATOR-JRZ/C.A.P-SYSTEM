# CICS Admissions Portal

Laravel application for the CICS admissions workflow (student registration, requirements, exam/interview scheduling, results, and batching).

## Requirements

- PHP 8.3+
- Composer
- Node.js & npm (for frontend assets)
- A database supported by Laravel (MySQL, MariaDB, PostgreSQL, SQLite, etc.)

## Setup

1. Install PHP dependencies:
   ```bash
   composer install
   ```
2. Create your environment file and app key (if needed):
   ```bash
   copy .env.example .env   # Windows
   p  php artisan migratehp artisan key:generate
   ```
3. Configure `.env` with your database and mail settings (use Mailpit/Mailtrap for local testing).
4. Run migrations and seed the default admin account:
   ```bash
 
   php artisan db:seed --class=AdminSeeder
   ```
   The notifications table migration is already included in this repository, so you do not need to run `php artisan make:notifications-table` when setting up from a fresh clone. If that migration is ever missing, generate it with `php artisan make:notifications-table` before running migrations.

   Default admin: `admin@cics.test` / `ChangeMe123!` (change it immediately).
5. Install frontend dependencies and build assets:
   ```bash
   npm install
   npm run build
   ```
6. Start the application:
   ```bash
   php artisan serve
   ```

### Firebase email/password authentication

1. In Firebase Console, create a project, enable **Authentication → Sign-in method → Email/Password**, and add the app's local and production hostnames under **Authentication → Settings → Authorized domains**.
2. Register a Web App in the project and copy its web configuration values into `.env`: `FIREBASE_API_KEY`, `FIREBASE_AUTH_DOMAIN`, `FIREBASE_PROJECT_ID`, `FIREBASE_STORAGE_BUCKET`, `FIREBASE_MESSAGING_SENDER_ID`, and `FIREBASE_APP_ID`. These web values are public client configuration, not service-account credentials.
3. Create a Firebase Admin SDK service-account JSON file and set `FIREBASE_CREDENTIALS` to its absolute path. Keep the JSON outside the repository and never expose or commit it.
4. Ensure the PHP `sodium` extension is enabled, then run `php artisan migrate` to add Firebase UID linking.
5. Registration and login require verified Firebase email addresses. Firebase sends verification emails; configure the Firebase email template/sender before production use. Existing local accounts can use **Set up Firebase sign-in for an existing account**, verify their email, then log in to link the Firebase UID to the existing CICS account.
6. Login is split into email and password steps; student registration is a four-step flow for personal information, course/status, contact information, and account details.

### Scheduler (Step 6: dispose failed accounts)

Add a cron/scheduled task to run Laravel's scheduler every minute:

```bash
php /path/to/artisan schedule:run >> /dev/null 2>&1
```

The app schedules `applications:dispose-failed` daily (see [routes/console.php](routes/console.php)). You can also run it manually:

```bash
php artisan applications:dispose-failed
```

## Project notes

- Role-based access is registered in [bootstrap/app.php](bootstrap/app.php) via the `role` middleware alias.
- Admission rules and configurable values live in [config/cics.php](config/cics.php) (courses, requirements per status, reminders, slot count, batch count, retention days).
- Uploaded requirement files are stored privately under `storage/app/private/requirements/...` and served only to the owner or an admin.

## Workflow map

| Step | Description | Where |
| --- | --- | --- |
| 1 | Register student account (personal info, status, contacts) | [app/Http/Controllers/Auth/RegisterController.php](app/Http/Controllers/Auth/RegisterController.php), [resources/views/auth/register.blade.php](resources/views/auth/register.blade.php) |
| 2 | Upload admission test result and requirements | [app/Http/Controllers/Student/RequirementController.php](app/Http/Controllers/Student/RequirementController.php), [resources/views/student/requirements.blade.php](resources/views/student/requirements.blade.php) |
| 3 | Schedule CICS exam (slots/day configurable) | [app/Http/Controllers/Student/AppointmentController.php](app/Http/Controllers/Student/AppointmentController.php), [app/Services/SlotService.php](app/Services/SlotService.php) |
| 4 | Confirmation slip with reference number, requirements, reminders | [app/Mail/AppointmentConfirmation.php](app/Mail/AppointmentConfirmation.php), [resources/views/partials/slip.blade.php](resources/views/partials/slip.blade.php) |
| 5 | Redirect to student dashboard | [app/Http/Controllers/Student/AppointmentController.php](app/Http/Controllers/Student/AppointmentController.php) |
| 6 | Record/release exam results; dispose failed accounts after retention | [app/Http/Controllers/Admin/ApplicationController.php](app/Http/Controllers/Admin/ApplicationController.php), [app/Console/Commands/DisposeFailedAccounts.php](app/Console/Commands/DisposeFailedAccounts.php) |
| 7 | Schedule interview (passed applicants) | [app/Http/Controllers/Student/AppointmentController.php](app/Http/Controllers/Student/AppointmentController.php) |
| 8 | Notify applicant of approval/status | [app/Http/Controllers/Admin/ApplicationController.php](app/Http/Controllers/Admin/ApplicationController.php), [app/Notifications/StatusUpdated.php](app/Notifications/StatusUpdated.php) |
| 9 | Group approved applicants into fee batches | [app/Http/Controllers/Admin/ApplicationController.php](app/Http/Controllers/Admin/ApplicationController.php) |

## Stage flow (`applications.stage`)

`registered -> requirements_submitted -> exam_scheduled -> exam_passed | exam_failed`  
`exam_passed -> interview_scheduled -> approved | not_approved -> batched`

Each controller checks the current stage before allowing an action so steps cannot be skipped.

## Customization

- [config/cics.php](config/cics.php): courses, requirement lists per status, reminders, slot count, batch count, retention days.
- [resources/views/student/about.blade.php](resources/views/student/about.blade.php): replace placeholders with official CICS history and course descriptions.
- [resources/views/partials/slip.blade.php](resources/views/partials/slip.blade.php): swap the CSS-drawn stamp for an official image if needed.
- Mail is sent synchronously by default; switch to queued mail if you run a queue worker.
