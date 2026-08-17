# CSE302: Database Systems

## Project Report

### EWU Smart Parking Management System

**Project URL/Link:**
https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System

### Submitted by

| Student ID   | Student Name   | Contribution Percentage |
| ------------ | -------------- | ----------------------: |
| [Student ID] | [Student Name] |                   [XX%] |
| [Student ID] | [Student Name] |                   [XX%] |
| [Student ID] | [Student Name] |                   [XX%] |

---

# 1. Project Description

The **EWU Smart Parking Management System** is a web-based parking management platform designed to automate and streamline parking operations at East West University. The system simulates a real-world university parking environment where students, faculty members, administrators, and security personnel interact with a centralized database.

The main purpose of the system is to improve parking-space utilization, reduce manual record keeping, manage vehicle registrations, control parking-slot reservations, and maintain accurate records of vehicle entry and exit.

The system maintains information about users, registered vehicles, vehicle categories, parking floors, parking slots, bookings, entry and exit activities, and parking history.

The system follows the complete parking workflow:

**Vehicle Registration → Admin Approval → Slot Availability Check → Parking Booking → Vehicle Entry → Vehicle Exit → Booking Completion → Parking History**

The database, named **`ewu_parking_management`**, acts as the central component of the application and maintains the data required for all major parking operations.

---

# 2. Key Features

The major features of the EWU Smart Parking Management System are:

### Admin Features

* Manage all registered users.
* Manage student, faculty, and security accounts.
* Review registered vehicles.
* Approve or reject vehicle registrations.
* Define and manage parking floors.
* Create and manage individual parking slots.
* Monitor active and ongoing bookings.
* View parking usage information.
* Monitor parking-related activities and history.
* View system-level parking and revenue information.

### Student and Faculty Features

* Register vehicles with the system.
* Submit vehicle information for administrator approval.
* View the approval status of registered vehicles.
* Check available parking slots.
* View available slots according to vehicle category.
* Book an available parking slot for a specific date and time.
* View active bookings.
* View previous parking activities and history.

### Security Features

* Verify vehicle reservations at the parking gate.
* Record vehicle entry.
* Record vehicle exit.
* Verify active bookings.
* Monitor the physical status of parking slots.
* Record remarks related to entry and exit.
* Support automated late-exit fine processing.

### Parking Management Features

* Maintain multiple parking floors.
* Maintain individual parking slots.
* Track slot status such as Available, Reserved, and Occupied.
* Prevent double booking through database updates.
* Maintain complete booking history.
* Maintain entry and exit logs.
* Automatically release slots after vehicle exit.

---

# 3. Database Design

The database is designed to represent the major entities and relationships involved in university parking management.

The database contains eight primary tables:

1. `users`
2. `vehicle_categories`
3. `vehicles`
4. `parking_floors`
5. `parking_slots`
6. `bookings`
7. `entry_exit_logs`
8. `parking_history`

The database follows a relational design where primary keys uniquely identify records and foreign keys establish relationships between related entities.

---

## 3.1 E-R Model

The Entity-Relationship model represents the structure of the **EWU Smart Parking Management System**.

The main entities are:

* **Users**
* **Vehicle Categories**
* **Vehicles**
* **Parking Floors**
* **Parking Slots**
* **Bookings**
* **Entry/Exit Logs**
* **Parking History**

The relationships between these entities represent the real-world parking workflow.

### Main Relationships

**Users → Vehicles**

A user can register one or more vehicles, while each vehicle belongs to a particular user.

**Vehicle Categories → Vehicles**

Each vehicle belongs to a vehicle category such as Car, Motorcycle, or Bicycle.

**Parking Floors → Parking Slots**

A parking floor contains multiple individual parking slots. Each parking slot belongs to a specific floor.

**Users → Bookings**

A user can create multiple parking bookings.

**Vehicles → Bookings**

A registered vehicle can be associated with parking bookings.

**Parking Slots → Bookings**

A parking slot can be reserved through a booking.

**Bookings → Entry/Exit Logs**

A booking can have corresponding physical entry and exit information recorded by security personnel.

**Bookings → Parking History**

Booking-related activities are stored in the parking history table for auditing and tracking purposes.

### ER Diagram

![ER Diagram — EWU Smart Parking Management System](er_diagram.png)

*Figure 1: Entity-Relationship Diagram of the EWU Smart Parking Management System*

---

## 3.2 Relational Data Model

The ER model is converted into relational tables as follows.

### 3.2.1 Users

**Table Name:** `users`

This table stores information about system users, including administrators, students, faculty members, and security personnel.

