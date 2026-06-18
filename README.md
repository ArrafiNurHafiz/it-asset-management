# IT Asset Management System

Web application for managing IT asset lifecycle — tracking, assignment, maintenance, licensing, and reporting. Built with Laravel 11.

## Features

- **Asset Management** — CRUD with QR code generation, photo upload, search/filter
- **Assignment** — track asset check-in/check-out to employees with return dates
- **Software Licenses** — manage seat assignments and expiry
- **Maintenance** — schedule and log asset repairs
- **Asset Requests** — employees request assets, managers approve/reject
- **Role-based Access** — super-admin, admin, manager, employee
- **Dashboard** — real-time stats with Chart.js
- **Reports** — export to Excel and PDF
- **Notifications** — warranty/license expiry reminders via scheduled command
- **Activity Log** — audit trail for all changes

## Requirements

- PHP 8.2+
- MySQL
- Composer
- Node.js & NPM

## Installation

```bash
git clone <repo-url>
cd it-asset-management

cp .env.example .env
# edit .env with your database credentials

composer install
npm install && npm run build

php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

## Running

```bash
php artisan serve
npm run dev    # or npm run build for production
```

## Demo Accounts

| Role | Email | Password |
|------|-------|----------|
| Super Admin | superadmin@example.com | password |
| Admin | admin@example.com | password |
| Manager | manager@example.com | password |
| Employee | employee@example.com | password |

## Tech Stack

Laravel 11, Blade + Tailwind CSS + Alpine.js, MySQL, Spatie Laravel Permission, Spatie Activitylog, Chart.js, maatwebsite/excel, barryvdh/laravel-dompdf, simplesoftwareio/simple-qrcode.
# it-asset-management
