# Entity-Relationship (ER) Diagrams — EWU Smart Parking Management System

This document contains both **Crow's Foot Notation** and **Chen's Notation** ER representations for the **`ewu_parking_management`** database.

---

## 1. Crow's Foot Relational ER Diagram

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

    users {
        int user_id PK
        varchar ewu_id
        varchar full_name
        varchar email
        varchar phone
        varchar password
        enum role "Admin, Student, Faculty, Security"
        enum status "Active, Inactive, Pending, Rejected"
        varchar remember_token
        datetime last_login
        timestamp created_at
        timestamp updated_at
    }

    vehicle_categories {
        int category_id PK
        varchar category_name
        varchar description
        enum status "Active, Inactive"
        timestamp created_at
    }

    parking_floors {
        int floor_id PK
        varchar floor_name
        int floor_level
        int total_slots
        varchar description
        enum status "Active, Inactive"
        timestamp created_at
    }

    parking_slots {
        int slot_id PK
        int floor_id FK
        varchar slot_number
        enum slot_type "Car, Motorcycle, Bicycle, VIP, etc."
        enum status "Available, Occupied, Reserved, Maintenance"
        timestamp created_at
        timestamp updated_at
    }

    vehicles {
        int vehicle_id PK
        int user_id FK
        int category_id FK
        varchar registration_number
        varchar brand
        varchar model
        varchar colour
        date registration_date
        enum status "Active, Inactive"
        timestamp created_at
        timestamp updated_at
    }

    bookings {
        int booking_id PK
        int user_id FK
        int vehicle_id FK
        int slot_id FK
        date booking_date
        time start_time
        time end_time
        enum booking_status "Pending, Approved, Checked In, Completed, Cancelled"
        text notes
        int approved_by FK
        datetime approved_at
        datetime cancelled_at
        varchar cancel_reason
        timestamp created_at
        timestamp updated_at
    }

    entry_exit_logs {
        int log_id PK
        int booking_id FK
        int checked_by FK
        datetime entry_time
        datetime exit_time
        varchar remarks
        timestamp created_at
    }

    parking_history {
        int history_id PK
        int booking_id FK
        int user_id FK
        int vehicle_id FK
        int slot_id FK
        enum action "Booked, Approved, Cancelled, Entered, Exited, Completed"
        int action_by FK
        datetime action_time
        varchar details
    }
