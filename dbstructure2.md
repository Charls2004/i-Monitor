# i-Monitor Data Collection Database Structure

## All User-Input & System-Collected Data Tables

---

## 1. **users**

User account data collected during registration/setup.

| Column               | Type         | Input Source      | Notes                          |
| -------------------- | ------------ | ----------------- | ------------------------------ |
| user_id              | INT          | AUTO              | Primary key                    |
| name                 | VARCHAR(255) | User Registration | User full name                 |
| email                | VARCHAR(255) | User Registration | Unique email                   |
| email_verified_at    | TIMESTAMP    | System            | Auto-set on email verification |
| password             | VARCHAR(255) | User Registration | Encrypted password             |
| role                 | VARCHAR(255) | Admin Assignment  | Default: 'staff1'              |
| must_change_password | BOOLEAN      | Admin Assignment  | Force password change flag     |
| previous_password    | VARCHAR(255) | System            | Stores old password on reset   |
| temporary_password_expires_at | TIMESTAMP | System      | Temp password expiration time  |
| remember_token       | VARCHAR(100) | System            | Auto-generated token           |
| created_at           | TIMESTAMP    | System            | Auto-timestamp                 |
| updated_at           | TIMESTAMP    | System            | Auto-timestamp                 |

**Data Input Methods:**

- Admin creates user accounts
- User self-registration (if enabled)
- Email verification link clicked
- Admin assigns roles

**Relationships (One-to-Many):**

- users → activity_logs (user_id)
- users → notifications (user_id)
- users → sessions (user_id)
- users → maintenances (requested_by)

---

## 2. **vehicles**

Vehicle data collected during vehicle registration/input.

| Column               | Type         | Input Source              | Notes                          |
| -------------------- | ------------ | ------------------------- | ------------------------------ |
| vehicle_id           | INT          | AUTO                      | Primary key                    |
| plate_number         | VARCHAR(255) | Vehicle Registration Form | Unique vehicle plate           |
| vehicle_type         | ENUM         | Vehicle Registration Form | motorcycle/four_wheels/floater |
| classification_model | VARCHAR(255) | Vehicle Registration Form | Model/type of vehicle          |
| assigned_to          | VARCHAR(255) | Vehicle Registration Form | Person/unit assignment         |
| specifications       | TEXT         | Vehicle Registration Form | Detailed specs (optional)      |
| status               | ENUM         | Vehicle Update Form       | serviceable/unserviceable      |
| qr_code_path         | VARCHAR(255) | System (Auto-generation)  | QR code generated              |
| image_path           | VARCHAR(255) | Vehicle Upload Form       | Vehicle photo upload           |
| created_at           | TIMESTAMP    | System                    | Auto-timestamp                 |
| updated_at           | TIMESTAMP    | System                    | Auto-timestamp                 |

**Data Input Methods:**

- Vehicle Registration Form (plate, type, model, assigned_to)
- Vehicle Specifications Form (optional detailed specs)
- Vehicle Status Updates (serviceable/unserviceable)
- Vehicle Photo Upload
- QR Code Auto-generation

**Relationships (One-to-Many):**

- vehicles → registrations (vehicle_id) [CASCADE DELETE]
- vehicles → insurances (vehicle_id) [CASCADE DELETE]
- vehicles → maintenances (vehicle_id) [CASCADE DELETE]
- vehicles → documents (vehicle_id) [CASCADE DELETE]
- vehicles → expenses (vehicle_id) [NULL ON DELETE]
- vehicles → notifications (vehicle_id) [CASCADE DELETE]

---

## 3. **registrations**

Vehicle official registration data (OR/CR numbers).

| Column          | Type          | Input Source               | Notes                              |
| --------------- | ------------- | -------------------------- | ---------------------------------- |
| registration_id | INT           | AUTO                       | Primary key                        |
| vehicle_id      | INT           | Registration Form Dropdown | Selected vehicle                   |
| or_number       | VARCHAR(255)  | Registration Input Form    | Official Receipt number            |
| cr_number       | VARCHAR(255)  | Registration Input Form    | Certificate of Registration number |
| issue_date      | DATE          | Registration Input Form    | Date registered                    |
| expiry_date     | DATE          | Registration Input Form    | Expiry date                        |
| amount          | DECIMAL(12,2) | Registration Input Form    | Registration cost                  |
| created_at      | TIMESTAMP     | System                     | Auto-timestamp                     |
| updated_at      | TIMESTAMP     | System                     | Auto-timestamp                     |

