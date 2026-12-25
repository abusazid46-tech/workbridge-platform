# REST API v1 Documentation — WorkBridge Platform

**Base URL:** `https://your-domain.com/api/v1`  
**Authentication:** Laravel Sanctum (`Authorization: Bearer <token>`)  
**Content-Type:** `application/json` (use `multipart/form-data` for CV uploads)  
**Rate Limiting:** `60 requests/min` general API (`throttle:api`), `10 requests/min` auth (`throttle:login`).

---

## Standard JSON Response Envelope

### Success Response (`200` / `201`)
```json
{
  "success": true,
  "message": "Success",
  "data": {}
}
```

### Paginated Response (`200`)
```json
{
  "success": true,
  "message": "Jobs retrieved.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 42
  }
}
```

### Error Response (`400` / `401` / `403` / `404` / `422`)
```json
{
  "success": false,
  "message": "Invalid credentials.",
  "errors": {}
}
```

---

## 1. Authentication (`/api/v1/auth`)

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/auth/register` | Public | Register as `job_seeker`, `employer`, `worker`, or `customer` |
| `POST` | `/auth/login` | Public | Exchange email & password for Sanctum Bearer token |
| `GET` | `/auth/me` | Bearer | Get authenticated user profile & role |
| `POST` | `/auth/logout` | Bearer | Revoke current access token |

### `POST /auth/register` Validation Rules
- `name`: required, string, max 120
- `email`: required, unique email
- `phone`: required, string, max 25
- `role`: required, one of `job_seeker`, `employer`, `worker`, `customer`
- `password`: required, confirmed, min 8 chars (letters + numbers)
- `company_name`: required if `role=employer`
- `service_category_id`: required if `role=worker`

---

## 2. Jobs (`/api/v1/jobs`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/jobs` | Public | Search open jobs (`q`, `location`, `work_mode`, `employment_type`, `per_page`) |
| `GET` | `/jobs/{id}` | Public | Get job vacancy details |
| `POST` | `/jobs` | Bearer (`employer`, `super_admin`) | Publish a new job vacancy |
| `PATCH` | `/jobs/{id}` | Bearer (Owner `employer` or `super_admin`) | Update job vacancy status/fields |

---

## 3. Job Applications (`/api/v1/applications` & `/api/v1/jobs/{id}/apply`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/applications` | Bearer (`job_seeker`, `employer`, `super_admin`) | List scoped applications |
| `POST` | `/jobs/{id}/apply` | Bearer (`job_seeker`) | Apply with optional `cover_letter` and PDF `cv` (max 5MB) |
| `PATCH` | `/applications/{id}/status` | Bearer (Job owner `employer` or `super_admin`) | Update recruitment status |

---

## 4. Employers (`/api/v1/employers`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/employers` | Public | List verified employers |
| `GET` | `/employers/{id}` | Public | View employer details |
| `GET` | `/employers/me/profile` | Bearer (`employer`) | Get authenticated employer profile & documents |

---

## 5. Workers & Services (`/api/v1/workers` & `/api/v1/services`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/services/categories` | Public | List active service categories with pricing & worker counts |
| `GET` | `/services/categories/{id}` | Public | Get single service category |
| `GET` | `/workers` | Public | Search verified workers (`service_category_id`, `city`, `available_only`) |
| `GET` | `/workers/{id}` | Public | Get worker profile & ratings |
| `PATCH` | `/workers/me/availability` | Bearer (`worker`) | Update availability flag & weekly weekday slots |

---

## 6. Service Bookings (`/api/v1/bookings`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/bookings` | Bearer (`customer`, `worker`, `super_admin`) | List scoped bookings |
| `POST` | `/bookings` | Bearer (`customer`) | Create half-day (`half_day_morning`, `half_day_afternoon`) or `full_day` booking |
| `GET` | `/bookings/{id}` | Bearer (Participant or `super_admin`) | Get booking details |
| `POST` | `/bookings/{id}/assign` | Bearer (`super_admin`) | Assign worker with double-booking lock check |
| `POST` | `/bookings/{id}/respond` | Bearer (Assigned `worker`) | Accept (`decision=accept`) or reject (`decision=reject`, `rejection_reason`) |
| `PATCH` | `/bookings/{id}/status` | Bearer (Assigned `worker` or `super_admin`) | Update progress (`In Progress`, `Completed`, etc.) |

---

## 7. Customers (`/api/v1/customers`)

| Method | Endpoint | Auth / Role | Description |
|---|---|---|---|
| `GET` | `/customers/me/profile` | Bearer (`customer`) | Get customer profile |
| `GET` | `/customers/me/bookings` | Bearer (`customer`) | List customer's bookings |

---

## 8. Notifications (`/api/v1/notifications`)

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `GET` | `/notifications` | Bearer | List paginated user notifications |
| `POST` | `/notifications/{id}/read` | Bearer | Mark single notification as read |
| `POST` | `/notifications/read-all` | Bearer | Mark all unread notifications as read |

---

## 9. Payments (`/api/v1/payments`)

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `GET` | `/payments` | Bearer (`customer`, `super_admin`) | List payment records |
| `GET` | `/payments/{id}` | Bearer (Owner or `super_admin`) | Payment & receipt details |
| `POST` | `/payments/{id}/verify-razorpay` | Bearer (Owner or `super_admin`) | Server-side HMAC-SHA256 verification of Razorpay signature |
| `POST` | `/payments/webhooks/razorpay` | Signed Webhook | Verifies `X-Razorpay-Signature` header via `RAZORPAY_WEBHOOK_SECRET` |
