# 🚗 EWU Smart Parking Management System

[![PHP Version](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![License](https://img.shields.io/badge/License-Academic%20Project-success)](#)
[![Status](https://img.shields.io/badge/Status-Completed-brightgreen)](#)

A comprehensive, database-driven web application designed to automate, streamline, and optimize campus vehicle parking operations at **East West University (EWU)**. The system models a real-world parking ecosystem with multi-floor capacity, role-based access control, conflict-free real-time slot bookings, security gate entry/exit scanning, automated late-exit penalty computation, and multi-format administrative analytics.

---

## 📌 Table of Contents

- [Project Overview](#-project-overview)
- [Key Features by Role](#-key-features-by-role)
- [System Architecture & Workflow](#-system-architecture--workflow)
- [Database Schema (8 Normalized Tables)](#-database-schema-8-normalized-tables)
- [Tech Stack](#-tech-stack)
- [Installation & Setup](#-installation--setup)
- [Demo Credentials](#-demo-credentials)
- [Folder Structure](#-folder-structure)
- [Security & Best Practices](#-security--best-practices)
- [Project Documentation](#-project-documentation)

---

## 📖 Project Overview

Managing campus vehicular traffic, avoiding bottlenecks, eliminating double bookings, and eliminating error-prone paper logbooks are critical challenges in university parking facilities.

**EWU Smart Parking Management System** solves these problems by providing:
1. **Digital Vehicle Registration & Vetting:** Students and faculty submit vehicles for administrator verification before parking privileges are granted.
2. **Conflict-Free Slot Reservations:** Intelligent overlap-detection queries prevent multiple vehicles from booking the same slot during overlapping time windows.
3. **Live Gate Operations:** Security personnel quickly verify bookings by vehicle registration plate or booking ID, logging precise physical check-in and check-out timestamps.
4. **Automated Late Fine Calculation:** Compares booked exit times against actual check-out timestamps to compute hourly penalty charges automatically.
5. **Comprehensive Audit Trail & Reporting:** Every lifecycle transition is recorded in an audit table, providing data exports in both PDF and Excel formats.

---

## 🌟 Key Features by Role

### 🛡️ Admin Module
- **User Management:** View, activate, deactivate, or approve pending user registrations.
- **Vehicle Approvals:** Review registered vehicles and approve/reject license plates.
- **Parking Layout Management:** Configure physical parking floors (Basement, Ground, etc.) and individual slots (Car, Motorcycle, Bicycle, VIP).
- **Global Booking Monitor:** View live reservations, filter by date/status, and cancel or override reservations when necessary.
- **Comprehensive Reports:** Generate **Daily**, **Monthly**, **Vehicle-wise**, **Faculty-wise**, **Student-wise**, and **Usage Analytics** reports with one-click **PDF & Excel** export.

### 🎓 Student & Faculty Module
- **Vehicle Registration:** Register personal vehicles (Car, Motorcycle, Bicycle) with license plate, model, and color.
- **Dynamic Slot Availability:** Real-time search for open slots by floor, vehicle category, and specific date/time windows.
- **Slot Reservation:** Reserve slots with automatic slot-status updates (`Available` ➔ `Reserved`).
- **Personal Booking Dashboard:** View active reservations, cancellation options, and full personal parking history.
- **Role Privileges:** Faculty members have access to designated VIP/Faculty parking zones.

### 👮 Security Officer Module
- **Fast Vehicle Search:** Instantly look up active reservations using license plate numbers or booking IDs.
- **Gate Check-In (Entry):** Log entry timestamp, update slot to `Occupied`, and change booking status to `Checked In`.
- **Gate Check-Out (Exit):** Log exit timestamp, complete booking, release slot to `Available`, and calculate late fines if the vehicle overstays.
- **Live Occupancy Dashboard:** Real-time visual monitoring of floor-by-floor occupied vs. available slots.
- **Gate History & Remarks:** Add security notes/incident remarks during entry and exit.

---

## 🔄 System Architecture & Workflow

```
┌─────────────────────────┐
│ User Registration/Login │
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│  Register Vehicle(s)    │ ────► Status: Inactive
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│ Admin Approves Vehicle  │ ────► Status: Active
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│ Search Available Slots  │ ────► Real-Time Availability Check (AJAX)
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│    Create Booking       │ ────► Slot: Reserved | Booking: Pending
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│ Security Gate Check-In  │ ────► Slot: Occupied | Booking: Checked In | Log Created
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│ Security Gate Check-Out │ ────► Slot: Available | Booking: Completed | Fine Computed
└────────────┬────────────┘
             ▼
┌─────────────────────────┐
│ Audit Trail & Reports   │ ────► Logged in parking_history | Exportable to PDF/Excel
└─────────────────────────┘
```

---

## 🗄️ Database Schema (8 Normalized Tables)

The application is built on MySQL with the `InnoDB` storage engine and `utf8mb4` character set, normalized to **3NF (Third Normal Form)**.

```mermaid
erDiagram
    users ||--o{ vehicles : "owns"
    users ||--o{ bookings : "makes (Student/Faculty)"
    users ||--o{ bookings : "approves (Admin)"
    users ||--o{ entry_exit_logs : "checks (Security)"
    users ||--o{ parking_history : "performs action"

    vehicle_categories ||--o{ vehicles : "categorizes"
    parking_floors ||--o{ parking_slots : "contains"
    
    parking_slots ||--o{ bookings : "reserved for"
    parking_slots ||--o{ parking_history : "recorded in"

    vehicles ||--o{ bookings : "used in"
    vehicles ||--o{ parking_history : "recorded in"

    bookings ||--o| entry_exit_logs : "has"
    bookings ||--o{ parking_history : "tracked in"
```

### Table Summary
1. **`users`**: System credentials, EWU ID, role (`Admin`, `Student`, `Faculty`, `Security`), account status, and Bcrypt hashed passwords.
2. **`vehicle_categories`**: Vehicle type definitions (`Car`, `Motorcycle`, `Bicycle`, `SUV`).
3. **`parking_floors`**: Facility floor levels (`Basement B1`, `Basement B2`, `Ground Floor`, etc.) and cached slot counts.
4. **`parking_slots`**: Individual parking spaces with types (`Car`, `Motorcycle`, `VIP`, etc.) and statuses (`Available`, `Reserved`, `Occupied`, `Maintenance`).
5. **`vehicles`**: Registered vehicles linked to user IDs and category IDs, with approval states.
6. **`bookings`**: Core transaction table linking `user_id`, `vehicle_id`, `slot_id`, date, start/end time, and status.
7. **`entry_exit_logs`**: Gate officer check-in and check-out timestamps, officer IDs, and security remarks.
8. **`parking_history`**: Immutable audit log of all system actions (`Booked`, `Approved`, `Cancelled`, `Entered`, `Exited`, `Completed`).

---

## 💻 Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.1+ (Vanilla PHP with **PDO** and strict typing) |
| **Database** | MySQL 8.0+ (InnoDB Engine, Foreign Key Constraints, Transactions) |
| **Frontend** | HTML5, Vanilla CSS3, JavaScript (Fetch API / AJAX), Bootstrap 5.3 |
| **Icons & UI** | Bootstrap Icons, FontAwesome |
| **Server/Runtime** | Apache (XAMPP / LAMP / WAMP) |
| **Reporting Tools** | Native Excel/CSV generation and print/PDF views |

---

## 🚀 Installation & Setup

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (PHP 8.1+ & MySQL 8.0+)
- Git installed on your system
- A modern web browser (Chrome, Edge, Firefox, Safari)

### Step 1: Clone / Copy the Repository
Place the project inside your web server's root folder (`htdocs` for XAMPP):
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/
# Or on Windows: C:\xampp\htdocs\
git clone https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System.git EWU-Smart-Parking-Management-System-main
```

### Step 2: Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**.

### Step 3: Import the Database
1. Open your browser and navigate to `http://localhost/phpmyadmin/`.
2. Create a new database named **`ewu_parking_management`** with collation `utf8mb4_unicode_ci`.
3. Click the **Import** tab.
4. Choose the file located at:
   `database/ewu_parking_management.sql`
5. Click **Import** (or **Go**) at the bottom.

### Step 4: Verify Configuration
Open `config/config.php` and verify the settings match your local environment:
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ewu_parking_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '/EWU-Smart-Parking-Management-System-main');
```

### Step 5: Launch the Application
Navigate to the application in your browser:
```
http://localhost/EWU-Smart-Parking-Management-System-main
```

---

## 🔑 Demo Credentials

All seeded test accounts use the universal password: **`Password@123`**

| Role | EWU ID | Email Address | Password |
|---|---|---|---|
| **Admin** | `ADMIN001` | `admin@ewubd.edu` | `Password@123` |
| **Student 1** | `2020-1-60-001` | `rahim@student.ewubd.edu` | `Password@123` |
| **Student 2** | `2020-1-60-002` | `karim@student.ewubd.edu` | `Password@123` |
| **Faculty 1** | `FAC-001` | `fatima@ewubd.edu` | `Password@123` |
| **Faculty 2** | `FAC-002` | `mahbub@ewubd.edu` | `Password@123` |
| **Security 1** | `SEC-001` | `security@ewubd.edu` | `Password@123` |
| **Security 2** | `SEC-002` | `security2@ewubd.edu` | `Password@123` |

---

## 📁 Folder Structure

```
EWU-Smart-Parking-Management-System/
├── admin/                     # Administrator dashboard & management controllers
│   ├── dashboard.php          # Admin analytics & overview
│   ├── users.php              # User account management
│   ├── pending_users.php      # User registration approvals
│   ├── vehicles.php           # Vehicle approval & vetting
│   ├── floors.php             # Parking floors setup
│   ├── slots.php              # Individual parking slots setup
│   └── bookings.php           # Global booking monitoring
├── ajax/                      # Asynchronous API endpoints (Slot availability check)
│   └── available_slots.php
├── assets/                    # Static assets
│   ├── css/style.css          # Custom application stylesheet
│   ├── js/app.js              # Client-side validation & AJAX logic
│   └── images/                # Logos and icons
├── auth/                      # Authentication controllers
│   ├── login.php              # Secure login with Remember Me
│   ├── register.php           # User self-registration
│   └── logout.php             # Session destruction & cookie cleanup
├── config/                    # Configuration files
│   ├── config.php             # App constants, URLs, and session rules
│   └── database.php           # PDO database connection singleton
├── database/                  # SQL seed files & migrations
│   └── ewu_parking_management.sql
├── docs/                      # Comprehensive academic documentation
│   ├── Comprehensive_Project_Report.md  # Full project report
│   ├── PROJECT_GUIDE_BANGLA.md          # Complete Bangla viva & defense guide
│   ├── DATA_DICTIONARY.md               # Database dictionary & column notes
│   ├── ER_DIAGRAM.md                    # Mermaid ER Diagram definitions
│   └── USER_ROLES_WORKFLOW_GUIDE.md     # Detailed user workflow diagrams
├── faculty/                   # Faculty portal (Vehicles, Bookings, History)
├── student/                   # Student portal (Vehicles, Bookings, History)
├── security/                  # Gate officer portal (Entry, Exit, Live Status)
├── includes/                  # Reusable components & utilities
│   ├── auth.php               # Authentication guards & session bootstrap
│   ├── functions.php          # Global helper functions (XSS, CSRF, flash)
│   ├── header.php             # HTML head & stylesheet includes
│   ├── navbar.php             # Top navigation bar
│   ├── sidebar.php            # Role-aware sidebar navigation
│   └── footer.php             # Scripts & footer closing tags
├── reports/                   # PDF & Excel export handlers
│   ├── daily.php, monthly.php, vehicle.php, usage.php
│   ├── export_pdf.php
│   └── export_excel.php
├── index.php                  # Entry redirect controller
└── README.md                  # Project documentation (You are here)
```

---

## 🔒 Security & Best Practices

- **SQL Injection Prevention:** 100% of database queries use PDO Prepared Statements and parameter binding.
- **Password Hashing:** Passwords are encrypted using PHP's `password_hash()` with the `PASSWORD_BCRYPT` algorithm.
- **Cross-Site Request Forgery (CSRF):** Form submissions validate unique cryptographic tokens via `csrf_token()` and `verify_csrf()`.
- **Cross-Site Scripting (XSS):** All dynamic browser outputs are sanitized with `htmlspecialchars()` via the `e()` helper function.
- **Role-Based Access Control (RBAC):** Every page enforces strict role verification (`require_login('Admin')`, `require_login('Security')`, etc.).
- **Session Security:** Sessions feature `httponly` and `samesite: Lax` flags with activity-based auto-timeout protection.

---

## 📚 Project Documentation

Detailed academic documentation and viva preparation files are included in the [`docs/`](docs/) directory:

- 📄 **[Comprehensive Project Report (Markdown)](docs/Comprehensive_Project_Report.md):** Full academic project report with workflow diagrams, relational schemas, and feature-by-feature SQL query breakdowns.
- 🇧🇩 **[Bangla Project & Viva Guide (বাংলা গাইড)](docs/PROJECT_GUIDE_BANGLA.md):** A complete viva/defense preparation guide in Bengali with top 25 Q&As covering normalization, concurrency, and architecture.
- 📊 **[Data Dictionary](docs/DATA_DICTIONARY.md):** Table schemas, column types, keys, and constraint definitions.
- 📐 **[ER Diagram](docs/ER_DIAGRAM.md):** Mermaid diagrams for Chen's notation and Crow's Foot ER representations.
- 🔄 **[User Roles & Workflow Guide](docs/USER_ROLES_WORKFLOW_GUIDE.md):** Sequence diagrams and step-by-step role guides.

---

## 👥 Authors & Academic Context

- **Course:** CSE302: Database Systems
- **Institution:** East West University (EWU), Dhaka, Bangladesh
- **Repository:** [GitHub Repository](https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System)

---

⭐ *If you find this project useful for academic reference, please consider starring the repository!*
