# East West University
### CSE302: Database Systems
**Section:** 10  
**Semester:** 2026  

---

# Project Report
## EWU Smart Parking Management System

**Project link:** [https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System](https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System)

---

### Submitted To:
**Antu Chowdhury**  
Lecturer  
Department of CSE  
East West University  

---

### Submitted by:

| Student ID | Student Name | Contribution Percentage |
| :--- | :--- | :---: |
| **2022-2-60-077** | Kamran Hasan | 40% |
| **2024-3-60-107** | Zuairah mamun | 30% |
| **2024-3-60-161** | Awishi sinha | 30% |

---

<div style="page-break-after: always;"></div>

# 1. Project Description

The **EWU Smart Parking Management System** is a web-based parking management platform designed to automate and streamline parking operations at East West University. The system simulates a real-world university parking environment where students, faculty members, administrators, and security personnel interact with a centralized database.

The main purpose of the system is to improve parking-space utilization, reduce manual record keeping, manage vehicle registrations, control parking-slot reservations, and maintain accurate records of vehicle entry and exit.

The system maintains information about users, registered vehicles, vehicle categories, parking floors, parking slots, bookings, entry and exit activities, and parking history.

The system follows the complete parking workflow:

$$\text{Vehicle Registration} \longrightarrow \text{Admin Approval} \longrightarrow \text{Slot Availability Check} \longrightarrow \text{Parking Booking} \longrightarrow \text{Vehicle Entry} \longrightarrow \text{Vehicle Exit} \longrightarrow \text{Booking Completion} \longrightarrow \text{Parking History}$$

The database, named **`ewu_parking_management`**, acts as the central component of the application and maintains the data required for all major parking operations.

---

# 2. Key Features

### Admin Features
- Manage all registered users.
- Manage student, faculty, and security accounts.
- Review registered vehicles.
- Approve or reject vehicle registrations.
- Define and manage parking floors.
- Create and manage individual parking slots.
- Monitor active and ongoing bookings.
- View parking usage information.
- Monitor parking-related activities and history.
- View system-level parking and revenue information.

### Student and Faculty Features
- Register vehicles with the system.
- Submit vehicle information for administrator approval.
- View the approval status of registered vehicles.
- Check available parking slots.
- View available slots according to vehicle category.
- Book an available parking slot for a specific date and time.
- View active bookings.
- View previous parking activities and history.

### Security Features
- Verify vehicle reservations at the parking gate.
- Record vehicle entry.
- Record vehicle exit.
- Verify active bookings.
- Monitor the physical status of parking slots.
- Record remarks related to entry and exit.
- Support automated late-exit fine processing (৳20.00 per overtime hour).

### Parking Management Features
- Maintain multiple parking floors.
- Maintain individual parking slots.
- Track slot status such as Available, Reserved, and Occupied.
- Prevent double booking through database updates.
- Maintain complete booking history.
- Maintain entry and exit logs.
- Automatically release slots after vehicle exit.

---

# 3. Database Design

The database is designed to represent the major entities and relationships involved in university parking management. The database contains eight primary tables:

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

The Entity-Relationship model represents the structure of the **EWU Smart Parking Management System**. The main entities are: **Users**, **Vehicle Categories**, **Vehicles**, **Parking Floors**, **Parking Slots**, **Bookings**, **Entry/Exit Logs**, and **Parking History**.

### Main Relationships

- **Users → Vehicles:** A user can register one or more vehicles, while each vehicle belongs to a particular user.
- **Vehicle Categories → Vehicles:** Each vehicle belongs to a vehicle category such as Car, Motorcycle, or Bicycle.
- **Parking Floors → Parking Slots:** A parking floor contains multiple individual parking slots. Each slot belongs to a specific floor.
- **Users → Bookings:** A user can create multiple parking bookings.
- **Vehicles → Bookings:** A registered vehicle can be associated with parking bookings.
- **Parking Slots → Bookings:** A parking slot can be reserved through a booking.
- **Bookings → Entry/Exit Logs:** A booking can have corresponding physical entry and exit information recorded by security personnel.
- **Bookings → Parking History:** Booking-related activities are stored in the parking history table for auditing and tracking purposes.

