# WorkBridge — Self Employment & Job Recruitment Platform

A production-ready Laravel 12 + MySQL application uniting **Job Recruitment** and an **On-Demand Skilled Worker & Service Marketplace** under a unified RBAC system, REST API (`/api/v1`), and Hostinger deployment setup.

## Core Modules
- **5-Role RBAC (`roles`, `permissions`):** `super_admin`, `job_seeker`, `employer`, `worker`, `customer`
- **Job Recruitment System:** Vacancy publishing, multi-filter search, PDF CV uploads in private storage, duplicate application prevention, shortlisting, interviews, and employment offers.
- **Worker & Service Marketplace:** Dynamic service categories, worker skills/availability/service-area management, half-day & full-day slot bookings, transactional double-booking guard (`BookingAllocationService` + `active_slot_lock` DB unique index), worker accept/reject/reassignment, progress tracking, earnings, and reviews.
- **Super Admin Portal:** Real DB analytics, user moderation, employer/worker verification, category & pricing settings, manual worker allocation, payment verification & refunds, receipts, contact inquiries, and audit logs.
- **REST API v1:** Sanctum-authenticated endpoints documented in [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

## Documentation
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) — ER diagram & relational table design
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) — REST API v1 endpoints, validation, and responses
- [DEPLOYMENT_HOSTINGER.md](DEPLOYMENT_HOSTINGER.md) — Hostinger Apache, MySQL, SSL, Cron, and Queue setup
- [TEST_REPORT.md](TEST_REPORT.md) — Automated verification and security check results
- [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md) — Phased implementation log

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan workbridge:create-admin
php artisan storage:link
npm install && npm run build
php artisan serve
```

## Running Automated Tests

```bash
php artisan test
```
