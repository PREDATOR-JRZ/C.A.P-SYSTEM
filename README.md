# CICS Pre-Enrollment Evaluation System

A Laravel application for managing CICS applicants after the university CAT exam and before manual PRISM enrollment.

This guide is written for beginners using Windows. All commands use **PowerShell**.

## What this application does

- Students register and upload admission requirements.
- Admissions staff manually review each document.
- The system controls exam and interview scheduling.
- Staff verify or waive the Department and Insurance fees.
- Authorized staff record the manual PRISM handoff and final enrollment.
- PRISM is not replaced; it remains the official university system of record.

## Software required

Install these first:

1. **PHP 8.3 or newer**
2. **Composer**
3. **MySQL or MariaDB**
4. **Git**

For an easy Windows setup, install XAMPP, Composer, and Git. XAMPP provides PHP and MySQL. During XAMPP installation, use the default folder:

```text
C:\xampp
```

Enable PHP extensions after installation:

1. Open `C:\xampp\php\php.ini`.
2. Search for these lines:

   ```ini
   ;extension=pdo_mysql
   ;extension=sodium
   ```

3. Remove the `;` from the beginning of both lines.
4. Save the file.
5. Restart Apache and MySQL from the XAMPP Control Panel.

Check your installation:

```powershell
php --version
composer --version
git --version
```

Each command should display a version number.

## 1. Get the project

If GitHub is already open in VS Code, open a terminal in the project folder. Otherwise:

```powershell
git clone https://github.com/justinosaurus/C.A.P-SYSTEM.git
cd C.A.P-SYSTEM
code .
```

The project folder must remain your current folder whenever you run Laravel commands.

## 2. Install PHP dependencies

```powershell
composer install
```

Do not create or edit the `vendor` folder manually.

## 3. Create the local environment file

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

If a command says that Laravel cannot run, confirm that you are inside the project folder and then run:

```powershell
composer dump-autoload
```

## 4. Create the MySQL database

1. Start MySQL in XAMPP.
2. Open `http://localhost/phpmyadmin`.
3. Select **New**.
4. Name the database `cics_admissions`.
5. Select **Create**.

The database name may be changed later, but it must match `.env`.

## 5. Configure `.env`

Open `.env` in VS Code and update these values:

```env
APP_NAME="CICS Admissions"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cics_admissions
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

For XAMPP, `DB_USERNAME` is usually `root` and `DB_PASSWORD` is blank.

Do not commit `.env`. It is ignored by Git because it contains local settings and secrets.

## 6. Run database migrations

```powershell
php artisan migrate
```

This creates the users, applications, documents, appointments, fees, status logs, notifications, sessions, cache, and queue tables.

Create the default administrator:

```powershell
php artisan db:seed --class=AdminSeeder
```

Default administrator:

- Email: `admin@cics.test`
- Password: `ChangeMe123!`

Change this password immediately after testing. Never use the default password on a public or production server.

To rebuild a disposable local database:

```powershell
php artisan migrate:fresh --seed
```

Only use `migrate:fresh` in development. It deletes all database data.

## 7. Configure Firebase Authentication

Firebase is required for registration and login.

### Create or open the Firebase project

1. Open the Firebase Console.
2. Open or create a project.
3. Select **Authentication**.
4. Open **Sign-in method**.
5. Enable **Email/Password**.
6. Under **Authentication → Settings → Authorized domains**, add:
   - `localhost`
   - `127.0.0.1`

For a public server, add that server's domain too.

### Add the web app configuration

1. In Firebase Project Settings, open **Your apps**.
2. Register a Web App if none exists.
3. Copy the Firebase web configuration.
4. Add it to `.env`:

```env
FIREBASE_API_KEY=
FIREBASE_AUTH_DOMAIN=
FIREBASE_PROJECT_ID=
FIREBASE_STORAGE_BUCKET=
FIREBASE_MESSAGING_SENDER_ID=
FIREBASE_APP_ID=
FIREBASE_CREDENTIALS=
```

For example, the values map as follows:

- `apiKey` → `FIREBASE_API_KEY`
- `authDomain` → `FIREBASE_AUTH_DOMAIN`
- `projectId` → `FIREBASE_PROJECT_ID`
- `storageBucket` → `FIREBASE_STORAGE_BUCKET`
- `messagingSenderId` → `FIREBASE_MESSAGING_SENDER_ID`
- `appId` → `FIREBASE_APP_ID`

The Firebase web configuration is public client configuration. Do not confuse it with the Admin SDK JSON file.

### Add the Firebase Admin SDK credentials

1. In Firebase Console, open **Project Settings → Service accounts**.
2. Select **Generate new private key**.
3. Download the JSON file.
4. Place it outside the project, for example:

```text
C:\cics-secrets\firebase-admin.json
```

5. Add the absolute path to `.env`:

```env
FIREBASE_CREDENTIALS="C:\cics-secrets\firebase-admin.json"
```

Never email, upload, or commit this JSON file.

Clear Laravel's cached configuration after changing `.env`:

```powershell
php artisan config:clear
```

## 8. Start the application

```powershell
php artisan serve
```

Open:

- Application: `http://127.0.0.1:8000`
- Login: `http://127.0.0.1:8000/login`
- Register: `http://127.0.0.1:8000/register`