### ER Diagram

```mermaid
flowchart TD
    %% Styling to mimic Chen's Notation
    classDef entity fill:#d4edda,stroke:#28a745,stroke-width:2px,color:black,font-weight:bold;
    classDef relation fill:#fff3cd,stroke:#ffc107,stroke-width:2px,color:black,shape:diamond;
    classDef attribute fill:#cce5ff,stroke:#0d6efd,stroke-width:1px,color:black,shape:stadium;
    classDef pk fill:#f8d7da,stroke:#dc3545,stroke-width:2px,color:black,shape:stadium,text-decoration:underline;

    %% ENTITIES
    U[user]:::entity
    V[vehicle]:::entity
    VC[vehicle_category]:::entity
    PF[parking_floor]:::entity
    PS[parking_slot]:::entity
    B[booking]:::entity
    EEL[entry_exit_log]:::entity
    PH[parking_history]:::entity

    %% RELATIONSHIPS
    U_V{owns}:::relation
    U_B{makes}:::relation
    U_App{approves}:::relation
    U_EEL{checks}:::relation
    VC_V{classifies}:::relation
    V_B{uses}:::relation
    PF_PS{contains}:::relation
    PS_B{assigned to}:::relation
    B_EEL{has}:::relation
    B_PH{generates}:::relation

    %% CONNECTIONS
    U --- U_V --- V
    U --- U_B --- B
    U --- U_App --- B
    U --- U_EEL --- EEL
    VC --- VC_V --- V
    V --- V_B --- B
    PF --- PF_PS --- PS
    PS --- PS_B --- B
    B --- B_EEL --- EEL
    B --- B_PH --- PH

    %% ATTRIBUTES
    U_id([<u>user_id</u>]):::pk --- U
    U_ewu([ewu_id]):::attribute --- U
    U_name([full_name]):::attribute --- U
    U_email([email]):::attribute --- U
    U_phone([phone]):::attribute --- U
    U_pass([password]):::attribute --- U
    U_role([role]):::attribute --- U
    U_stat([status]):::attribute --- U
    U_ca([created_at]):::attribute --- U

    V_id([<u>vehicle_id</u>]):::pk --- V
    V_uid([user_id]):::attribute --- V
    V_cid([category_id]):::attribute --- V
    V_reg([registration_number]):::attribute --- V
    V_brand([brand]):::attribute --- V
    V_model([model]):::attribute --- V
    V_color([colour]):::attribute --- V
    V_rdate([registration_date]):::attribute --- V
    V_stat([status]):::attribute --- V
    V_ca([created_at]):::attribute --- V
    V_ua([updated_at]):::attribute --- V

    B_id([<u>booking_id</u>]):::pk --- B
    B_uid([user_id]):::attribute --- B
    B_vid([vehicle_id]):::attribute --- B
    B_sid([slot_id]):::attribute --- B
    B_date([booking_date]):::attribute --- B
    B_stime([start_time]):::attribute --- B
    B_etime([end_time]):::attribute --- B
    B_stat([booking_status]):::attribute --- B
    B_notes([notes]):::attribute --- B
    B_ab([approved_by]):::attribute --- B
    B_aa([approved_at]):::attribute --- B
    B_canca([cancelled_at]):::attribute --- B
    B_cancr([cancel_reason]):::attribute --- B
    B_fine([fine_amount]):::attribute --- B
    B_ca([created_at]):::attribute --- B
    B_ua([updated_at]):::attribute --- B

    PF_id([<u>floor_id</u>]):::pk --- PF
    PF_name([floor_name]):::attribute --- PF
    PF_lvl([floor_level]):::attribute --- PF
    PF_ts([total_slots]):::attribute --- PF
    PF_desc([description]):::attribute --- PF
    PF_stat([status]):::attribute --- PF
    PF_ca([created_at]):::attribute --- PF

    PS_id([<u>slot_id</u>]):::pk --- PS
    PS_fid([floor_id]):::attribute --- PS
    PS_num([slot_number]):::attribute --- PS
    PS_type([slot_type]):::attribute --- PS
    PS_stat([status]):::attribute --- PS
    PS_ca([created_at]):::attribute --- PS
    PS_ua([updated_at]):::attribute --- PS

    VC_id([<u>category_id</u>]):::pk --- VC
    VC_name([category_name]):::attribute --- VC
    VC_desc([description]):::attribute --- VC
    VC_stat([status]):::attribute --- VC
    VC_ca([created_at]):::attribute --- VC

    EEL_id([<u>log_id</u>]):::pk --- EEL
    EEL_bid([booking_id]):::attribute --- EEL
    EEL_cb([checked_by]):::attribute --- EEL
    EEL_entry([entry_time]):::attribute --- EEL
    EEL_exit([exit_time]):::attribute --- EEL
    EEL_fine([fine_amount]):::attribute --- EEL
    EEL_rem([remarks]):::attribute --- EEL
    EEL_ca([created_at]):::attribute --- EEL

    PH_id([<u>history_id</u>]):::pk --- PH
    PH_bid([booking_id]):::attribute --- PH
    PH_uid([user_id]):::attribute --- PH
    PH_vid([vehicle_id]):::attribute --- PH
    PH_sid([slot_id]):::attribute --- PH
    PH_act([action]):::attribute --- PH
    PH_ab([action_by]):::attribute --- PH
    PH_at([action_time]):::attribute --- PH
    PH_det([details]):::attribute --- PH
```

