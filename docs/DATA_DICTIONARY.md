# EWU Smart Parking — Data Dictionary

Database: `ewu_parking_management`  
Engine: InnoDB · Charset: utf8mb4

---

## 1. `users`

System accounts for Admin, Student, Faculty, and Security roles.

| Column | Type | Notes |
|--------|------|--------|
| `user_id` | INT UNSIGNED PK AI | Primary key |
| `ewu_id` | VARCHAR(20) UNIQUE | University ID |
| `full_name` | VARCHAR(100) | Display name |
| `email` | VARCHAR(120) UNIQUE | Login email |
| `phone` | VARCHAR(20) NULL | Contact number |
| `password` | VARCHAR(255) | bcrypt hash |
| `role` | ENUM | `Admin`, `Student`, `Faculty`, `Security` |
| `status` | ENUM | `Active`, `Inactive` |
| `remember_token` | VARCHAR(64) NULL | Remember-me cookie token |
| `last_login` | DATETIME NULL | Last successful login |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

## 2. `vehicle_categories`

Lookup for vehicle types (Car, Motorcycle, Bicycle, SUV, etc.).

| Column | Type | Notes |
|--------|------|--------|
| `category_id` | INT UNSIGNED PK AI | Primary key |
| `category_name` | VARCHAR(50) UNIQUE | Category label |
| `description` | VARCHAR(255) NULL | Optional description |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |

---

## 3. `parking_floors`

Physical floors / levels of the parking facility.

| Column | Type | Notes |
|--------|------|--------|
| `floor_id` | INT UNSIGNED PK AI | Primary key |
| `floor_name` | VARCHAR(50) UNIQUE | e.g. Basement B1 |
| `floor_level` | INT | Sort order (negative for basement) |
| `total_slots` | INT UNSIGNED | Cached slot count |
| `description` | VARCHAR(255) NULL | Notes |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |

---

## 4. `parking_slots`

Individual parking spaces on a floor.

| Column | Type | Notes |
|--------|------|--------|
| `slot_id` | INT UNSIGNED PK AI | Primary key |
| `floor_id` | INT UNSIGNED FK → `parking_floors` | Parent floor |
| `slot_number` | VARCHAR(20) | Unique per floor (e.g. B1-01) |
| `slot_type` | ENUM | `Car`, `Motorcycle`, `Bicycle`, `Reserved`, `VIP` |
| `status` | ENUM | `Available`, `Occupied`, `Reserved`, `Maintenance` |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

Unique: (`floor_id`, `slot_number`)

---

## 5. `vehicles`

Registered vehicles owned by users.

| Column | Type | Notes |
|--------|------|--------|
| `vehicle_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK → `users` | Owner |
| `category_id` | INT UNSIGNED FK → `vehicle_categories` | Category |
| `registration_number` | VARCHAR(30) UNIQUE | Plate / registration |
| `brand` | VARCHAR(50) NULL | Manufacturer |
| `model` | VARCHAR(50) NULL | Model name |
| `colour` | VARCHAR(30) NULL | Colour |
| `registration_date` | DATE NULL | Registration date |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

## 6. `bookings`

Slot reservations for a date/time window.

| Column | Type | Notes |
|--------|------|--------|
| `booking_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK → `users` | Booker |
| `vehicle_id` | INT UNSIGNED FK → `vehicles` | Vehicle |
| `slot_id` | INT UNSIGNED FK → `parking_slots` | Assigned slot |
| `booking_date` | DATE | Parking date |
| `start_time` | TIME | Window start |
| `end_time` | TIME | Window end (`> start_time`) |
| `booking_status` | ENUM | `Pending`, `Approved`, `Checked In`, `Completed`, `Cancelled` |
| `notes` | TEXT NULL | User/admin notes |
| `approved_by` | INT UNSIGNED FK → `users` NULL | Approving admin |
| `approved_at` | DATETIME NULL | Approval timestamp |
| `cancelled_at` | DATETIME NULL | Cancellation timestamp |
| `cancel_reason` | VARCHAR(255) NULL | Reason |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

**Lifecycle:** Pending → Approved → Checked In → Completed (or Cancelled from Pending/Approved).

---

## 7. `entry_exit_logs`

Gate entry/exit records tied to bookings (Security module).

| Column | Type | Notes |
|--------|------|--------|
| `log_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK → `bookings` | Related booking |
| `checked_by` | INT UNSIGNED FK → `users` | Security officer |
| `entry_time` | DATETIME NULL | Campus entry |
| `exit_time` | DATETIME NULL | Campus exit |
| `remarks` | VARCHAR(255) NULL | Gate remarks |
| `created_at` | TIMESTAMP | Row created |

On entry: create log, set booking `Checked In`, slot `Occupied`.  
On exit: set `exit_time`, booking `Completed`, slot `Available`.

---

## 8. `parking_history`

Audit trail of booking lifecycle actions.

| Column | Type | Notes |
|--------|------|--------|
| `history_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK → `bookings` | Related booking |
| `user_id` | INT UNSIGNED FK → `users` | Booking owner |
| `vehicle_id` | INT UNSIGNED FK → `vehicles` | Vehicle |
| `slot_id` | INT UNSIGNED FK → `parking_slots` | Slot |
| `action` | ENUM | `Booked`, `Approved`, `Cancelled`, `Entered`, `Exited`, `Completed` |
| `action_by` | INT UNSIGNED FK → `users` NULL | Actor |
| `action_time` | DATETIME | When action occurred |
| `details` | VARCHAR(255) NULL | Free-text detail |

---

## Entity relationships (summary)

```
users ──< vehicles >── vehicle_categories
  │           │
  └─────< bookings >── parking_slots >── parking_floors
              │
              ├──< entry_exit_logs
              └──< parking_history
```
