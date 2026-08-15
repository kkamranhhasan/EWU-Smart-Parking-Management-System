# EWU Smart Parking Management System — User Roles & Workflow Guide
**ইস্ট ওয়েস্ট ইউনিভার্সিটি স্মার্ট পার্কিং ম্যানেজমেন্ট সিস্টেম — রোল ভিত্তিক কাজের নির্দেশিকা**

---

## 📋 Overview (সিস্টেম পরিচিতি)

The **EWU Smart Parking Management System** is a web-based campus parking solution designed for **East West University**. It automates slot reservation, gate entry/exit verification, vehicle tracking, and parking infrastructure analytics.

The system serves 4 distinct user roles:
1. **Public / New Users** — Register online as Student, Faculty, or Security; account starts in **Pending** status awaiting Admin approval.
2. **Student (শিক্ষার্থী)** — Books slots, manages personal vehicles, tracks booking status.
3. **Faculty (শিক্ষক/কম্পিউটার ও ফ্যাকাল্টি)** — Enjoys priority booking and access to Level 2 Reserved/VIP slots.
4. **Security (গেট সিকিউরিটি গার্ড)** — Verifies incoming/outgoing vehicles at the campus gate in real-time.
5. **Admin (সিস্টেম অ্যাডমিনিস্ট্রেটর)** — Approves pending registrations, manages infrastructure, users, vehicle approvals, and generates reports.

---

## 📝 0. Registration & Account Approval Workflow (রেজিস্ট্রেশন ও অ্যাকাউন্ট অনুমোদন)

### 📤 Step 1: Public Registration (`auth/register.php`)
1. Click **Register here** on the login page or navigate to `auth/register.php`.
2. Select your category: **Student**, **Faculty**, or **Security** (Note: `Admin` registration is strictly forbidden on the public form).
3. Fill in your **EWU ID**, **Full Name**, **Email**, **Phone**, and **Password**.
4. Click **Submit Registration**.
5. The system validates unique EWU ID and Email, saves the password, and creates your account with status **`Pending`**.
6. You will see: *"Registration submitted successfully. Please wait for administrator approval."*

### ⏳ Step 2: Account Status Rules
* **`Pending`**: Account created, waiting for Admin review. Login attempts are denied (*"Your account is waiting for administrator approval."*).
* **`Active`**: Account approved by Admin. Login is allowed!
* **`Rejected`**: Account rejected by Admin. Login attempts are denied (*"Your registration has been rejected by the administrator."*).
* **`Inactive`**: Account deactivated by Admin. Login attempts are denied.

### 🛡️ Step 3: Admin Review & Approval (`admin/pending_users.php`)
1. Admin logs into **Admin Dashboard** and sees the yellow **Pending Registrations** notification badge.
2. Navigates to **Pending Registrations** (`admin/pending_users.php`).
3. Admin reviews user details (EWU ID, Name, Email, Phone, Requested Category).
4. Admin clicks:
   - **Approve**: Account status changes to **`Active`**. User can now log in immediately.
   - **Reject**: Account status changes to **`Rejected`**. User cannot log in.

---

## 👨‍🎓 1. Student Workflow & Operations (স্টুডেন্টদের কাজ ও নিয়মাবলী)

### 🔑 Step 1: Login & Access
* Students log in using their university email (`rahim@student.ewubd.edu`) and password (`Password@123`).
* Upon login, they land on the **Student Dashboard** (`student/dashboard.php`).

### 🚗 Step 2: Registering a Vehicle (যানবাহন রেজিস্ট্রেশন)
1. Go to **My Vehicles** (`student/vehicles.php`) → Click **Add Vehicle**.
2. Enter vehicle details:
   - **Registration Number** (e.g. `DHAKA-METRO-GA-11-1234`)
   - **Category** (Car, Motorcycle, Bicycle, SUV)
   - **Brand** (e.g. Toyota, Honda)
   - **Model** (e.g. Corolla, Civic)
   - **Colour** (e.g. White, Black)
3. Click **Save Vehicle**. The vehicle becomes active and available for booking.

