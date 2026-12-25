# Database Schema & Architecture — WorkBridge Platform

> **Target RDBMS:** MySQL 8.0+ / MariaDB 10.6+ (Hostinger Production)  
> **Local Verification RDBMS:** SQLite 3 (migrations written using cross-compatible Laravel Schema Builder with explicit indexes, foreign keys, and transaction-safe locking)

---

## 1. Entity Relationship Overview

```mermaid
erDiagram
    users ||--o{ role_user : has
    roles ||--o{ role_user : assigned_to
    roles ||--o{ permission_role : grants
    permissions ||--o{ permission_role : granted_by

    users ||--o| user_profiles : has
    users ||--o| job_seekers : profile
    users ||--o| employers : profile
    users ||--o| workers : profile
    users ||--o| customers : profile
    users ||--o{ notifications : receives
    users ||--o{ audit_logs : performs

    job_seekers ||--o{ job_seeker_educations : has
    job_seekers ||--o{ job_seeker_experiences : has
    job_seekers }o--o{ skills : possesses
    job_seekers ||--o{ job_applications : submits

    employers ||--o{ employer_documents : uploads
    employers ||--o{ jobs : posts

    jobs }o--o{ skills : requires
    jobs ||--o{ job_applications : receives

    job_applications ||--o{ interviews : schedules
    job_applications ||--o| employment_offers : generates

    service_categories ||--o{ workers : categorizes
    service_categories ||--o{ service_bookings : requested_for

    workers ||--o{ worker_documents : uploads
    workers }o--o{ skills : possesses
    workers ||--o{ worker_availability : defines
    workers ||--o{ worker_service_areas : covers
    workers ||--o{ booking_assignments : assigned
    workers ||--o{ worker_earnings : earns

    customers ||--o{ service_bookings : creates
    service_bookings ||--o{ booking_assignments : allocates
    service_bookings ||--o{ booking_status_history : tracks
    service_bookings ||--o{ payments : billed_via
    service_bookings ||--o| reviews : reviewed_by

    payments ||--o{ payment_transactions : records
    payments ||--o| receipts : issues
```

---

## 2. Core Tables & Design Decisions

### Queue Table Collision Prevention
Because the domain model requires a `jobs` table for job vacancies, Laravel's internal queue table is explicitly named `queue_jobs` (and `queue_job_batches`) in `config/queue.php` and migrations.

### RBAC & User Accounts
- **`users`**: `id`, `name`, `email` (unique), `phone` (nullable, indexed), `password`, `status` (`active`, `pending`, `suspended`, `deactivated`), `approval_status` (`approved`, `pending`, `rejected`), `email_verified_at`, `last_login_at`, `remember_token`, `timestamps`, `softDeletes`.
- **`roles`**: `id`, `name` (unique: `super_admin`, `job_seeker`, `employer`, `worker`, `customer`), `display_name`, `description`, `timestamps`.
- **`permissions`**: `id`, `name` (unique), `module`, `display_name`, `timestamps`.
- **`role_user`**: `id`, `role_id` (FK -> `roles.id`), `user_id` (FK -> `users.id`), unique `(role_id, user_id)`.
- **`permission_role`**: `id`, `permission_id` (FK -> `permissions.id`), `role_id` (FK -> `roles.id`), unique `(permission_id, role_id)`.
- **`user_profiles`**: `id`, `user_id` (unique FK -> `users.id`), `avatar_path`, `gender`, `date_of_birth`, `address_line`, `city`, `state`, `postal_code`, `country`, `bio`, `timestamps`.

