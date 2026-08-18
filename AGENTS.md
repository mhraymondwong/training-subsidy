# Project Development Notes

- Stack: Laravel 12.66, PHP 8.4, Livewire 3.8, Vite/Tailwind 4, SQLite for tests, MySQL/MariaDB for deployment.
- Install dependencies with `composer install --prefer-source` and `npm install`.
- Build frontend assets with `npm run build`.
- Run migrations/seeding with `php artisan migrate --seed`.
- Run tests with `php artisan test` from a local Windows checkout. PHP on the UNC/mapped network workspace can report `vendor/autoload.php` as unreadable to PHPUnit even though Artisan works; use a local or deployment checkout for PHPUnit.
- The production web root must be Laravel's `public` directory. Attachments use the private local disk and must not be exposed publicly.

## Notion Project Workspace

- Primary page: [Training Subsidy Management](https://app.notion.com/p/3c09e87af776812a8817f8516bd4d781?pvs=204)
- Parent page: [Development](https://app.notion.com/p/3c09e87af77681fc9a50d2d531e37775?pvs=204)
- Functional requirements: [Functional Requirements](https://app.notion.com/p/3c09e87af77681daa5f3ea9d7f90f48f?pvs=204)
- When the user asks to document, summarize, or update this project, use the existing Training Subsidy Management Notion page hierarchy. Fetch the relevant page first and update it rather than creating a duplicate page.
