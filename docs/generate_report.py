import docx
from docx.shared import Pt, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH

def create_report():
    doc = docx.Document()
    
    # --- Cover Page ---
    # Title
    title = doc.add_heading('CSE302: Database Systems (Section No.)\n[Semester Year]', level=1)
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    
    doc.add_paragraph()
    
    # Project Report
    report_heading = doc.add_heading('Project Report', level=2)
    report_heading.alignment = WD_ALIGN_PARAGRAPH.CENTER
    
    doc.add_paragraph()
    
    # Project Title
    app_title = doc.add_paragraph()
    app_title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    app_title_run = app_title.add_run('EWU Smart Parking Management System')
    app_title_run.font.size = Pt(16)
    app_title_run.bold = True
    
    # URL
    url_p = doc.add_paragraph()
    url_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    url_run = url_p.add_run('https://github.com/kkamranhhasan/EWU-Smart-Parking-Management-System')
    url_run.font.size = Pt(12)
    
    doc.add_paragraph('\nSubmitted by:')
    
    # Student Table
    table = doc.add_table(rows=5, cols=3)
    table.style = 'Table Grid'
    hdr_cells = table.rows[0].cells
    hdr_cells[0].text = 'Student ID'
    hdr_cells[1].text = 'Student Name'
    hdr_cells[2].text = 'Contribution Percentage'
    
    warning = doc.add_paragraph('\nThe difference between maximum and minimum contribution among the students must be at least 10%. Otherwise, penalty will be given to every member of the team. Remove this line when you prepare the report.')
    warning.runs[0].font.color.rgb = RGBColor(255, 0, 0)
    warning.runs[0].italic = True
    
    doc.add_page_break()
    
    # --- 1. Project Description ---
    doc.add_heading('1. Project Description', level=1)
    doc.add_paragraph(
        "The EWU Smart Parking Management System is a comprehensive web-based solution designed to streamline the parking process for students, faculty, and administrative staff at East West University. "
        "It simulates a real-world parking environment where users can pre-book parking slots, and security personnel can manage entry and exit logs dynamically."
    )
    doc.add_paragraph(
        "The primary purpose of the system is to ensure optimal utilization of parking spaces, eliminate manual record-keeping, and enforce structured parking rules. "
        "The system handles data related to users (students, faculty, security), vehicles, parking slots across multiple floors, real-time booking status, and automated fine calculation for late exits."
    )
    
    # --- 2. Key Features ---
    doc.add_heading('2. Key Features', level=1)
    features = [
        "Role-based Access Control: Segregated dashboards for Admin, Student, Faculty, and Security roles.",
        "Vehicle Management: Users can register their vehicles (Car, Motorcycle, Bicycle) and Admins can approve them.",
        "Real-time Slot Booking: Students and Faculty can view available slots, book parking spaces for specific time slots, and manage reservations.",
        "Security Entry/Exit Control: Security personnel can scan/log vehicle entry and exits, ensuring vehicles only enter during their booked times.",
        "Automated Fine Calculation: The system automatically computes fines (e.g., 20 TK per hour) if a vehicle exits past its designated booking end time.",
        "Dynamic Reporting: Admins can generate usage reports, revenue reports, and export data as PDF or Excel."
    ]
    for feature in features:
        doc.add_paragraph(feature, style='List Bullet')
        
    # --- 3. Database Design ---
    doc.add_heading('3. Database Design', level=1)
    
    doc.add_heading('3.1 E-R Model', level=2)
    try:
        doc.add_picture('er_diagram.png', width=Inches(6.0))
    except Exception as e:
        doc.add_paragraph(f'[Could not load ER diagram image: {e}]')
    
    doc.add_heading('3.2 Relational Data Model', level=2)
    doc.add_paragraph('The relational schema for the system is as follows:')
    schema = [
        "users (user_id PK, ewu_id, full_name, email, phone, password, role, status, remember_token, last_login, created_at, updated_at)",
        "vehicle_categories (category_id PK, category_name, description, status, created_at)",
        "parking_floors (floor_id PK, floor_name, floor_level, total_slots, description, status, created_at)",
        "parking_slots (slot_id PK, floor_id FK, slot_number, slot_type, status, created_at, updated_at)",
        "vehicles (vehicle_id PK, user_id FK, category_id FK, registration_number, brand, model, colour, registration_date, status, created_at, updated_at)",
        "bookings (booking_id PK, user_id FK, vehicle_id FK, slot_id FK, booking_date, start_time, end_time, booking_status, notes, approved_by FK, approved_at, cancelled_at, cancel_reason, created_at, updated_at)",
        "entry_exit_logs (log_id PK, booking_id FK, checked_by FK, entry_time, exit_time, remarks, created_at)",
        "parking_history (history_id PK, booking_id FK, user_id FK, vehicle_id FK, slot_id FK, action, action_by FK, action_time, details)"
    ]
    for table_schema in schema:
        doc.add_paragraph(table_schema, style='List Bullet')
        
    # --- 4. Tools & Technologies Used ---
    doc.add_heading('4. Tools & Technologies Used', level=1)
    doc.add_paragraph("Database Management System (DBMS): MySQL")
    doc.add_paragraph("Backend Language: PHP (Vanilla PHP with PDO for database interaction)")
    doc.add_paragraph("Frontend Technologies: HTML5, CSS3, JavaScript, Bootstrap 5, FontAwesome")
    doc.add_paragraph("Development Environment: XAMPP, VS Code (or Cursor)")
    doc.add_paragraph("Operating System: MacOS / Windows")
    
    # --- 5. Role Assignment ---
    doc.add_heading('5. Role Assignment', level=1)
    roles = {
        "Admin": "Has full access to the system. Can manage users, approve vehicles, define floors/slots, view all bookings, and generate comprehensive system reports.",
        "Student": "Can register vehicles, book parking slots, view their booking history, and cancel active bookings.",
        "Faculty": "Similar privileges to Students, with the ability to book parking slots, manage their vehicles, and view parking history.",
        "Security": "Responsible for on-ground operations. Can verify bookings, log vehicle entries, process vehicle exits, and collect automatically calculated fines for late exits."
    }
    for role, desc in roles.items():
        doc.add_paragraph(f"• {role}: {desc}")
        
    # --- 6. GUI Screenshot ---
    doc.add_heading('6. GUI Screenshot', level=1)
    doc.add_paragraph('[Please insert screenshots of the user interface here, such as the Dashboard, Booking Page, and Security Exit window, and add descriptive captions for each.]')
    
    # --- 7. Conclusion ---
    doc.add_heading('7. Conclusion', level=1)
    doc.add_paragraph("The project successfully simulates a functional smart parking management system, automating the traditionally manual processes of booking and tracking vehicles. During development, complex challenges were addressed, such as implementing accurate time-based restrictions for vehicle entry and exit, and automating the calculation of late fines.")
    doc.add_paragraph("Future improvements could include the integration of IoT devices (like automated boom barriers and RFID scanners) to make the physical entry/exit completely touchless, and adding a payment gateway for online fine collection.")
    
    # --- 8. References ---
    doc.add_heading('8. References', level=1)
    doc.add_paragraph("1. PHP Documentation: https://www.php.net/docs.php", style='List Bullet')
    doc.add_paragraph("2. MySQL Documentation: https://dev.mysql.com/doc/", style='List Bullet')
    doc.add_paragraph("3. Bootstrap 5 Documentation: https://getbootstrap.com/docs/5.0/getting-started/introduction/", style='List Bullet')
    
    doc.save('Project_Report_Template.docx')

if __name__ == "__main__":
    create_report()
