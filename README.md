# Training Subsidy Management System

Internal Laravel application for submitting and approving employee training subsidy requests.

## Included workflow

- Local administrator-provisioned accounts with forced first-login password change
- Employee, department, direct-manager, department-head, HR, and fallback hierarchy
- CSV employee import and administrator maintenance screens
- Versioned subsidy policies with configurable eligibility, caps, percentages, annual limits, effective dates, dynamic fields, and required documents
- Private application attachments
- Sequential senior → department head → HR approvals
- Rejection reasons with edit-and-restart resubmission rounds
- Bilingual English/Traditional Chinese interface
- Audit and status history

V1 intentionally does not include email notifications, in-app notifications, reimbursement/payment processing, delegated approvals, escalation jobs, or report exports.

## Requirements

- PHP 8.4 or newer supported by the selected Laravel 12 dependencies
- Composer 2.x
- Node.js and npm
- MySQL/MariaDB for deployment, or SQLite for local development/tests

## Local setup

The repository is on a Windows network share. Use the mapped drive (`I:`) or another local/mapped working directory for Composer commands.

```powershell
composer install --prefer-source
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The seed command creates a clearly marked placeholder policy and demo hierarchy. If `SEED_DEFAULT_PASSWORD` is not set, it prints a randomly generated temporary password once. For a repeatable local seed, set `SEED_DEFAULT_PASSWORD` to a secure development-only value before running the seed command. All seeded accounts require a password change on first login.

For test execution:

```powershell
php artisan test
```

## Windows deployment

1. Configure `.env` with `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, and MySQL/MariaDB connection values.
2. Point WAMP/Apache or IIS at the Laravel `public` directory, not the repository root.
3. Ensure PHP extensions required by Laravel and the database driver are enabled.
4. Run `composer install --no-dev --optimize-autoloader` and `npm run build` during deployment.
5. Run `php artisan migrate --force`.
6. Grant the web process write access to `storage` and `bootstrap/cache`.
7. Keep application attachments in the private local disk; do not expose `storage/app/private` as a public directory.
8. Configure database and private-storage backups before production use.

## Initial configuration

After first login, an administrator or HR user should:

1. Replace the placeholder subsidy policy with company-approved rules.
2. Review departments, department heads, direct managers, and HR users.
3. Set the active HR fallback approver in System settings.
4. Review bilingual policy labels and required document types.
5. Remove or deactivate demo accounts before production use.