```

---

## 2. Chen's ER Diagram Notation (Flowchart Style)

```mermaid
flowchart TD
    %% Styling to mimic Chen's Notation
    classDef entity fill:#d4edda,stroke:#28a745,stroke-width:2px,color:black,font-weight:bold;
    classDef relation fill:#cce5ff,stroke:#007bff,stroke-width:2px,color:black,shape:diamond;
    classDef attribute fill:#f8d7da,stroke:#dc3545,stroke-width:1px,color:black,shape:stadium;
    classDef pk fill:#f8d7da,stroke:#dc3545,stroke-width:2px,color:black,shape:stadium,text-decoration:underline;

    %% ---------------- ENTITIES ----------------
    U[Users]:::entity
    V[Vehicles]:::entity
    VC[Vehicle Categories]:::entity
    PF[Parking Floors]:::entity
    PS[Parking Slots]:::entity
    B[Bookings]:::entity
    EEL[Entry Exit Logs]:::entity
    PH[Parking History]:::entity

    %% -------------- RELATIONSHIPS --------------
    U_V{owns}:::relation
    U_B{makes/approves}:::relation
    U_EEL{checks}:::relation
    U_PH{performs}:::relation
    VC_V{categorizes}:::relation
    PF_PS{contains}:::relation
    PS_B{reserved for}:::relation
    PS_PH{recorded in}:::relation
    V_B{used in}:::relation
    V_PH{recorded in}:::relation
    B_EEL{has}:::relation
    B_PH{tracked in}:::relation

    %% -------- CONNECT ENTITIES & RELATIONS --------
    U ---|1| U_V ---|N| V
    U ---|1| U_B ---|N| B
    U ---|1| U_EEL ---|N| EEL
    U ---|1| U_PH ---|N| PH
    
    VC ---|1| VC_V ---|N| V
    
    PF ---|1| PF_PS ---|N| PS
    
    PS ---|1| PS_B ---|N| B
    PS ---|1| PS_PH ---|N| PH
    
    V ---|1| V_B ---|N| B
    V ---|1| V_PH ---|N| PH
    
    B ---|1| B_EEL ---|1| EEL
    B ---|1| B_PH ---|N| PH

    %% -------------- ATTRIBUTES --------------

    %% Users Attributes
    U_id([<u>user_id</u>]):::pk --- U
    U_ewu([ewu_id]):::attribute --- U
    U_name([full_name]):::attribute --- U
    U_email([email]):::attribute --- U
    U_phone([phone]):::attribute --- U
    U_pass([password]):::attribute --- U
    U_role([role]):::attribute --- U
    U_stat([status]):::attribute --- U
    U_token([remember_token]):::attribute --- U
    U_ll([last_login]):::attribute --- U
    U_ca([created_at]):::attribute --- U
    U_ua([updated_at]):::attribute --- U

    %% Vehicles Attributes
    V_id([<u>vehicle_id</u>]):::pk --- V
    V_uid([user_id FK]):::attribute --- V
    V_cid([category_id FK]):::attribute --- V
    V_reg([registration_number]):::attribute --- V
    V_brand([brand]):::attribute --- V
    V_model([model]):::attribute --- V
    V_color([colour]):::attribute --- V
    V_rdate([registration_date]):::attribute --- V
    V_stat([status]):::attribute --- V
    V_ca([created_at]):::attribute --- V
    V_ua([updated_at]):::attribute --- V

    %% Bookings Attributes
    B_id([<u>booking_id</u>]):::pk --- B
    B_uid([user_id FK]):::attribute --- B
    B_vid([vehicle_id FK]):::attribute --- B
    B_sid([slot_id FK]):::attribute --- B
    B_date([booking_date]):::attribute --- B
    B_stime([start_time]):::attribute --- B
    B_etime([end_time]):::attribute --- B
    B_stat([booking_status]):::attribute --- B
    B_notes([notes]):::attribute --- B
    B_ab([approved_by FK]):::attribute --- B
    B_aa([approved_at]):::attribute --- B
    B_canca([cancelled_at]):::attribute --- B
    B_cancr([cancel_reason]):::attribute --- B
    B_ca([created_at]):::attribute --- B
    B_ua([updated_at]):::attribute --- B

    %% Parking Floors Attributes
    PF_id([<u>floor_id</u>]):::pk --- PF
    PF_name([floor_name]):::attribute --- PF
    PF_lvl([floor_level]):::attribute --- PF
    PF_ts([total_slots]):::attribute --- PF
    PF_desc([description]):::attribute --- PF
    PF_stat([status]):::attribute --- PF
    PF_ca([created_at]):::attribute --- PF

    %% Parking Slots Attributes
    PS_id([<u>slot_id</u>]):::pk --- PS
    PS_fid([floor_id FK]):::attribute --- PS
    PS_num([slot_number]):::attribute --- PS
    PS_type([slot_type]):::attribute --- PS
    PS_stat([status]):::attribute --- PS
    PS_ca([created_at]):::attribute --- PS
    PS_ua([updated_at]):::attribute --- PS

    %% Vehicle Categories Attributes
    VC_id([<u>category_id</u>]):::pk --- VC
    VC_name([category_name]):::attribute --- VC
    VC_desc([description]):::attribute --- VC
    VC_stat([status]):::attribute --- VC
    VC_ca([created_at]):::attribute --- VC

    %% Entry Exit Logs Attributes
    EEL_id([<u>log_id</u>]):::pk --- EEL
    EEL_bid([booking_id FK]):::attribute --- EEL
    EEL_cb([checked_by FK]):::attribute --- EEL
    EEL_entry([entry_time]):::attribute --- EEL
    EEL_exit([exit_time]):::attribute --- EEL
    EEL_rem([remarks]):::attribute --- EEL
    EEL_ca([created_at]):::attribute --- EEL

    %% Parking History Attributes
    PH_id([<u>history_id</u>]):::pk --- PH
    PH_bid([booking_id FK]):::attribute --- PH
    PH_uid([user_id FK]):::attribute --- PH
    PH_vid([vehicle_id FK]):::attribute --- PH
    PH_sid([slot_id FK]):::attribute --- PH
    PH_act([action]):::attribute --- PH
    PH_ab([action_by FK]):::attribute --- PH
    PH_at([action_time]):::attribute --- PH
    PH_det([details]):::attribute --- PH
```