### 📅 Step 3: Booking a Parking Slot (পার্কিং স্লট বুকিং)
1. Go to **Book Slot** (`student/book.php`).
2. Select an active vehicle from the dropdown.
3. Choose the **Booking Date**, **Start Time**, and **End Time**.
4. Select **Floor**:
   - **Basement B1** — Ground parking level, open to all registered users.
   - **Basement B2** — Upper parking level, reserved for Faculty & Staff.
5. The system uses **AJAX** (`loadAvailableSlots`) to dynamically fetch available slots matching the criteria.
6. Click an available slot tile (e.g. `B1-C01` for Car, `B1-M01` for Motorcycle, `B1-B01` for Bicycle) to select it.
7. Click **Confirm Booking**.
8. The booking is created with status **`Pending`** awaiting Admin approval (or instant approval if configured).

### 📊 Step 4: Tracking & Managing Bookings
* **My Bookings** (`student/bookings.php`): View all upcoming, active, and past bookings.
* **Cancel Booking**: If plans change before the start time, students can click **Cancel** to release the slot.
* **Parking History** (`student/history.php`): Complete log of past visits and check-in/out timestamps.

---

## 👨‍🏫 2. Faculty Workflow & Operations (ফ্যাকাল্টি মেম্বারদের কাজ)

### 🔑 Step 1: Login & Dashboard
* Faculty members log in with their faculty email (`fatima@ewubd.edu`) and password (`Password@123`).
* Access the **Faculty Dashboard** (`faculty/dashboard.php`).

### 🏎️ Step 2: Registering Faculty Vehicles
* Faculty can register multiple vehicles (Cars, SUVs, Motorcycles) under **My Vehicles** (`faculty/vehicles.php`).

### 🌟 Step 3: Reserved & VIP Slot Booking
1. Navigate to **Book Slot** (`faculty/book.php`).
2. Select vehicle, date, and time window.
3. Faculty have access to both floors:
   - **Basement B1** (Ground level — open to all).
   - **Basement B2** (Upper level — reserved for Faculty & Staff).
4. Select desired slot and click **Confirm Booking**.

### 📜 Step 4: Managing Faculty Reservations
* View active reservations on **My Bookings** (`faculty/bookings.php`).
* Cancel or track check-in status in real time.

---

## 👮‍♂️ 3. Security Staff Workflow & Operations (গেট সিকিউরিটি গার্ডদের ডিউটি)

Security officers manage the physical gate operations using handheld devices or computers at the campus entrance/exit.

### 🏢 Step 1: Real-Time Gate Dashboard (`security/dashboard.php`)
* Displays current campus status:
  - Total vehicles currently inside campus.
  - Today's entry count.
  - Today's exit count.

### 📥 Step 2: Vehicle Entry Check-In (ক্যাম্পাসে গাড়ি প্রবেশের সময়)
1. Go to **Gate Entry** (`security/entry.php`).
2. Search for the arriving vehicle using **Registration Number**, **Student/Faculty ID**, or **Booking ID**.
3. The system shows approved bookings matching the vehicle.
4. Click **Check In Vehicle**:
   - Booking status changes to **`Checked In`**.
   - Parking slot status changes to **`Occupied`**.
   - Entry timestamp and security officer ID are logged in `entry_exit_logs`.

### 📤 Step 3: Vehicle Exit Check-Out (ক্যাম্পাস থেকে গাড়ি বের হওয়ার সময়)
1. Go to **Gate Exit** (`security/exit.php`).
2. Search for the departing vehicle from the list of currently parked vehicles.
3. Click **Check Out Vehicle**:
   - Booking status changes to **`Completed`**.
   - Parking slot status reverts automatically to **`Available`**.
   - Exit timestamp is logged in `entry_exit_logs`.

### 🔍 Step 4: Search & Audit Logs (`security/search.php` & `security/history.php`)
* Instantly verify vehicle ownership and check-in history in case of security queries.

---

## 🛠️ 4. Admin Workflow & Operations (অ্যাডমিনের পূর্ণাঙ্গ দায়িত্ব ও কাজ)

The System Administrator has full control over all users, infrastructure, approvals, and analytics.

### 🖥️ Step 1: Executive Dashboard (`admin/dashboard.php`)
* High-level metrics: Total Users, Total Vehicles, Active Floors, Total Slots, Occupancy Rate, Pending Approvals.