### Job Recruitment Module
- **`job_seekers`**: `id`, `user_id` (unique FK), `headline`, `summary`, `total_experience_years`, `highest_qualification`, `current_location`, `preferred_locations`, `expected_salary_min`, `expected_salary_max`, `cv_path` (private storage), `cv_original_name`, `certifications_json`, `is_available_for_hire`, `timestamps`, `softDeletes`.
- **`job_seeker_educations`**: `id`, `job_seeker_id` (FK), `institution`, `degree`, `field_of_study`, `start_year`, `end_year`, `grade`, `timestamps`.
- **`job_seeker_experiences`**: `id`, `job_seeker_id` (FK), `company_name`, `job_title`, `start_date`, `end_date`, `is_current`, `description`, `timestamps`.
- **`job_seeker_skills`**: `id`, `job_seeker_id` (FK), `skill_id` (FK), `proficiency`, unique `(job_seeker_id, skill_id)`.
- **`employers`**: `id`, `user_id` (unique FK), `company_name`, `slug` (unique), `industry`, `company_size`, `website`, `registration_number`, `tax_id`, `contact_person`, `contact_email`, `contact_phone`, `address`, `city`, `state`, `country`, `description`, `logo_path`, `verification_status` (`pending`, `verified`, `rejected`), `verification_notes`, `verified_at`, `verified_by` (FK -> `users.id`), `timestamps`, `softDeletes`.
- **`employer_documents`**: `id`, `employer_id` (FK), `document_type`, `file_path` (private storage), `original_name`, `mime_type`, `file_size`, `verification_status`, `reviewed_by`, `reviewed_at`, `timestamps`.
- **`skills`**: `id`, `name` (unique), `slug` (unique), `category_type` (`job`, `service`, `both`), `is_active`, `timestamps`.
- **`jobs`**: `id`, `employer_id` (FK), `service_category_id` (nullable FK -> `service_categories.id`), `title`, `slug` (unique), `company_name_snapshot`, `category_name`, `description`, `required_qualifications`, `experience_min_years`, `experience_max_years`, `salary_min`, `salary_max`, `salary_currency`, `salary_period` (`monthly`, `yearly`, `hourly`), `employment_type` (`full_time`, `part_time`, `contract`, `internship`, `temporary`), `vacancies_count`, `location_city`, `location_state`, `location_country`, `work_mode` (`onsite`, `remote`, `hybrid`), `application_deadline`, `status` (`draft`, `active`, `paused`, `closed`), `is_featured`, `published_at`, `timestamps`, `softDeletes`. Indexes on `(status, work_mode, employment_type)`, `location_city`, `application_deadline`.
- **`job_skills`**: `id`, `job_id` (FK), `skill_id` (FK), unique `(job_id, skill_id)`.
- **`job_applications`**: `id`, `job_id` (FK), `job_seeker_id` (FK), `cv_path` (private storage), `cover_letter`, `status` (`Applied`, `Under Review`, `Shortlisted`, `Interview Scheduled`, `Selected`, `Rejected`, `Withdrawn`), `employer_notes`, `reviewed_at`, `applied_at`, `timestamps`, `softDeletes`. **Unique constraint** on `(job_id, job_seeker_id)` to prevent duplicate applications at the database level.
- **`interviews`**: `id`, `job_application_id` (FK), `scheduled_by` (FK -> `users.id`), `scheduled_at`, `mode` (`in_person`, `video`, `phone`), `location_or_link`, `notes`, `status` (`scheduled`, `completed`, `cancelled`, `rescheduled`), `timestamps`.
- **`employment_offers`**: `id`, `job_application_id` (unique FK), `offered_salary`, `salary_currency`, `joining_date`, `offer_details`, `status` (`pending`, `accepted`, `declined`, `withdrawn`), `responded_at`, `timestamps`.