**Data Input Methods:**

- Registration Input Form:
    - Select Vehicle (dropdown)
    - Enter OR Number
    - Enter CR Number
    - Set Issue Date (date picker)
    - Set Expiry Date (date picker)
    - Enter Amount

**Triggers:**

- Auto-notification 30 days before expiry
- Expiry alert system

**Relationships (Many-to-One):**

- registrations → vehicles (vehicle_id) [CASCADE DELETE]

---

## 4. **insurances**

Vehicle insurance policy data.

| Column        | Type          | Input Source            | Notes                  |
| ------------- | ------------- | ----------------------- | ---------------------- |
| insurance_id  | INT           | AUTO                    | Primary key            |
| vehicle_id    | INT           | Insurance Form Dropdown | Selected vehicle       |
| provider      | VARCHAR(255)  | Insurance Input Form    | Insurance company name |
| policy_number | VARCHAR(255)  | Insurance Input Form    | Policy number          |
| issue_date    | DATE          | Insurance Input Form    | Policy issue date      |
| expiry_date   | DATE          | Insurance Input Form    | Policy expiry date     |
| amount        | DECIMAL(12,2) | Insurance Input Form    | Premium amount         |
| created_at    | TIMESTAMP     | System                  | Auto-timestamp         |
| updated_at    | TIMESTAMP     | System                  | Auto-timestamp         |

**Data Input Methods:**

- Insurance Input Form:
    - Select Vehicle (dropdown)
    - Enter Provider Name
    - Enter Policy Number
    - Set Issue Date (date picker)
    - Set Expiry Date (date picker)
    - Enter Premium Amount

**Triggers:**

- Auto-notification 30 days before expiry
- Expiry alert system

**Relationships (Many-to-One):**

- insurances → vehicles (vehicle_id) [CASCADE DELETE]

---

## 5. **maintenances**

Vehicle maintenance records and service history.

| Column           | Type          | Input Source              | Notes                            |
| ---------------- | ------------- | ------------------------- | -------------------------------- |
| maintenance_id   | INT           | AUTO                      | Primary key                      |
| vehicle_id       | INT           | Maintenance Form Dropdown | Selected vehicle                 |
| requested_by     | INT           | System or Manual Input    | User who requested maintenance   |
| description      | TEXT          | Maintenance Request Form  | Detailed maintenance description |
| total_cost       | DECIMAL(12,2) | System Calculation        | Auto-calculated from parts       |
| maintenance_date | DATE          | Maintenance Form          | Date of maintenance              |
| is_done          | BOOLEAN       | Status Update Form        | Mark complete                    |
| is_paid          | BOOLEAN       | Payment Form              | Mark as paid                     |
| created_at       | TIMESTAMP     | System                    | Auto-timestamp                   |
| updated_at       | TIMESTAMP     | System                    | Auto-timestamp                   |

**Data Input Methods:**

- Maintenance Request Form:
    - Select Vehicle (dropdown)
    - Enter Description (text area)
    - Set Maintenance Date (date picker)
    - Add Parts (see maintenance_parts)
- Status Update Form:
    - Mark as Done (checkbox)
    - Mark as Paid (checkbox)

**Auto-Calculations:**

- total_cost = SUM(maintenance_parts.cost \* quantity)

**Relationships (Many-to-One):**

- maintenances → vehicles (vehicle_id) [CASCADE DELETE]
- maintenances → users (requested_by) [NULL ON DELETE]

**Relationships (One-to-Many):**

- maintenances → maintenance_parts (maintenance_id) [CASCADE DELETE]
- maintenances → documents (maintenance_id) [CASCADE DELETE]

---

## 6. **maintenance_parts**