**Primary Key:** `user_id`

| Column | Type | Notes |
|---|---|---|
| `user_id` | INT UNSIGNED PK AI | Primary key |
| `ewu_id` | VARCHAR(20) UNIQUE | University ID |
| `full_name` | VARCHAR(100) | Display name |
| `email` | VARCHAR(120) UNIQUE | Login email |
| `phone` | VARCHAR(20) NULL | Contact number |
| `password` | VARCHAR(255) | bcrypt hash |
| `role` | ENUM | `Admin`, `Student`, `Faculty`, `Security` |
| `status` | ENUM | `Active`, `Inactive` |
| `remember_token` | VARCHAR(64) NULL | Remember-me token |
| `last_login` | DATETIME NULL | Last successful login |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.2 Vehicle Categories

**Table Name:** `vehicle_categories`

This table defines the different categories of vehicles supported by the parking system. Examples include Car, Motorcycle, and Bicycle.

**Primary Key:** `category_id`

| Column | Type | Notes |
|---|---|---|
| `category_id` | INT UNSIGNED PK AI | Primary key |
| `category_name` | VARCHAR(50) UNIQUE | Category label |
| `description` | VARCHAR(255) NULL | Optional description |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.3 Vehicles

**Table Name:** `vehicles`

This table stores vehicles registered by students and faculty members. A newly registered vehicle is initially assigned the **Inactive** status until it is approved by an administrator.

**Primary Key:** `vehicle_id`

| Column | Type | Notes |
|---|---|---|
| `vehicle_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK | Owner (→ `users`) |
| `category_id` | INT UNSIGNED FK | Category (→ `vehicle_categories`) |
| `registration_number` | VARCHAR(30) UNIQUE | Plate / registration |
| `brand` | VARCHAR(50) NULL | Manufacturer |
| `model` | VARCHAR(50) NULL | Model name |
| `colour` | VARCHAR(30) NULL | Colour |
| `registration_date` | DATE NULL | Registration date |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.4 Parking Floors

**Table Name:** `parking_floors`

This table represents the different floors or levels of the university parking facility. Only active parking floors are available for normal parking operations.

**Primary Key:** `floor_id`

| Column | Type | Notes |
|---|---|---|
| `floor_id` | INT UNSIGNED PK AI | Primary key |
| `floor_name` | VARCHAR(50) UNIQUE | e.g. Basement B1 |
| `floor_level` | INT | Sort order |
| `total_slots` | INT UNSIGNED | Cached slot count |
| `description` | VARCHAR(255) NULL | Notes |
| `status` | ENUM | `Active`, `Inactive` |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.5 Parking Slots

**Table Name:** `parking_slots`

This table stores individual parking spaces located on different floors. The slot status reflects whether a space is currently available for booking.

**Primary Key:** `slot_id`

| Column | Type | Notes |
|---|---|---|
| `slot_id` | INT UNSIGNED PK AI | Primary key |
| `floor_id` | INT UNSIGNED FK | Parent floor (→ `parking_floors`) |
| `slot_number` | VARCHAR(20) | Unique per floor |
| `slot_type` | ENUM | `Car`, `Motorcycle`, `Bicycle`, `Reserved`, `VIP` |
| `status` | ENUM | `Available`, `Occupied`, `Reserved`, `Maintenance` |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.6 Bookings

**Table Name:** `bookings`

The `bookings` table is the central transaction table of the system. It connects a user, vehicle, and parking slot with a particular date and time range.

**Booking Lifecycle:** Pending → Approved → Checked In → Completed (or Cancelled)

**Primary Key:** `booking_id`

| Column | Type | Notes |
|---|---|---|
| `booking_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK | Booker (→ `users`) |
| `vehicle_id` | INT UNSIGNED FK | Vehicle (→ `vehicles`) |
| `slot_id` | INT UNSIGNED FK | Assigned slot (→ `parking_slots`) |
| `booking_date` | DATE | Parking date |
| `start_time` | TIME | Window start |
| `end_time` | TIME | Window end |
| `booking_status` | ENUM | `Pending`, `Approved`, `Checked In`, `Completed`, `Cancelled` |
| `notes` | TEXT NULL | User/admin notes |
| `approved_by` | INT UNSIGNED FK NULL | Approving admin (→ `users`) |
| `approved_at` | DATETIME NULL | Approval timestamp |
| `cancelled_at` | DATETIME NULL | Cancellation timestamp |
| `cancel_reason` | VARCHAR(255) NULL | Reason |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.7 Entry Exit Logs

**Table Name:** `entry_exit_logs`

