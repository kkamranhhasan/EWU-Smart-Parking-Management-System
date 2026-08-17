import os
import docx
from docx.shared import Pt, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

def add_code_block(doc, code_text):
    """Add a styled code block paragraph."""
    p = doc.add_paragraph()
    p.style = doc.styles['Normal']
    run = p.add_run(code_text)
    run.font.name = 'Courier New'
    run.font.size = Pt(9)
    # Light grey background via shading
    pPr = p._p.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), 'F2F2F2')
    pPr.append(shd)
    return p

def add_table_with_data(doc, headers, rows):
    """Add a formatted table with header row and data rows."""
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = 'Table Grid'
    # Header row
    hdr = table.rows[0]
    for i, h in enumerate(headers):
        cell = hdr.cells[i]
        cell.text = h
        cell.paragraphs[0].runs[0].bold = True
        cell.paragraphs[0].runs[0].font.size = Pt(9)
        # Blue header background
        tc = cell._tc
        tcPr = tc.get_or_add_tcPr()
        shd = OxmlElement('w:shd')
        shd.set(qn('w:val'), 'clear')
        shd.set(qn('w:color'), 'auto')
        shd.set(qn('w:fill'), 'D9E1F2')
        tcPr.append(shd)
    # Data rows
    for r_idx, row_data in enumerate(rows):
        row = table.rows[r_idx + 1]
        for c_idx, val in enumerate(row_data):
            cell = row.cells[c_idx]
            cell.text = val
            cell.paragraphs[0].runs[0].font.size = Pt(9)
    return table