### Worker & Service Marketplace Module
- **`service_categories`**: `id`, `name`, `slug` (unique), `icon`, `description`, `base_half_day_rate`, `base_full_day_rate`, `service_charge_percent`, `booking_fee_amount`, `is_active`, `sort_order`, `timestamps`, `softDeletes`.
- **`workers`**: `id`, `user_id` (unique FK), `service_category_id` (FK), `full_name`, `phone`, `profile_photo_path`, `experience_years`, `half_day_rate`, `full_day_rate`, `hourly_rate`, `primary_city`, `primary_state`, `bio`, `verification_status` (`pending`, `verified`, `rejected`), `verified_at`, `verified_by`, `is_available`, `average_rating`, `total_reviews`, `completed_bookings_count`, `is_featured`, `timestamps`, `softDeletes`.
- **`worker_documents`**: `id`, `worker_id` (FK), `document_type` (`identity`, `qualification`, `certificate`), `file_path` (private storage), `original_name`, `mime_type`, `file_size`, `verification_status`, `reviewed_by`, `reviewed_at`, `timestamps`.
- **`worker_skills`**: `id`, `worker_id` (FK), `skill_id` (FK), unique `(worker_id, skill_id)`.
- **`worker_availability`**: `id`, `worker_id` (FK), `day_of_week` (0-6), `start_time`, `end_time`, `supports_half_day`, `supports_full_day`, `is_active`, unique `(worker_id, day_of_week)`.
- **`worker_service_areas`**: `id`, `worker_id` (FK), `city`, `area_name`, `postal_code`, `radius_km`, `timestamps`.
- **`customers`**: `id`, `user_id` (unique FK), `default_address`, `city`, `state`, `postal_code`, `timestamps`, `softDeletes`.
- **`service_bookings`**: `id`, `booking_code` (unique, e.g. `BK-20261216-0001`), `customer_id` (FK), `service_category_id` (FK), `assigned_worker_id` (nullable FK -> `workers.id`), `booking_date` (date, indexed), `slot_type` (`half_day_morning`, `half_day_afternoon`, `full_day`), `duration_type` (`half_day`, `full_day`), `preferred_start_time`, `service_address`, `city`, `postal_code`, `work_description`, `status` (`Requested`, `Assigned`, `Accepted`, `Rejected`, `Confirmed`, `In Progress`, `Completed`, `Cancelled`), `base_amount`, `service_charge_amount`, `booking_fee_amount`, `total_amount`, `cancellation_reason`, `cancelled_by` (nullable FK), `cancelled_at`, `completed_at`, `timestamps`, `softDeletes`.
- **`booking_assignments`**: `id`, `service_booking_id` (FK), `worker_id` (FK), `assigned_by` (nullable FK -> `users.id`), `booking_date` (date), `slot_key` (`half_day_morning`, `half_day_afternoon`, `full_day`), `active_lock_token` (nullable string, used for unique constraint when active!), `status` (`pending`, `accepted`, `rejected`, `reassigned`, `completed`, `cancelled`), `rejection_reason`, `responded_at`, `timestamps`.
  - **Double-Booking DB Guard:** We add a nullable `active_slot_lock` string column (`{worker_id}:{booking_date}:{slot_key}` or for `full_day` check plus row-level `lockForUpdate()` inside `DB::transaction()`) with a `UNIQUE` index on `active_slot_lock` so two concurrent transactions cannot both hold active assignments for the same worker/date/slot, while `rejected`/`cancelled`/`reassigned` assignments clear `active_slot_lock = null`! Furthermore, `BookingAllocationService` locks the worker record (`SELECT ... FOR UPDATE`) inside `DB::transaction()` and blocks `full_day` vs `half_day_*` overlaps cleanly.
- **`booking_status_history`**: `id`, `service_booking_id` (FK), `from_status`, `to_status`, `changed_by` (nullable FK -> `users.id`), `notes`, `created_at`.
- **`reviews`**: `id`, `service_booking_id` (unique FK), `customer_id` (FK), `worker_id` (FK), `rating` (1..5), `comment`, `is_approved`, `moderated_by`, `timestamps`.

### Financial, Notification & System Modules
- **`payments`**: `id`, `payment_reference` (unique), `service_booking_id` (FK), `customer_id` (FK), `amount`, `service_charge`, `booking_fee`, `currency`, `payment_mode` (`manual_offline`, `razorpay`), `status` (`pending`, `paid`, `failed`, `refunded`, `partially_refunded`), `paid_at`, `refunded_at`, `refund_reason`, `notes`, `timestamps`.
- **`payment_transactions`**: `id`, `payment_id` (FK), `gateway`, `gateway_order_id`, `gateway_payment_id`, `gateway_signature`, `amount`, `currency`, `status`, `payload_json`, `verified_server_side`, `timestamps`.
- **`receipts`**: `id`, `receipt_number` (unique), `payment_id` (unique FK), `issued_to_user_id` (FK), `amount`, `currency`, `issued_at`, `meta_json`, `timestamps`.
- **`worker_earnings`**: `id`, `worker_id` (FK), `service_booking_id` (unique FK), `payment_id` (nullable FK), `gross_amount`, `platform_commission`, `net_amount`, `payout_status` (`pending`, `processed`, `held`), `settled_at`, `timestamps`.
- **`notifications`**: `id` (UUID primary key, Laravel standard database notifications or custom rich schema with `user_id`, `type`, `title`, `message`, `action_url`, `data_json`, `read_at`, `timestamps` — let's support both Laravel `DatabaseNotification` / custom `AppNotification` cleanly via standard `notifications` table: `id` (uuid), `type`, `notifiable_type`, `notifiable_id`, `data` (text/json), `read_at`, `timestamps` so Laravel's built-in `Notification` facade + email + database channels work natively!).
- **`system_settings`**: `id`, `key` (unique), `value`, `group` (`general`, `booking`, `payment`, `smtp`, `security`), `type` (`string`, `number`, `boolean`, `json`), `description`, `timestamps`.
- **`audit_logs`**: `id`, `user_id` (nullable FK), `action`, `auditable_type`, `auditable_id`, `old_values_json`, `new_values_json`, `ip_address`, `user_agent`, `created_at`.
- **`contact_messages`**: `id`, `name`, `email`, `phone`, `subject`, `message`, `status` (`new`, `read`, `replied`), `timestamps`.