This table records physical vehicle entry and exit activities at the parking gate. It provides an operational record of when a vehicle actually entered and exited the parking facility.

**Primary Key:** `log_id`

| Column | Type | Notes |
|---|---|---|
| `log_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK | Related booking (→ `bookings`) |
| `checked_by` | INT UNSIGNED FK | Security officer (→ `users`) |
| `entry_time` | DATETIME NULL | Campus entry |
| `exit_time` | DATETIME NULL | Campus exit |
| `remarks` | VARCHAR(255) NULL | Gate remarks |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.8 Parking History

**Table Name:** `parking_history`

This table maintains an audit trail of important parking-related activities such as Booked, Cancelled, Entry, and Exit. It allows administrators to track all activities associated with parking bookings.

**Primary Key:** `history_id`

| Column | Type | Notes |
|---|---|---|
| `history_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK | Related booking (→ `bookings`) |
| `user_id` | INT UNSIGNED FK | Booking owner (→ `users`) |
| `vehicle_id` | INT UNSIGNED FK | Vehicle (→ `vehicles`) |
| `slot_id` | INT UNSIGNED FK | Slot (→ `parking_slots`) |
| `action` | ENUM | `Booked`, `Approved`, `Cancelled`, `Entered`, `Exited`, `Completed` |
| `action_by` | INT UNSIGNED FK NULL | Actor (→ `users`) |
| `action_time` | DATETIME | When action occurred |
| `details` | VARCHAR(255) NULL | Free-text detail |

---

# 3.3 Core SQL Query Operations

The system uses SQL operations to implement its major features.

## 3.3.1 Vehicle Registration

When a student or faculty member registers a vehicle, the system inserts a new record into the `vehicles` table. The vehicle initially receives the **Inactive** status and remains pending until an administrator reviews it.

```sql
INSERT INTO vehicles
(user_id, category_id, registration_number, brand, model,
 colour, registration_date, status, created_at, updated_at)
VALUES
(?, ?, ?, ?, ?, ?, ?, 'Inactive', NOW(), NOW());
```

---

## 3.3.2 Admin Vehicle Approval

When the administrator approves a registered vehicle, the system changes its status to **Active**, allowing the vehicle to participate in parking operations.

```sql
UPDATE vehicles
SET status = 'Active',
    updated_at = NOW()
WHERE vehicle_id = ?;
```

---

## 3.3.3 Checking Parking Slot Availability

Before making a booking, the system checks available parking slots for a specific vehicle category. This query ensures that users can only select available slots located on active parking floors.

```sql
SELECT s.slot_id,
       s.slot_number,
       f.floor_name
FROM parking_slots s
JOIN parking_floors f
ON s.floor_id = f.floor_id
WHERE s.status = 'Available'
AND s.slot_type = ?
AND f.status = 'Active';
```

---

## 3.3.4 Slot Booking Process

When a user creates a booking, the system performs multiple database operations to ensure that the selected slot is marked as reserved and the booking activity is recorded.

### Step 1: Create Booking

```sql
INSERT INTO bookings
(user_id, vehicle_id, slot_id, booking_date,
 start_time, end_time, booking_status, created_at)
VALUES
(?, ?, ?, ?, ?, ?, 'Pending', NOW());
```

### Step 2: Reserve the Parking Slot

```sql
UPDATE parking_slots
SET status = 'Reserved'
WHERE slot_id = ?;
```

### Step 3: Record the Booking History

```sql
INSERT INTO parking_history
(booking_id, user_id, vehicle_id, slot_id,
 action, action_time)
VALUES
(?, ?, ?, ?, 'Booked', NOW());
```

---

## 3.3.5 Vehicle Entry

When a reserved vehicle arrives at the parking gate, security personnel verify the booking and record the entry. The slot changes from **Reserved** to **Occupied** after the vehicle enters.

### Step 1: Create Entry Log

```sql
INSERT INTO entry_exit_logs
(booking_id, checked_by, entry_time, remarks, created_at)
VALUES
(?, ?, NOW(), ?, NOW());
```

### Step 2: Update Booking Status

```sql
UPDATE bookings
SET booking_status = 'Checked In',
    updated_at = NOW()
WHERE booking_id = ?;
```

### Step 3: Update Slot Status

```sql
UPDATE parking_slots
SET status = 'Occupied'
WHERE slot_id = ?;
```

---

## 3.3.6 Vehicle Exit and Fine Processing

When a vehicle leaves the parking facility, the exit time is recorded and the booking is completed. The system can compare the actual exit time with the booking's `end_time` to determine whether a late-exit fine should be applied.