Parts/items used in maintenance work.

| Column         | Type          | Input Source     | Notes                     |
| -------------- | ------------- | ---------------- | ------------------------- |
| part_id        | INT           | AUTO             | Primary key               |
| maintenance_id | INT           | Parts Form Link  | Parent maintenance record |
| part_name      | VARCHAR(255)  | Parts Entry Form | Name of part used         |
| quantity       | INT           | Parts Entry Form | Quantity used             |
| cost           | DECIMAL(12,2) | Parts Entry Form | Cost per part             |
| created_at     | TIMESTAMP     | System           | Auto-timestamp            |
| updated_at     | TIMESTAMP     | System           | Auto-timestamp            |

**Data Input Methods:**

- Parts Entry Form (repeatable):
    - Enter Part Name
    - Enter Quantity
    - Enter Cost Per Unit
    - Add Multiple Parts (+ button)

**Auto-Calculations:**

- Item Total = quantity × cost
- Rolled up to maintenance.total_cost

**Relationships (Many-to-One):**

- maintenance_parts → maintenances (maintenance_id) [CASCADE DELETE]

---

## 7. **documents**

Uploaded documents for vehicles or maintenance.

| Column         | Type         | Input Source         | Notes                         |
| -------------- | ------------ | -------------------- | ----------------------------- |
| document_id    | INT          | AUTO                 | Primary key                   |
| maintenance_id | INT          | Document Upload Form | Optional: link to maintenance |
| vehicle_id     | INT          | Document Upload Form | Optional: link to vehicle     |
| document_type  | VARCHAR(255) | Document Upload Form | Type of document              |
| file_path      | VARCHAR(255) | File Upload System   | Path to uploaded file         |
| created_at     | TIMESTAMP    | System               | Auto-timestamp                |
| updated_at     | TIMESTAMP    | System               | Auto-timestamp                |

**Data Input Methods:**

- Document Upload Form:
    - Select Document Type (dropdown)
    - Link to Vehicle (optional, dropdown)
    - Link to Maintenance (optional, dropdown)
    - Upload File (file picker)

**Document Types:**

- Receipt/Invoice
- Maintenance Report
- Insurance Document
- Registration Document
- Inspection Report
- Photo

**Relationships (Many-to-One):**

- documents → vehicles (vehicle_id) [CASCADE DELETE]
- documents → maintenances (maintenance_id) [CASCADE DELETE]

---

## 8. **expenses**

General vehicle-related expenses.

| Column       | Type          | Input Source          | Notes                       |
| ------------ | ------------- | --------------------- | --------------------------- |
| expense_id   | INT           | AUTO                  | Primary key                 |
| vehicle_id   | INT           | Expense Form Dropdown | Optional: link to vehicle   |
| category     | VARCHAR(255)  | Expense Form Input    | Expense category            |
| amount       | DECIMAL(12,2) | Expense Form Input    | Expense amount              |
| expense_date | DATE          | Expense Form          | Date of expense             |
| remarks      | TEXT          | Expense Form          | Additional notes (optional) |
| created_at   | TIMESTAMP     | System                | Auto-timestamp              |
| updated_at   | TIMESTAMP     | System                | Auto-timestamp              |

**Data Input Methods:**

- Expense Entry Form:
    - Select Vehicle (optional, dropdown)
    - Enter Category (text/dropdown)
    - Enter Amount (decimal input)
    - Set Expense Date (date picker)
    - Enter Remarks (text area, optional)

**Expense Categories:**

- Fuel
- Toll/Parking
- Repairs
- Cleaning
- Registration
- Insurance
- Other

**Relationships (Many-to-One):**

- expenses → vehicles (vehicle_id) [NULL ON DELETE]

---

## 9. **notifications**

System-generated alerts and notifications.

