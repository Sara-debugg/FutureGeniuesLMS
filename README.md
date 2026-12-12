# FutureGenius LMS

Laravel 13 / PHP 8.4 / MySQL learning application for STEM, coding and AI education.

## Working application modules

- Student, instructor, parent and administrator dashboards; instructor signup requires admin activation.
- Course and lesson studio, free enrollment and payment-gated premium access.
- MCQ automatic scoring; coding and written answers with instructor grading and feedback.
- Assignments, private attachments, grading, deadlines and one-time achievement points.
- Zoom/Teams meeting links, in-person venue scheduling and instructor-recorded attendance.
- Scoped learner reports, participation bars, quiz results and CSV export.
- Automatic threshold badges, leaderboard and printable course completion certificates.
- Private messaging between administrators, assigned instructors, students and linked parents.
- Unread-message badges refresh every 30 seconds; received messages support contextual replies, every role can edit only its own sent messages, and only administrators can recoverably delete messages.
- Separate Video Lectures, Mini Projects, Logic Lab, Notes & Resources and Quizzes pages, with instructor-controlled lesson placement.
- Profile/password settings, email reset links, email/phone signup and Google OAuth integration.
- JazzCash/Easypaisa **manual receipt verification**, invoices and membership expiry enforcement.
- Stripe Checkout with signed webhook confirmation when an eligible merchant supplies credentials.
- SCORM 1.2 single-launch HTML ZIP import, isolated player and saved completion/suspend state.
- Local xAPI learning statements and an optional retryable external LRS forwarder.
- Public company pages, blog and admin-published project showcase.
- Versioned REST API with hashed, expiring, revocable bearer tokens.

## Existing local installation

Start XAMPP MySQL. The database is `futuregenius_lms` (port 3306). In this project folder:

```powershell
php artisan migrate --no-interaction
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://127.0.0.1:8000. Do not replace an existing `.env`, generate a new application key, or run `migrate:fresh` against existing data.

For a new installation, install Composer dependencies, copy `.env.example` only if `.env` is absent, create the MySQL database, configure its credentials, and run `php artisan key:generate` once before migrating. The app serves its CSS directly; no Node build is required for the current Blade UI.

## Jury demonstration

Local/staging only:

```powershell
php artisan db:seed --no-interaction
php artisan db:seed --class=JuryDemoSeeder --no-interaction
php artisan db:seed --class=CourseVideoSeeder --no-interaction
```

Base demo seeding resets demo account passwords and sample content; do not use it on real accounts. Demo password: `password`. Accounts: `admin@futuregenius.test`, `ayesha@futuregenius.test`, `ali@futuregenius.test`, `parent@futuregenius.test`.

Follow [JURY_GUIDE.md](JURY_GUIDE.md) for the end-to-end presentation. Use [DEPLOYMENT.md](DEPLOYMENT.md) for hosting and [API.md](API.md) for API usage.
The editable [project report draft](FINAL_REPORT.md) documents the outline, architecture, verification evidence and remaining acceptance work without claiming unverified integrations or deployment.
See [VIDEO_SOURCES.md](VIDEO_SOURCES.md) for the eight credited video lectures and instructor editing instructions.
For installations that already contain the older long lecture links, run `php artisan db:seed --class=ShortVideoSeeder` once to convert the curated lessons to short tutorials and eight-minute playback segments. Existing lesson IDs and learner progress records are retained.

## Checks

Create a separate `futuregenius_lms_testing` MySQL database and check `phpunit.xml` before running `vendor/bin/phpunit`. Tests refresh the **test database**. Run `vendor/bin/pint --format agent` for PHP formatting and `php artisan view:cache` for Blade compilation.

## Version control

The GitHub Actions workflow in `.github/workflows/tests.yml` runs the PHPUnit suite against an isolated MySQL database and compiles Blade templates on pushes and pull requests. A successful local test run is not proof that the remote workflow has run; verify the repository's Actions tab after publishing.

Keep `.env`, Composer authentication, private uploads, database dumps and credentials out of commits. Commit source, migrations, tests, `composer.lock` and documentation. Use descriptive commits for subsequent changes; do not manufacture a historical development timeline. GitHub publication requires the owner's repository URL and authenticated access.

## Integration boundaries

Live Google login needs OAuth credentials and an approved callback URL. Password-reset delivery needs SMTP. Zoom/Teams sessions join instructor-created links; automatic provider meeting creation is not implemented. JazzCash/Easypaisa use administrator-verified transfers, not their gateway APIs. Stripe requires an eligible merchant account, supported currency and webhook setup; it is not activated by this repository. Coding answers are instructor-reviewed, not executed on the server. SCORM 2004 sequencing, multi-SCO navigation, cmi5 and full LRS conformance are not claimed. Docker configuration is supplied but has not been built on this Windows host. Source is published at https://github.com/Sara-debugg/FGLMS; a hosted application URL remains pending hosting/account setup.

Official integration references: [Laravel password resets](https://laravel.com/framework/docs/passwords), [Google server OAuth](https://developers.google.com/identity/protocols/oauth2/web-server), [Stripe Checkout](https://docs.stripe.com/api/checkout/sessions), [xAPI statements](https://github.com/adlnet/xAPI-Spec/blob/master/xAPI-Data.md).