### Step 1: Record Exit Time

```sql
UPDATE entry_exit_logs
SET exit_time = NOW()
WHERE booking_id = ?;
```

### Step 2: Complete the Booking

```sql
UPDATE bookings
SET booking_status = 'Completed',
    updated_at = NOW()
WHERE booking_id = ?;
```

### Step 3: Make the Parking Slot Available

```sql
UPDATE parking_slots
SET status = 'Available'
WHERE slot_id = ?;
```

---

# 4. Tools & Technologies Used

### Database

* MySQL — Relational Database Management System

### Query Language

* SQL (Structured Query Language)

### Backend

* PHP (Vanilla PHP with PDO for database interaction)

### Frontend

* HTML5, CSS3, JavaScript, Bootstrap 5, FontAwesome

### Development Environment

* XAMPP (Apache + MySQL)
* VS Code / Cursor

### Database Design

* Entity-Relationship (ER) Diagram — Chen's Notation
* Relational schema design

### Operating System

* MacOS / Windows

---

# 5. Role Assignment

The system provides different roles according to the responsibilities of each type of user.

## 5.1 Admin

The Admin has full access to the system.

Responsibilities include:

* Managing users
* Approving and rejecting vehicles
* Managing parking floors
* Managing parking slots
* Monitoring bookings
* Monitoring parking activities
* Viewing usage and revenue information

---

## 5.2 Student

Students can:

* Register vehicles
* View vehicle approval status
* Check parking-slot availability
* Book available parking slots
* View active bookings
* View personal parking history

---

## 5.3 Faculty

Faculty members have similar parking-management functionality to students. They can:

* Register vehicles
* Submit vehicles for approval
* Check available parking slots
* Make parking reservations
* View active bookings
* View parking history

---

## 5.4 Security

Security personnel are responsible for physical parking-gate operations. They can:

* Verify active reservations
* Record vehicle entry
* Record vehicle exit
* Update parking status
* Add remarks to entry/exit records

---

# 6. GUI Screenshot

The following screenshots demonstrate the graphical user interface of the system.

### Figure 2: Login Page

**[Insert Login Page Screenshot]**

The login interface allows authorized users to access the system according to their assigned roles.

---

### Figure 3: Admin Dashboard

**[Insert Admin Dashboard Screenshot]**

The Admin Dashboard provides an overview of users, vehicles, parking floors, slots, bookings, and other system activities.

---

### Figure 4: Vehicle Registration

**[Insert Vehicle Registration Screenshot]**

This interface allows students and faculty members to submit their vehicle information for approval.

---

### Figure 5: Parking Slot Availability

**[Insert Parking Availability Screenshot]**

This page displays available parking slots and allows users to select an appropriate slot according to vehicle type.

---

### Figure 6: Parking Booking

**[Insert Booking Screenshot]**

This interface allows users to select a parking slot and specify the desired booking date and time.

---

### Figure 7: Security Entry/Exit Interface

**[Insert Security Dashboard Screenshot]**

Security personnel use this interface to verify reservations and record vehicle entry and exit.

---

# 7. Conclusion

The **EWU Smart Parking Management System** provides a structured database-driven solution for managing parking facilities at East West University.

The project demonstrates how database systems can be used to model a real-world parking environment and manage the complete lifecycle of parking activities, starting from vehicle registration and administrator approval to parking reservation, vehicle entry, vehicle exit, and historical record keeping.

The relational database design helps maintain consistency between users, vehicles, parking slots, bookings, and entry/exit records. The system also reduces manual record keeping and provides a more organized method for monitoring parking resources.

One of the important challenges in designing the system is maintaining data consistency during booking and parking-status changes. For example, when a user books a slot, the system must ensure that the same slot is not simultaneously assigned to another user.

Future improvements may include:

* Real-time parking-slot monitoring
* QR-code-based vehicle verification
* Automatic license-plate recognition
* Online payment integration
* Mobile application support
* Advanced parking analytics
* Automated notification systems
* More detailed revenue and usage reports

Overall, the project demonstrates the practical application of database concepts such as entities, relationships, primary keys, foreign keys, relational schemas, SQL queries, transactions, and database-driven application workflows.

---

# 8. References

1. East West University — CSE302: Database Systems course materials.
2. MySQL Documentation — https://dev.mysql.com/doc/
3. PHP Documentation — https://www.php.net/docs.php
4. Bootstrap 5 Documentation — https://getbootstrap.com/docs/5.0/
5. Entity-Relationship modelling and relational database design materials.
6. Project source code — https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System