| Column          | Type         | Input Source          | Notes                       |
| --------------- | ------------ | --------------------- | --------------------------- |
| notification_id | INT          | AUTO                  | Primary key                 |
| user_id         | INT          | System Auto-trigger   | User receiving notification |
| vehicle_id      | INT          | System Auto-trigger   | Related vehicle (if any)    |
| title           | VARCHAR(255) | System Template       | Notification title          |
| message         | TEXT         | System Template       | Notification message        |
| expiry_type     | VARCHAR(255) | System Auto-detect    | registration/insurance      |
| due_date        | DATE         | System Auto-detect    | Expiry due date             |
| is_read         | BOOLEAN      | User Action (Click)   | Mark as read                |
| sent_at         | DATETIME     | System Auto-timestamp | When sent                   |
| created_at      | TIMESTAMP    | System                | Auto-timestamp              |
| updated_at      | TIMESTAMP    | System                | Auto-timestamp              |

**Auto-Generation Triggers:**

- 30 days before registration expiry
- 30 days before insurance expiry
- Maintenance completion
- Document upload confirmation
- User role assignment

**User Actions:**

- Click notification → is_read = true

**Relationships (Many-to-One):**

- notifications → users (user_id) [NULL ON DELETE]
- notifications → vehicles (vehicle_id) [CASCADE DELETE]

---

## 10. **activity_logs**

System audit trail of all data modifications.

| Column      | Type         | Input Source         | Notes                |
| ----------- | ------------ | -------------------- | -------------------- |
| activity_id | INT          | AUTO                 | Primary key          |
| user_id     | INT          | System Auto-capture  | Who performed action |
| action      | VARCHAR(255) | System Auto-detect   | Action type          |
| description | TEXT         | System Auto-generate | Action details       |
| created_at  | TIMESTAMP    | System               | Auto-timestamp       |
| updated_at  | TIMESTAMP    | System               | Auto-timestamp       |

**Auto-Logged Actions:**

- User Login/Logout
- CREATE_VEHICLE / UPDATE_VEHICLE / DELETE_VEHICLE
- CREATE_REGISTRATION / UPDATE_REGISTRATION
- CREATE_INSURANCE / UPDATE_INSURANCE
- CREATE_MAINTENANCE / UPDATE_MAINTENANCE / MARK_MAINTENANCE_DONE
- CREATE_MAINTENANCE_PART / UPDATE_MAINTENANCE_PART
- CREATE_EXPENSE / UPDATE_EXPENSE
- UPLOAD_DOCUMENT / DELETE_DOCUMENT
- CREATE_USER / UPDATE_USER / DELETE_USER
- ASSIGN_ROLE
- CHANGE_PASSWORD

**Relationships (Many-to-One):**

- activity_logs → users (user_id) [NULL ON DELETE]

---

## Data Collection Flow Diagram

````
┌─────────────────────────────────────────────────────────────┐
│                    ADMIN / USER INPUT                       │
└─────────────────────────────────────────────────────────────┘
                           │
        ┌──────────────────┼──────────────────┐
                                                ▼
                        ┌──────────────────────────┐
                        │       PROCESS DONE        │
                        │ (e.g. maintenance done)   │
                        └──────────────┬───────────┘
                                                     │
                        ## Process Completion — Data Flow

                        The following flowchart shows how data travels when a process (for example, marking a maintenance as done) completes.

                        ```mermaid
                        flowchart LR
                            UI[User / Admin Action]
                            Controller[Controller]
                            Service[Service / Business Logic]
                            DBWrite[(Database Write)]
                            Activity[Activity Log]
                            Notify[Notification Queue]
                            Email[Email / Push Notification]
                            Export[Export / Reporting]
                            Documents[Documents Storage]

                            UI --> Controller
                            Controller --> Service
                            Service --> DBWrite
                            DBWrite --> Activity
                            DBWrite --> Notify
                            Notify --> Email
                            DBWrite --> Export
                            Service --> Documents

                            %% Example table targets
                            DBWrite -->|update| Maintenances[maintenances]
                            Activity -->|create| ActivityLogs[activity_logs]
                            Notify -->|create| Notifications[notifications]
                            Documents -->|attach| DocumentsTable[documents]

                            Email -->|user notified| UI
                        ```

                        Notes:

