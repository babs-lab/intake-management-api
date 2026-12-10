# Intake Management API

Laravel 12 API for the Intake Management portal (Sanctum auth + Spatie roles).

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

The API runs on `http://localhost:8000` by default.

## Seeded test accounts (local/dev)

Run `php artisan db:seed` (or `php artisan db:seed --class=RoleSeeder`) to create/update these accounts. All use password `password` and are email-verified for immediate login testing.

| Profile | Name | Email | Password | Role |
|---|---|---|---|---|
| Super User | Super User | `admin@example.com` | `password` | `super-admin` |
| Requester | Requester User | `user@example.com` | `password` | `requester` |
| PMO | PMO Lead | `pmo@example.com` | `password` | `pmo` |
| Approver | Approver User | `approver@example.com` | `password` | `approver` |

> These credentials are for local/testing only. Do not use them in production.