*Figure 1: Entity-Relationship Diagram of the EWU Smart Parking Management System*

---

## 3.2 Relational Data Model

The ER model is converted into relational tables as follows.

![Relational Schema Diagram](schema_diagram.jpg)

*Figure 2: Relational Schema Diagram of the EWU Smart Parking Management System*

---

### 3.2.1 Users
**Table Name:** `users`  
Stores information about system users — administrators, students, faculty, and security personnel.  
**Primary Key:** `user_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `user_id` | INT UNSIGNED PK AI | Primary key |
| `ewu_id` | VARCHAR(20) UNIQUE | University ID |
| `full_name` | VARCHAR(100) | Display name |
| `email` | VARCHAR(120) UNIQUE | Login email |
| `phone` | VARCHAR(20) NULL | Contact number |
| `password` | VARCHAR(255) | bcrypt hash |
| `role` | ENUM | Admin, Student, Faculty, Security |
| `status` | ENUM | Active, Inactive, Pending, Rejected |
| `remember_token` | VARCHAR(64) NULL | Remember-me token |
| `last_login` | DATETIME NULL | Last successful login |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.2 Vehicle Categories
**Table Name:** `vehicle_categories`  
Defines vehicle categories (Car, Motorcycle, Bicycle, SUV).  
**Primary Key:** `category_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `category_id` | INT UNSIGNED PK AI | Primary key |
| `category_name` | VARCHAR(50) UNIQUE | Category label |
| `description` | VARCHAR(255) NULL | Optional description |
| `status` | ENUM | Active, Inactive |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.3 Vehicles
**Table Name:** `vehicles`  
Stores vehicles registered by students and faculty. A new vehicle gets `Inactive` status until approved by Admin.  
**Primary Key:** `vehicle_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `vehicle_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK | Owner (→ `users`) |
| `category_id` | INT UNSIGNED FK | Category (→ `vehicle_categories`) |
| `registration_number` | VARCHAR(30) UNIQUE | Plate / registration |
| `brand` | VARCHAR(50) NULL | Manufacturer |
| `model` | VARCHAR(50) NULL | Model name |
| `colour` | VARCHAR(30) NULL | Colour |
| `registration_date` | DATE NULL | Registration date |
| `status` | ENUM | Active, Inactive |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.4 Parking Floors
**Table Name:** `parking_floors`  
Represents floors/levels of the university parking facility.  
**Primary Key:** `floor_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `floor_id` | INT UNSIGNED PK AI | Primary key |
| `floor_name` | VARCHAR(50) UNIQUE | e.g. Basement B1 |
| `floor_level` | INT | Sort order |
| `total_slots` | INT UNSIGNED | Cached slot count |
| `description` | VARCHAR(255) NULL | Notes |
| `status` | ENUM | Active, Inactive |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.5 Parking Slots
**Table Name:** `parking_slots`  
Stores individual parking spaces located on different floors.  
**Primary Key:** `slot_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `slot_id` | INT UNSIGNED PK AI | Primary key |
| `floor_id` | INT UNSIGNED FK | Parent floor (→ `parking_floors`) |
| `slot_number` | VARCHAR(20) | Unique per floor |
| `slot_type` | ENUM | Car, Motorcycle, Bicycle, Reserved, VIP |
| `status` | ENUM | Available, Occupied, Reserved, Maintenance |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.6 Bookings
**Table Name:** `bookings`  
The central transaction table connecting a user, vehicle, and slot to a specific date and time range.  
**Booking Lifecycle:** `Pending` → `Approved` → `Checked In` → `Completed` (or `Cancelled`)  
**Primary Key:** `booking_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `booking_id` | INT UNSIGNED PK AI | Primary key |
| `user_id` | INT UNSIGNED FK | Booker (→ `users`) |
| `vehicle_id` | INT UNSIGNED FK | Vehicle (→ `vehicles`) |
| `slot_id` | INT UNSIGNED FK | Assigned slot (→ `parking_slots`) |
| `booking_date` | DATE | Parking date |
| `start_time` | TIME | Window start |
| `end_time` | TIME | Window end |
| `booking_status` | ENUM | Pending, Approved, Checked In, Completed, Cancelled |
| `notes` | TEXT NULL | User/admin notes |
| `approved_by` | INT UNSIGNED FK NULL | Approving admin (→ `users`) |
| `approved_at` | DATETIME NULL | Approval timestamp |
| `cancelled_at` | DATETIME NULL | Cancellation timestamp |
| `cancel_reason` | VARCHAR(255) NULL | Reason |
| `fine_amount` | DECIMAL(10,2) | Late fee |
| `created_at` | TIMESTAMP | Row created |
| `updated_at` | TIMESTAMP | Auto-updated |

---

### 3.2.7 Entry Exit Logs
**Table Name:** `entry_exit_logs`  
Records physical vehicle entry and exit timestamps at the parking gate.  
**Primary Key:** `log_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `log_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK | Related booking (→ `bookings`) |
| `checked_by` | INT UNSIGNED FK | Security officer (→ `users`) |
| `entry_time` | DATETIME NULL | Campus entry |
| `exit_time` | DATETIME NULL | Campus exit |
| `fine_amount` | DECIMAL(10,2) | Calculated fine |
| `remarks` | VARCHAR(255) NULL | Gate remarks |
| `created_at` | TIMESTAMP | Row created |

---

### 3.2.8 Parking History
**Table Name:** `parking_history`  
Audit trail of all parking-related lifecycle events.  
**Primary Key:** `history_id`

| Column | Type | Notes |
| :--- | :--- | :--- |
| `history_id` | INT UNSIGNED PK AI | Primary key |
| `booking_id` | INT UNSIGNED FK | Related booking (→ `bookings`) |
| `user_id` | INT UNSIGNED FK | Booking owner (→ `users`) |
| `vehicle_id` | INT UNSIGNED FK | Vehicle (→ `vehicles`) |
| `slot_id` | INT UNSIGNED FK | Slot (→ `parking_slots`) |
| `action` | ENUM | Booked, Approved, Cancelled, Entered, Exited, Completed |
| `action_by` | INT UNSIGNED FK NULL | Actor (→ `users`) |
| `action_time` | DATETIME | When action occurred |
| `details` | VARCHAR(255) NULL | Free-text detail |

---

# 4. Tools & Technologies Used

| Category | Technology |
| :--- | :--- |
| **Database** | MySQL — Relational Database Management System |
| **Query Language** | SQL (Structured Query Language) |
| **Backend** | PHP (Vanilla PHP with PDO for database interaction) |
| **Frontend** | HTML5, CSS3, JavaScript, Bootstrap 5, FontAwesome |
| **Development Environment** | XAMPP (Apache + MySQL), VS Code / Cursor |
| **Database Design** | Entity-Relationship (ER) Diagram — Chen's Notation |
| **Operating System** | MacOS / Windows |

---

# 5. Role Assignment

### 5.1 Admin
The Admin has full access to the system. Responsibilities include:
- Managing users
- Approving and rejecting vehicles
- Managing parking floors
- Managing parking slots
- Monitoring bookings
- Viewing usage and revenue information

### 5.2 Student
Students can:
- Register vehicles
- View vehicle approval status
- Check parking-slot availability
- Book available parking slots
- View active bookings
- View personal parking history

### 5.3 Faculty
Faculty members have similar parking-management functionality to students. They can:
- Register vehicles
- Submit vehicles for approval
- Check available parking slots
- Make parking reservations
- View active bookings
- View parking history

### 5.4 Security
Security personnel are responsible for physical parking-gate operations. They can:
- Verify active reservations
- Record vehicle entry
- Record vehicle exit
- Update parking status
- Add remarks to entry/exit records

---

# 6. GUI Screenshots

### Figure 3: Login Page
The login interface allows authorized users to access the system according to their assigned roles.

### Figure 4: Register Page
Allows new students and faculty members to create an account for approval.

### Figure 5: Student Dashboard
Overview of student parking statistics, active bookings, and registered vehicles.

### Figure 6: Admin Dashboard
The Admin Dashboard provides an overview of users, vehicles, parking floors, slots, bookings, and system activities.

### Figure 7: Faculty Dashboard
Overview of faculty parking status and reservation tools.

### Figure 8: Vehicle Registration
This interface allows students and faculty members to submit their vehicle information for approval.

### Figure 9: Parking Slot Availability
Displays available parking slots and allows users to select a slot according to vehicle type.

### Figure 10: Parking Booking
Allows users to select a parking slot and specify the desired booking date and time.

### Figure 11: Security Entry/Exit Interface
Security personnel use this interface to verify reservations and record vehicle entry and exit.

---

# 7. Conclusion

The **EWU Smart Parking Management System** provides a structured database-driven solution for managing parking facilities at East West University. The project demonstrates how database systems can model a real-world parking environment and manage the complete lifecycle of parking activities — from vehicle registration and administrator approval to parking reservation, vehicle entry, exit, and historical record keeping.

The relational database design maintains consistency between users, vehicles, parking slots, bookings, and entry/exit records, while reducing manual record keeping and providing a more organized method for monitoring parking resources.

### Future improvements may include:
- Real-time parking-slot monitoring via ultrasonic/camera sensors
- QR-code-based vehicle verification
- Automatic license-plate recognition (ANPR)
- Online payment integration (bKash, Nagad, Cards)
- Mobile application support
- Advanced parking analytics and revenue reports
- Automated notification systems (SMS/Push notifications)

---

# 8. References

1. East West University — CSE302: Database Systems course materials.
2. MySQL Documentation — [https://dev.mysql.com/doc/](https://dev.mysql.com/doc/)
3. PHP Documentation — [https://www.php.net/docs.php](https://www.php.net/docs.php)
4. Bootstrap 5 Documentation — [https://getbootstrap.com/docs/5.0/](https://getbootstrap.com/docs/5.0/)
5. Entity-Relationship modelling and relational database design materials.
6. Project source code — [https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System](https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System)
