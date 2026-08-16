# ER Diagram (Mermaid Format)

You can copy and paste the code below into [Mermaid Live Editor](https://mermaid.live/) to view or export the diagram as an image (PNG/SVG) and put it in your DOCX report.

```mermaid
erDiagram
    USERS ||--o{ VEHICLES : "owns"
    USERS ||--o{ BOOKINGS : "makes"
    USERS ||--o{ ENTRY_EXIT_LOGS : "checks (Security)"
    
    VEHICLES ||--o{ BOOKINGS : "used in"
    
    FLOORS ||--o{ SLOTS : "contains"
    
    SLOTS ||--o{ BOOKINGS : "reserved for"
    
    BOOKINGS ||--o| ENTRY_EXIT_LOGS : "has"

    USERS {
        int user_id PK
        varchar ewu_id
        varchar name
        varchar email
        varchar password
        enum role "admin, student, faculty, security"
        enum status
        timestamp created_at
    }

    VEHICLES {
        int vehicle_id PK
        int user_id FK
        varchar license_plate
        enum vehicle_type "Car, Motorcycle, Bicycle"
        boolean is_approved
        timestamp created_at
    }

    FLOORS {
        int floor_id PK
        varchar floor_name
        int floor_level
        int total_slots
        timestamp created_at
    }

    SLOTS {
        int slot_id PK
        int floor_id FK
        varchar slot_number
        enum vehicle_type
        enum status
        timestamp created_at
    }

    BOOKINGS {
        int booking_id PK
        int user_id FK
        int vehicle_id FK
        int slot_id FK
        date booking_date
        time start_time
        time end_time
        enum status
        decimal fine_amount
        timestamp created_at
    }

    ENTRY_EXIT_LOGS {
        int log_id PK
        int booking_id FK
        int checked_by FK
        datetime entry_time
        datetime exit_time
        decimal fine_amount
        text remarks
    }
```