### 👥 Step 2: User Management (`admin/users.php`)
* **Create New User**: Add Admin, Student, Faculty, or Security account (`admin/add_user.php`).
* **Edit User**: Update contact details, role, or password (`admin/edit_user.php`).
* **Activate / Deactivate**: Instantly block suspended users.
* **Delete User**: Remove accounts (safely restricted if historical logs exist).

### 🚗 Step 3: Vehicle Management & Categories
* **All Vehicles** (`admin/vehicles.php`): Filter and search all registered campus vehicles.
* **Categories** (`admin/categories.php`): Define allowed vehicle types (Car, SUV, Motorcycle, Bicycle) and rules.

### 🏢 Step 4: Parking Infrastructure Setup
* **Floors** (`admin/floors.php`): View and manage the two campus parking floors:
  - **Basement B1** — Ground parking level – open to all registered users (**20 slots**: 10 Car + 5 Motorcycle + 5 Bicycle).
  - **Basement B2** — Upper parking level – reserved for Faculty & Staff (**12 slots**: 8 Car + 4 Motorcycle).
* **Slots** (`admin/slots.php`): Add or edit individual slots. Slot naming convention:
  - `B1-C01`…`B1-C10` — Car slots, Basement B1
  - `B1-M01`…`B1-M05` — Motorcycle slots, Basement B1
  - `B1-B01`…`B1-B05` — Bicycle slots, Basement B1
  - `B2-C01`…`B2-C08` — Car slots, Basement B2
  - `B2-M01`…`B2-M04` — Motorcycle slots, Basement B2
  > Total: **32 parking slots** | Status: `Available`, `Occupied`, `Maintenance`

### 📝 Step 5: Booking Approvals & Overrides
* **Bookings Overview** (`admin/bookings.php`): View all booking requests across campus.
* **Approve Booking**: Click **Approve** on pending requests to confirm reservation (`admin/approve_booking.php`).
* **Cancel Booking**: Admin can cancel any booking with a specific reason (`admin/cancel_booking.php`).

### 📈 Step 6: Reports & Data Analytics (`admin/reports.php` & `reports/`)
* Generate comprehensive analytics:
  - **Daily Report** (`reports/daily.php`): Entries, exits, and occupancy on a selected date.
  - **Monthly Report** (`reports/monthly.php`): Month-over-month utilization trends.
  - **Usage & Peak Hours** (`reports/usage.php`): Peak parking duration and slot load.
  - **Student vs Faculty Breakdown** (`reports/student.php` & `reports/faculty.php`).
* **Export**: Download report datasets directly as **Excel / CSV** or formatted **PDF** files.

---

## 🔄 End-to-End Parking System Lifecycle (সম্পূর্ণ প্রক্রিয়া)

```mermaid
sequenceDiagram
    autonumber
    actor User as Student / Faculty
    actor Admin as Admin
    actor Gate as Security Officer
    participant System as System Database

    User->>System: Register Vehicle (Registration No, Category)
    User->>System: Select Date/Time & Pick Available Slot (AJAX)
    System-->>User: Booking Created (Status: Pending)
    
    Admin->>System: Review Pending Booking & Approve
    System-->>Admin: Status updated to "Approved"
    
    Note over User,Gate: Vehicle arrives at Campus Gate
    Gate->>System: Search Registration No. & Click Check-In
    System-->>Gate: Booking: "Checked In" | Slot: "Occupied"
    
    Note over User,Gate: Vehicle exits Campus Gate
    Gate->>System: Search Checked-In Vehicle & Click Check-Out
    System-->>Gate: Booking: "Completed" | Slot: "Available"
```

---

## 🔑 Demo Login Credentials Summary (ডেমাে লগইন তথ্য)

| Role (রোল) | Name (নাম) | Email (ইমেইল) | Password (পাসওয়ার্ড) |
| :--- | :--- | :--- | :--- |
| **Admin** | System Administrator | `admin@ewubd.edu` | `Password@123` |
| **Student** | Rahim Ahmed | `rahim@student.ewubd.edu` | `Password@123` |
| **Faculty** | Dr. Fatima Rahman | `fatima@ewubd.edu` | `Password@123` |
| **Security** | Kamal Hossain | `security@ewubd.edu` | `Password@123` |

---
*Documented for East West University Smart Parking Management System.*