def create_report():
    doc = docx.Document()

    # Set default font
    style = doc.styles['Normal']
    style.font.name = 'Calibri'
    style.font.size = Pt(11)

    # ─────────────── COVER PAGE ───────────────
    uni = doc.add_heading('East West University', level=1)
    uni.alignment = WD_ALIGN_PARAGRAPH.CENTER

    course = doc.add_paragraph()
    course.alignment = WD_ALIGN_PARAGRAPH.CENTER
    course_run = course.add_run('CSE302: Database Systems\nSection: 10\nSemester: 2026')
    course_run.font.size = Pt(13)

    doc.add_paragraph()

    report_heading = doc.add_heading('Project Report', level=2)
    report_heading.alignment = WD_ALIGN_PARAGRAPH.CENTER

    app_title = doc.add_paragraph()
    app_title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    app_title_run = app_title.add_run('EWU Smart Parking Management System')
    app_title_run.font.size = Pt(18)
    app_title_run.bold = True

    url_p = doc.add_paragraph()
    url_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    url_run = url_p.add_run('Project link: https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System')
    url_run.font.size = Pt(11)

    doc.add_paragraph()
    sub_to = doc.add_paragraph()
    sub_to_run = sub_to.add_run('Submitted To:\nAntu Chowdhury\nLecturer\nDepartment of CSE')
    sub_to_run.bold = True

    doc.add_paragraph('Submitted by:')

    # Student Table
    student_data = [
        ['2022-2-60-077', 'Kamran Hasan', '40'],
        ['2024-3-60-107', 'Zuairah mamun', '30'],
        ['2024-3-60-161', 'Awishi sinha', '30'],
    ]
    student_table = doc.add_table(rows=1 + len(student_data), cols=3)
    student_table.style = 'Table Grid'
    hdr_cells = student_table.rows[0].cells
    for i, h in enumerate(['Student ID', 'Student Name', 'Contribution Percentage']):
        hdr_cells[i].text = h
        hdr_cells[i].paragraphs[0].runs[0].bold = True

    for r_idx, row_data in enumerate(student_data):
        row = student_table.rows[r_idx + 1]
        for c_idx, val in enumerate(row_data):
            cell = row.cells[c_idx]
            cell.text = val

    doc.add_page_break()

    # ─────────────── 1. PROJECT DESCRIPTION ───────────────
    doc.add_heading('1. Project Description', level=1)
    doc.add_paragraph(
        'The EWU Smart Parking Management System is a web-based parking management platform '
        'designed to automate and streamline parking operations at East West University. '
        'The system simulates a real-world university parking environment where students, '
        'faculty members, administrators, and security personnel interact with a centralized database.'
    )
    doc.add_paragraph(
        'The main purpose of the system is to improve parking-space utilization, reduce manual '
        'record keeping, manage vehicle registrations, control parking-slot reservations, and '
        'maintain accurate records of vehicle entry and exit.'
    )
    doc.add_paragraph(
        'The system maintains information about users, registered vehicles, vehicle categories, '
        'parking floors, parking slots, bookings, entry and exit activities, and parking history.'
    )
    doc.add_paragraph('The system follows the complete parking workflow:')

    workflow = doc.add_paragraph()
    workflow_run = workflow.add_run(
        'Vehicle Registration → Admin Approval → Slot Availability Check → Parking Booking '
        '→ Vehicle Entry → Vehicle Exit → Booking Completion → Parking History'
    )
    workflow_run.bold = True

    doc.add_paragraph(
        'The database, named ewu_parking_management, acts as the central component of the '
        'application and maintains the data required for all major parking operations.'
    )

    # ─────────────── 2. KEY FEATURES ───────────────
    doc.add_heading('2. Key Features', level=1)

    doc.add_heading('Admin Features', level=3)
    admin_features = [
        'Manage all registered users.',
        'Manage student, faculty, and security accounts.',
        'Review registered vehicles.',
        'Approve or reject vehicle registrations.',
        'Define and manage parking floors.',
        'Create and manage individual parking slots.',
        'Monitor active and ongoing bookings.',
        'View parking usage information.',
        'Monitor parking-related activities and history.',
        'View system-level parking and revenue information.',
    ]
    for f in admin_features:
        doc.add_paragraph(f, style='List Bullet')

    doc.add_heading('Student and Faculty Features', level=3)
    student_features = [
        'Register vehicles with the system.',
        'Submit vehicle information for administrator approval.',
        'View the approval status of registered vehicles.',
        'Check available parking slots.',
        'View available slots according to vehicle category.',
        'Book an available parking slot for a specific date and time.',
        'View active bookings.',
        'View previous parking activities and history.',
    ]
    for f in student_features:
        doc.add_paragraph(f, style='List Bullet')

    doc.add_heading('Security Features', level=3)
    security_features = [
        'Verify vehicle reservations at the parking gate.',
        'Record vehicle entry.',
        'Record vehicle exit.',
        'Verify active bookings.',
        'Monitor the physical status of parking slots.',
        'Record remarks related to entry and exit.',
        'Support automated late-exit fine processing.',
    ]
    for f in security_features:
        doc.add_paragraph(f, style='List Bullet')

    doc.add_heading('Parking Management Features', level=3)
    parking_features = [
        'Maintain multiple parking floors.',
        'Maintain individual parking slots.',
        'Track slot status such as Available, Reserved, and Occupied.',
        'Prevent double booking through database updates.',
        'Maintain complete booking history.',
        'Maintain entry and exit logs.',
        'Automatically release slots after vehicle exit.',
    ]
    for f in parking_features:
        doc.add_paragraph(f, style='List Bullet')

    # ─────────────── 3. DATABASE DESIGN ───────────────
    doc.add_heading('3. Database Design', level=1)
    doc.add_paragraph(
        'The database is designed to represent the major entities and relationships involved '
        'in university parking management. The database contains eight primary tables:'
    )
    tables_list = [
        'users', 'vehicle_categories', 'vehicles', 'parking_floors',
        'parking_slots', 'bookings', 'entry_exit_logs', 'parking_history'
    ]
    for t in tables_list:
        doc.add_paragraph(t, style='List Number')

    doc.add_paragraph(
        'The database follows a relational design where primary keys uniquely identify records '
        'and foreign keys establish relationships between related entities.'
    )

    # 3.1 ER Model
    doc.add_heading('3.1 E-R Model', level=2)
    doc.add_paragraph(
        'The Entity-Relationship model represents the structure of the EWU Smart Parking '
        'Management System. The main entities are: Users, Vehicle Categories, Vehicles, '
        'Parking Floors, Parking Slots, Bookings, Entry/Exit Logs, and Parking History.'
    )

    doc.add_heading('Main Relationships', level=3)
    relationships = [
        ('Users → Vehicles', 'A user can register one or more vehicles, while each vehicle belongs to a particular user.'),
        ('Vehicle Categories → Vehicles', 'Each vehicle belongs to a vehicle category such as Car, Motorcycle, or Bicycle.'),
        ('Parking Floors → Parking Slots', 'A parking floor contains multiple individual parking slots. Each slot belongs to a specific floor.'),
        ('Users → Bookings', 'A user can create multiple parking bookings.'),
        ('Vehicles → Bookings', 'A registered vehicle can be associated with parking bookings.'),
        ('Parking Slots → Bookings', 'A parking slot can be reserved through a booking.'),
        ('Bookings → Entry/Exit Logs', 'A booking can have corresponding physical entry and exit information recorded by security personnel.'),
        ('Bookings → Parking History', 'Booking-related activities are stored in the parking history table for auditing and tracking purposes.'),
    ]
    for rel, desc in relationships:
        p = doc.add_paragraph(style='List Bullet')
        p.add_run(rel + ': ').bold = True
        p.add_run(desc)

    doc.add_heading('ER Diagram', level=3)
    try:
        doc.add_picture('er_diagram.png', width=Inches(6.2))
        caption = doc.add_paragraph('Figure 1: Entity-Relationship Diagram of the EWU Smart Parking Management System')
        caption.alignment = WD_ALIGN_PARAGRAPH.CENTER
        caption.runs[0].italic = True
        caption.runs[0].font.size = Pt(10)
    except Exception as e:
        doc.add_paragraph(f'[Could not load ER diagram image: {e}]')

    # 3.2 Relational Data Model
    doc.add_heading('3.2 Relational Data Model', level=2)
    doc.add_paragraph('The ER model is converted into relational tables as follows.')

    # Schema Diagram
    try:
        if os.path.exists('schema_diagram.png'):
            doc.add_picture('schema_diagram.png', width=Inches(6.2))
        elif os.path.exists('schema_diagram.jpg'):
            doc.add_picture('schema_diagram.jpg', width=Inches(6.2))
        schema_cap = doc.add_paragraph('Figure 2: Relational Schema Diagram of the EWU Smart Parking Management System')
        schema_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
        schema_cap.runs[0].italic = True
        schema_cap.runs[0].font.size = Pt(10)
    except Exception as e:
        doc.add_paragraph(f'[Could not load schema diagram image: {e}]')
    doc.add_paragraph()

    doc.add_heading('3.2.1 Users', level=3)
    doc.add_paragraph(
        'Table Name: users\n'
        'Stores information about system users — administrators, students, faculty, and security personnel.\n'
        'Primary Key: user_id'
    )
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['user_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['ewu_id', 'VARCHAR(20) UNIQUE', 'University ID'],
            ['full_name', 'VARCHAR(100)', 'Display name'],
            ['email', 'VARCHAR(120) UNIQUE', 'Login email'],
            ['phone', 'VARCHAR(20) NULL', 'Contact number'],
            ['password', 'VARCHAR(255)', 'bcrypt hash'],
            ['role', 'ENUM', 'Admin, Student, Faculty, Security'],
            ['status', 'ENUM', 'Active, Inactive'],
            ['remember_token', 'VARCHAR(64) NULL', 'Remember-me token'],
            ['last_login', 'DATETIME NULL', 'Last successful login'],
            ['created_at', 'TIMESTAMP', 'Row created'],
            ['updated_at', 'TIMESTAMP', 'Auto-updated'],
        ]
    )
    doc.add_paragraph()

    # vehicle_categories table
    doc.add_heading('3.2.2 Vehicle Categories', level=3)
    doc.add_paragraph('Table Name: vehicle_categories\nDefines vehicle categories (Car, Motorcycle, Bicycle).\nPrimary Key: category_id')
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['category_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['category_name', 'VARCHAR(50) UNIQUE', 'Category label'],
            ['description', 'VARCHAR(255) NULL', 'Optional description'],
            ['status', 'ENUM', 'Active, Inactive'],
            ['created_at', 'TIMESTAMP', 'Row created'],
        ]
    )
    doc.add_paragraph()

    # vehicles table
    doc.add_heading('3.2.3 Vehicles', level=3)
    doc.add_paragraph(
        'Table Name: vehicles\nStores vehicles registered by students and faculty. '
        'A new vehicle gets Inactive status until approved by Admin.\nPrimary Key: vehicle_id'
    )
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['vehicle_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['user_id', 'INT UNSIGNED FK', 'Owner (→ users)'],
            ['category_id', 'INT UNSIGNED FK', 'Category (→ vehicle_categories)'],
            ['registration_number', 'VARCHAR(30) UNIQUE', 'Plate / registration'],
            ['brand', 'VARCHAR(50) NULL', 'Manufacturer'],
            ['model', 'VARCHAR(50) NULL', 'Model name'],
            ['colour', 'VARCHAR(30) NULL', 'Colour'],
            ['registration_date', 'DATE NULL', 'Registration date'],
            ['status', 'ENUM', 'Active, Inactive'],
            ['created_at', 'TIMESTAMP', 'Row created'],
            ['updated_at', 'TIMESTAMP', 'Auto-updated'],
        ]
    )
    doc.add_paragraph()

    # parking_floors table
    doc.add_heading('3.2.4 Parking Floors', level=3)
    doc.add_paragraph('Table Name: parking_floors\nRepresents floors/levels of the parking facility.\nPrimary Key: floor_id')
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['floor_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['floor_name', 'VARCHAR(50) UNIQUE', 'e.g. Basement B1'],
            ['floor_level', 'INT', 'Sort order'],
            ['total_slots', 'INT UNSIGNED', 'Cached slot count'],
            ['description', 'VARCHAR(255) NULL', 'Notes'],
            ['status', 'ENUM', 'Active, Inactive'],
            ['created_at', 'TIMESTAMP', 'Row created'],
        ]
    )
    doc.add_paragraph()

    # parking_slots table
    doc.add_heading('3.2.5 Parking Slots', level=3)
    doc.add_paragraph('Table Name: parking_slots\nStores individual parking spaces on different floors.\nPrimary Key: slot_id')
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['slot_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['floor_id', 'INT UNSIGNED FK', 'Parent floor (→ parking_floors)'],
            ['slot_number', 'VARCHAR(20)', 'Unique per floor'],
            ['slot_type', 'ENUM', 'Car, Motorcycle, Bicycle, Reserved, VIP'],
            ['status', 'ENUM', 'Available, Occupied, Reserved, Maintenance'],
            ['created_at', 'TIMESTAMP', 'Row created'],
            ['updated_at', 'TIMESTAMP', 'Auto-updated'],
        ]
    )
    doc.add_paragraph()

    # bookings table
    doc.add_heading('3.2.6 Bookings', level=3)
    doc.add_paragraph(
        'Table Name: bookings\nThe central transaction table connecting a user, vehicle, and slot to a date/time range.\n'
        'Booking Lifecycle: Pending → Approved → Checked In → Completed (or Cancelled)\n'
        'Primary Key: booking_id'
    )
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['booking_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['user_id', 'INT UNSIGNED FK', 'Booker (→ users)'],
            ['vehicle_id', 'INT UNSIGNED FK', 'Vehicle (→ vehicles)'],
            ['slot_id', 'INT UNSIGNED FK', 'Assigned slot (→ parking_slots)'],
            ['booking_date', 'DATE', 'Parking date'],
            ['start_time', 'TIME', 'Window start'],
            ['end_time', 'TIME', 'Window end'],
            ['booking_status', 'ENUM', 'Pending, Approved, Checked In, Completed, Cancelled'],
            ['notes', 'TEXT NULL', 'User/admin notes'],
            ['approved_by', 'INT UNSIGNED FK NULL', 'Approving admin (→ users)'],
            ['approved_at', 'DATETIME NULL', 'Approval timestamp'],
            ['cancelled_at', 'DATETIME NULL', 'Cancellation timestamp'],
            ['cancel_reason', 'VARCHAR(255) NULL', 'Reason'],
            ['created_at', 'TIMESTAMP', 'Row created'],
            ['updated_at', 'TIMESTAMP', 'Auto-updated'],
        ]
    )
    doc.add_paragraph()

    # entry_exit_logs table
    doc.add_heading('3.2.7 Entry Exit Logs', level=3)
    doc.add_paragraph('Table Name: entry_exit_logs\nRecords physical vehicle entry and exit at the parking gate.\nPrimary Key: log_id')
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['log_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['booking_id', 'INT UNSIGNED FK', 'Related booking (→ bookings)'],
            ['checked_by', 'INT UNSIGNED FK', 'Security officer (→ users)'],
            ['entry_time', 'DATETIME NULL', 'Campus entry'],
            ['exit_time', 'DATETIME NULL', 'Campus exit'],
            ['remarks', 'VARCHAR(255) NULL', 'Gate remarks'],
            ['created_at', 'TIMESTAMP', 'Row created'],
        ]
    )
    doc.add_paragraph()

    # parking_history table
    doc.add_heading('3.2.8 Parking History', level=3)
    doc.add_paragraph('Table Name: parking_history\nAudit trail of all parking-related activities.\nPrimary Key: history_id')
    add_table_with_data(doc,
        ['Column', 'Type', 'Notes'],
        [
            ['history_id', 'INT UNSIGNED PK AI', 'Primary key'],
            ['booking_id', 'INT UNSIGNED FK', 'Related booking (→ bookings)'],
            ['user_id', 'INT UNSIGNED FK', 'Booking owner (→ users)'],
            ['vehicle_id', 'INT UNSIGNED FK', 'Vehicle (→ vehicles)'],
            ['slot_id', 'INT UNSIGNED FK', 'Slot (→ parking_slots)'],
            ['action', 'ENUM', 'Booked, Approved, Cancelled, Entered, Exited, Completed'],
            ['action_by', 'INT UNSIGNED FK NULL', 'Actor (→ users)'],
            ['action_time', 'DATETIME', 'When action occurred'],
            ['details', 'VARCHAR(255) NULL', 'Free-text detail'],
        ]
    )
    doc.add_paragraph()

    # 3.3 SQL Queries
    doc.add_heading('3.3 Core SQL Query Operations', level=2)
    doc.add_paragraph('This section describes how each major feature of the system executes SQL queries against the database.')

    # 3.3.1 Vehicle Registration
    doc.add_heading('3.3.1 Vehicle Registration', level=3)
    doc.add_paragraph(
        'When a student or faculty member registers a vehicle, the system inserts a new record into the '
        'vehicles table. The vehicle initially receives the Inactive status and remains pending until an '
        'administrator reviews it.'
    )
    add_code_block(doc,
        "INSERT INTO vehicles\n"
        "(user_id, category_id, registration_number, brand, model,\n"
        " colour, registration_date, status, created_at, updated_at)\n"
        "VALUES\n"
        "(?, ?, ?, ?, ?, ?, ?, 'Inactive', NOW(), NOW());"
    )
    doc.add_paragraph()

    # 3.3.2 Admin Vehicle Approval
    doc.add_heading('3.3.2 Admin Vehicle Approval', level=3)
    doc.add_paragraph(
        'When the administrator approves a registered vehicle, the system changes its status to Active, '
        'allowing the vehicle to participate in parking operations.'
    )
    add_code_block(doc,
        "UPDATE vehicles\n"
        "SET status = 'Active',\n"
        "    updated_at = NOW()\n"
        "WHERE vehicle_id = ?;"
    )
    doc.add_paragraph()

    # 3.3.3 Slot Availability
    doc.add_heading('3.3.3 Checking Parking Slot Availability', level=3)
    doc.add_paragraph(
        'Before making a booking, the system retrieves available parking slots for a specific vehicle category '
        'and ensures only slots on active floors are shown.'
    )
    add_code_block(doc,
        "SELECT s.slot_id,\n"
        "       s.slot_number,\n"
        "       f.floor_name\n"
        "FROM parking_slots s\n"
        "JOIN parking_floors f\n"
        "ON s.floor_id = f.floor_id\n"
        "WHERE s.status = 'Available'\n"
        "AND s.slot_type = ?\n"
        "AND f.status = 'Active';"
    )
    doc.add_paragraph()

    # 3.3.4 Slot Booking
    doc.add_heading('3.3.4 Slot Booking Process', level=3)
    doc.add_paragraph('Creating a booking is a multi-step database operation to maintain data integrity.')

    doc.add_paragraph('Step 1: Create Booking Record')
    add_code_block(doc,
        "INSERT INTO bookings\n"
        "(user_id, vehicle_id, slot_id, booking_date,\n"
        " start_time, end_time, booking_status, created_at)\n"
        "VALUES\n"
        "(?, ?, ?, ?, ?, ?, 'Pending', NOW());"
    )
    doc.add_paragraph('Step 2: Reserve the Parking Slot')
    add_code_block(doc,
        "UPDATE parking_slots\n"
        "SET status = 'Reserved'\n"
        "WHERE slot_id = ?;"
    )
    doc.add_paragraph('Step 3: Record the Booking in Parking History')
    add_code_block(doc,
        "INSERT INTO parking_history\n"
        "(booking_id, user_id, vehicle_id, slot_id,\n"
        " action, action_time)\n"
        "VALUES\n"
        "(?, ?, ?, ?, 'Booked', NOW());"
    )
    doc.add_paragraph()

    # 3.3.5 Vehicle Entry
    doc.add_heading('3.3.5 Vehicle Entry', level=3)
    doc.add_paragraph('When a reserved vehicle arrives at the gate, security logs the entry. The slot changes from Reserved to Occupied.')

    doc.add_paragraph('Step 1: Create Entry Log')
    add_code_block(doc,
        "INSERT INTO entry_exit_logs\n"
        "(booking_id, checked_by, entry_time, remarks, created_at)\n"
        "VALUES\n"
        "(?, ?, NOW(), ?, NOW());"
    )
    doc.add_paragraph('Step 2: Update Booking Status to Checked In')
    add_code_block(doc,
        "UPDATE bookings\n"
        "SET booking_status = 'Checked In',\n"
        "    updated_at = NOW()\n"
        "WHERE booking_id = ?;"
    )
    doc.add_paragraph('Step 3: Update Slot to Occupied')
    add_code_block(doc,
        "UPDATE parking_slots\n"
        "SET status = 'Occupied'\n"
        "WHERE slot_id = ?;"
    )
    doc.add_paragraph()

    # 3.3.6 Vehicle Exit
    doc.add_heading('3.3.6 Vehicle Exit and Fine Processing', level=3)
    doc.add_paragraph(
        'When a vehicle leaves, the exit time is recorded and the booking is completed. '
        'The system compares the actual exit time with the booking end_time to determine '
        'whether a late-exit fine should be applied.'
    )
    doc.add_paragraph('Step 1: Record Exit Time')
    add_code_block(doc,
        "UPDATE entry_exit_logs\n"
        "SET exit_time = NOW()\n"
        "WHERE booking_id = ?;"
    )
    doc.add_paragraph('Step 2: Complete the Booking')
    add_code_block(doc,
        "UPDATE bookings\n"
        "SET booking_status = 'Completed',\n"
        "    updated_at = NOW()\n"
        "WHERE booking_id = ?;"
    )
    doc.add_paragraph('Step 3: Free the Parking Slot')
    add_code_block(doc,
        "UPDATE parking_slots\n"
        "SET status = 'Available'\n"
        "WHERE slot_id = ?;"
    )

    # ─────────────── 4. TOOLS & TECHNOLOGIES ───────────────
    doc.add_heading('4. Tools & Technologies Used', level=1)
    add_table_with_data(doc,
        ['Category', 'Technology'],
        [
            ['Database', 'MySQL — Relational Database Management System'],
            ['Query Language', 'SQL (Structured Query Language)'],
            ['Backend', 'PHP (Vanilla PHP with PDO for database interaction)'],
            ['Frontend', 'HTML5, CSS3, JavaScript, Bootstrap 5, FontAwesome'],
            ['Development Environment', 'XAMPP (Apache + MySQL), VS Code / Cursor'],
            ['Database Design', "Entity-Relationship (ER) Diagram — Chen's Notation"],
            ['Operating System', 'MacOS / Windows'],
        ]
    )

    # ─────────────── 5. ROLE ASSIGNMENT ───────────────
    doc.add_heading('5. Role Assignment', level=1)

    doc.add_heading('5.1 Admin', level=2)
    doc.add_paragraph('The Admin has full access to the system. Responsibilities include:')
    for item in ['Managing users', 'Approving and rejecting vehicles', 'Managing parking floors',
                 'Managing parking slots', 'Monitoring bookings', 'Viewing usage and revenue information']:
        doc.add_paragraph(item, style='List Bullet')

    doc.add_heading('5.2 Student', level=2)
    doc.add_paragraph('Students can:')
    for item in ['Register vehicles', 'View vehicle approval status', 'Check parking-slot availability',
                 'Book available parking slots', 'View active bookings', 'View personal parking history']:
        doc.add_paragraph(item, style='List Bullet')

    doc.add_heading('5.3 Faculty', level=2)
    doc.add_paragraph('Faculty members have similar parking-management functionality to students. They can:')
    for item in ['Register vehicles', 'Submit vehicles for approval', 'Check available parking slots',
                 'Make parking reservations', 'View active bookings', 'View parking history']:
        doc.add_paragraph(item, style='List Bullet')

    doc.add_heading('5.4 Security', level=2)
    doc.add_paragraph('Security personnel are responsible for physical parking-gate operations. They can:')
    for item in ['Verify active reservations', 'Record vehicle entry', 'Record vehicle exit',
                 'Update parking status', 'Add remarks to entry/exit records']:
        doc.add_paragraph(item, style='List Bullet')

    # ─────────────── 6. GUI SCREENSHOTS ───────────────
    doc.add_heading('6. GUI Screenshots', level=1)
    screenshots = [
        ('Figure 2: Login Page', 'The login interface allows authorized users to access the system according to their assigned roles.'),
        ('Figure 3: Admin Dashboard', 'The Admin Dashboard provides an overview of users, vehicles, parking floors, slots, bookings, and system activities.'),
        ('Figure 4: Vehicle Registration', 'This interface allows students and faculty members to submit their vehicle information for approval.'),
        ('Figure 5: Parking Slot Availability', 'Displays available parking slots and allows users to select a slot according to vehicle type.'),
        ('Figure 6: Parking Booking', 'Allows users to select a parking slot and specify the desired booking date and time.'),
        ('Figure 7: Security Entry/Exit Interface', 'Security personnel use this interface to verify reservations and record vehicle entry and exit.'),
    ]
    for fig_title, fig_desc in screenshots:
        doc.add_heading(fig_title, level=3)
        doc.add_paragraph('[Insert Screenshot Here]').italic = True
        doc.add_paragraph(fig_desc)

    # ─────────────── 7. CONCLUSION ───────────────
    doc.add_heading('7. Conclusion', level=1)
    doc.add_paragraph(
        'The EWU Smart Parking Management System provides a structured database-driven solution for managing '
        'parking facilities at East West University. The project demonstrates how database systems can model '
        'a real-world parking environment and manage the complete lifecycle of parking activities — from vehicle '
        'registration and administrator approval to parking reservation, vehicle entry, exit, and historical record keeping.'
    )
    doc.add_paragraph(
        'The relational database design maintains consistency between users, vehicles, parking slots, bookings, '
        'and entry/exit records, while reducing manual record keeping and providing a more organized method for '
        'monitoring parking resources.'
    )
    doc.add_paragraph('Future improvements may include:')
    future = [
        'Real-time parking-slot monitoring',
        'QR-code-based vehicle verification',
        'Automatic license-plate recognition',
        'Online payment integration',
        'Mobile application support',
        'Advanced parking analytics and revenue reports',
        'Automated notification systems',
    ]
    for f in future:
        doc.add_paragraph(f, style='List Bullet')

    # ─────────────── 8. REFERENCES ───────────────
    doc.add_heading('8. References', level=1)
    refs = [
        'East West University — CSE302: Database Systems course materials.',
        'MySQL Documentation — https://dev.mysql.com/doc/',
        'PHP Documentation — https://www.php.net/docs.php',
        'Bootstrap 5 Documentation — https://getbootstrap.com/docs/5.0/',
        'Entity-Relationship modelling and relational database design materials.',
        'Project source code — https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System',
    ]
    for i, ref in enumerate(refs, 1):
        doc.add_paragraph(f'{i}. {ref}', style='List Bullet')

    doc.save('Project_Report_Template.docx')
    print('Report saved: Project_Report_Template.docx')

if __name__ == '__main__':
    create_report()