Keep the PowerShell window open while using the site.

Stop the server with `Ctrl+C`.

## 9. First login test

1. Open `/login`.
2. Enter `admin@cics.test`.
3. Enter `ChangeMe123!`.
4. The administrator account may need a Firebase account linked to the same email.
5. If registration login fails, confirm Firebase web values, service-account credentials, and Email/Password sign-in.

For a real deployment, create accounts with Firebase first and restrict access through the application's role system.

## Application workflow

The target stages are:

```text
eligibility_pending
→ eligible
→ requirements_submitted
→ requirements_in_review
→ requirements_approved
→ exam_scheduled
→ exam_passed
→ interview_scheduled
→ accepted_for_clearance
→ eligible_for_official_enrollment
→ prism_pending
→ officially_enrolled
```

Important rules:

- Requirements must be manually approved or waived before exam scheduling.
- An interview cannot be scheduled before an exam is marked passed.
- Department Fee and Insurance Fee must be verified or waived before PRISM eligibility.
- PRISM enrollment is manually recorded by authorized staff.
- Uploaded documents do not approve themselves.
- Fee proof does not count as a paid fee until staff verifies or waives it.

## Frontend assets

The current layout uses inline CSS and plain JavaScript. Firebase JavaScript is loaded directly from its CDN.

This means `npm install` and `npm run build` are **not required** for the current application.

## Scheduler

The application includes a scheduled command that disposes eligible failed applications after the configured retention period:

```powershell
php artisan applications:dispose-failed
```

To run Laravel's scheduler manually:

```powershell
php artisan schedule:run
```

On a server, configure a Windows Scheduled Task or system scheduler to run:

```text
php C:\path\to\C.A.P-SYSTEM\artisan schedule:run
```

The task should run every minute.

## Run tests

After dependencies and the database are set up:

```powershell
php artisan test
```

Run only the workflow and example tests:

```powershell
php artisan test tests/Feature/ExampleTest.php tests/Feature/WorkflowGatesTest.php tests/Feature/FirebaseAuthenticationTest.php
```

## Common beginner problems

### `php` is not recognized

Add `C:\xampp\php` to the Windows `Path` environment variable, then reopen PowerShell.

### `composer` is not recognized

Reinstall Composer for Windows and reopen PowerShell.

### `SQLSTATE[HY000] [1049] Unknown database`

Create the database in phpMyAdmin, then confirm `DB_DATABASE` in `.env` exactly matches its name.

### `Access denied for user 'root'@'localhost'`

Check `DB_USERNAME` and `DB_PASSWORD` in `.env`. XAMPP normally uses `root` with a blank password.

### `No application encryption key`

Run:

```powershell
php artisan key:generate
```

### Firebase says the domain is unauthorized

Add `localhost` and `127.0.0.1` under Firebase Authentication authorized domains.

### Firebase cannot find the credentials

Confirm that `FIREBASE_CREDENTIALS` is an absolute Windows path and that the JSON file exists:

```powershell
Test-Path "C:\cics-secrets\firebase-admin.json"
```

The result should be `True`.

### `bootstrap/cache` is not writable

Give the user running PHP permission to write to `bootstrap/cache` and `storage`. In a normal Windows development environment, this is usually resolved by restoring normal project-folder permissions and keeping the project outside protected folders.

### Laravel is using old configuration

Run:

```powershell
php artisan optimize:clear
```

## Project settings

- Admission rules and requirement labels: `config/cics.php`
- Firebase web/Admin configuration: `config/services.php` and `.env`
- Routes: `routes/web.php`
- Database migrations: `database/migrations`
- Workflow transitions and gates: `app/Services/ApplicationWorkflow.php`
- Main application layout: `resources/views/layouts/app.blade.php`