- When a process is marked done, the controller routes the request to business logic (`Service`) which performs validations and orchestrates persistence.
- The main database write updates the relevant table (e.g. `maintenances`) and may also create related rows (`activity_logs`, `notifications`, `documents`).
- Notifications are usually queued and sent asynchronously; the system writes a notification record and dispatches an email/push job.
- Activity logs provide an auditable trail and reference the user who performed the action.

        │                  │                  │
        ▼                  ▼                  ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│    USERS     │  │   VEHICLES   │  │  REGISTRATIONS
│ Registration │  │ Vehicle Form │  │ & INSURANCES
│              │  │              │  │
└──────────────┘  └──────────────┘  └──────────────┘
                        │                   │
                        ├───────────────────┘
                        │
                        ▼
            ┌──────────────────────────┐
            │   MAINTENANCES           │
            │ Maintenance Request Form │
            └──────────────┬───────────┘
                           │
        ┌──────────────────┼──────────────────┐
        │                  │                  │
        ▼                  ▼                  ▼
┌──────────────────┐ ┌──────────────────┐ ┌──────────────┐
│ MAINTENANCE_PARTS│ │   DOCUMENTS      │ │  EXPENSES    │
│ Parts Entry Form │ │ Document Upload  │ │ Expense Form │
└──────────────────┘ └──────────────────┘ └──────────────┘
        │                  │                  │
        └──────────────────┼──────────────────┘
                           │
                           ▼
        ┌──────────────────────────────┐
        │   ACTIVITY_LOGS              │
        │ (All changes auto-logged)    │
        │   NOTIFICATIONS              │
        │ (Auto-generated alerts)      │
        └──────────────────────────────┘
````

---

## Data Input Summary Table

| Table             | Primary Input Method      | Who Inputs           | Frequency             |
| ----------------- | ------------------------- | -------------------- | --------------------- |
| users             | Registration Form         | Admin/User           | One-time per user     |
| vehicles          | Vehicle Registration Form | Fleet Manager        | Once per vehicle      |
| registrations     | Registration Form         | Fleet Manager        | Once per vehicle      |
| insurances        | Insurance Form            | Fleet Manager        | Once per vehicle      |
| maintenances      | Maintenance Request Form  | Technician/User      | Multiple times        |
| maintenance_parts | Parts Entry Form          | Technician           | With each maintenance |
| documents         | Document Upload           | Any User             | Multiple times        |
| expenses          | Expense Entry Form        | Accountant/Fleet Mgr | Multiple times        |
| notifications     | System Auto-generation    | System               | Auto-triggered        |
| activity_logs     | System Auto-logging       | System               | Every action          |

---

## Total Records Collected

| Table             | Data Type            | Growth Rate             |
| ----------------- | -------------------- | ----------------------- |
| users             | User Accounts        | Slow (1-5/month)        |
| vehicles          | Fleet Data           | Slow (1-5/month)        |
| registrations     | Registration Records | Per vehicle             |
| insurances        | Insurance Records    | Per vehicle             |
| maintenances      | Maintenance Records  | Medium (10-50/month)    |
| maintenance_parts | Parts Used           | High (50-200/month)     |
| documents         | Uploaded Files       | Medium (10-50/month)    |
| expenses          | Expense Records      | High (50-200/month)     |
| notifications     | System Alerts        | High (100-500/month)    |
| activity_logs     | Audit Entries        | Very High (1000+/month) |

---

## Data Validation Rules

| Table             | Field             | Validation                |
| ----------------- | ----------------- | ------------------------- |
| vehicles          | plate_number      | UNIQUE, NOT NULL          |
| vehicles          | vehicle_type      | Must be enum value        |
| registrations     | expiry_date       | >= issue_date             |
| insurances        | expiry_date       | >= issue_date             |
| maintenances      | maintenance_date  | Valid date                |
| maintenances      | total_cost        | >= 0, auto-calculated     |
| maintenance_parts | quantity          | > 0                       |
| maintenance_parts | cost              | >= 0                      |
| expenses          | amount            | > 0                       |
| notifications     | unique constraint | Prevents duplicate alerts |

---

## Last Updated

2026-07-13
System tracks all user inputs and auto-generated system data
