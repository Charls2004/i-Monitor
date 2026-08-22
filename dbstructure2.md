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
| is_active            | BOOLEAN      | Admin Assignment  | Default: true                  |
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
| vehicle_type         | ENUM         | Vehicle Registration Form | motorcycle/four_wheels/floater/machinery |
| classification_model | VARCHAR(255) | Vehicle Registration Form | Model/type of vehicle          |
| assigned_to          | VARCHAR(255) | Vehicle Registration Form | Person/unit assignment         |
| specifications       | TEXT         | Vehicle Registration Form | Detailed specs (optional)      |
| status               | ENUM         | Vehicle Update Form       | serviceable/unserviceable      |
| color                | VARCHAR(255) | Vehicle Registration Form | Vehicle color                  |
| specific_vehicle_type| VARCHAR(255) | Vehicle Registration Form | More specific type             |
| remarks              | TEXT         | Vehicle Registration Form | Additional notes               |
| chassis_number       | VARCHAR(255) | Vehicle Registration Form | Vehicle chassis number         |
| fuel_type            | VARCHAR(255) | Vehicle Registration Form | Type of fuel                   |
| tank_capacity        | DECIMAL(8,2) | Vehicle Registration Form | Tank capacity                  |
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
| service_provider | VARCHAR(255)  | Maintenance Form          | Provider of maintenance          |
| is_done          | BOOLEAN       | Status Update Form        | Mark complete                    |
| is_paid          | BOOLEAN       | Payment Form              | Mark as paid                     |
| status           | VARCHAR(255)  | Status Update Form        | Current status                   |
| archived_at      | TIMESTAMP     | System                    | Soft delete / Archive timestamp  |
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

## 11. **fuel_records**

Fuel consumption and expense records for vehicles.

| Column          | Type          | Input Source          | Notes                       |
| --------------- | ------------- | --------------------- | --------------------------- |
| fuel_record_id  | INT           | AUTO                  | Primary key                 |
| user_id         | INT           | System/User Input     | User logging the record     |
| vehicle_id      | INT           | Fuel Form Dropdown    | Related vehicle             |
| record_year     | SMALLINT      | Fuel Form Input       | Year of record              |
| record_month    | TINYINT       | Fuel Form Input       | Month of record             |
| transaction_date| DATE          | Fuel Form Input       | Date of transaction         |
| liters          | DECIMAL(10,2) | Fuel Form Input       | Fuel quantity               |
| expense_amount  | DECIMAL(12,2) | Fuel Form Input       | Cost of fuel                |
| notes           | TEXT          | Fuel Form Input       | Additional notes            |
| is_archived     | BOOLEAN       | System                | Soft delete flag            |
| approval_status | VARCHAR(255)  | System / Approver     | default: pending            |
| approval_feedback| TEXT         | Approver              | Reason for reject/changes   |
| approved_by     | INT           | System (User)         | Admin who approved          |
| created_at      | TIMESTAMP     | System                | Auto-timestamp              |
| updated_at      | TIMESTAMP     | System                | Auto-timestamp              |

**Relationships (Many-to-One):**

- fuel_records → users (user_id) [CASCADE DELETE]
- fuel_records → vehicles (vehicle_id) [CASCADE DELETE]

---

## 12. **fuel_staff_assets**

Staff and their assigned fuel assets/vehicles (Pivot Table).

| Column                | Type      | Input Source          | Notes                           |
| --------------------- | --------- | --------------------- | ------------------------------- |
| fuel_staff_asset_id   | INT       | AUTO                  | Primary key                     |
| user_id               | INT       | System/Assignment     | Staff member                    |
| vehicle_id            | INT       | System/Assignment     | Assigned vehicle                |
| assigned_by_user_id   | INT       | System/Assignment     | Admin who made assignment       |
| created_at            | TIMESTAMP | System                | Auto-timestamp                  |
| updated_at            | TIMESTAMP | System                | Auto-timestamp                  |

**Relationships (Many-to-One):**

- fuel_staff_assets → users (user_id) [CASCADE DELETE]
- fuel_staff_assets → vehicles (vehicle_id) [CASCADE DELETE]
- fuel_staff_assets → users (assigned_by_user_id) [SET NULL]

---

## 13. **fuel_documents**

Documents specifically for fuel records (receipts, slips, etc.).

| Column             | Type         | Input Source          | Notes                           |
| ------------------ | ------------ | --------------------- | ------------------------------- |
| fuel_document_id   | INT          | AUTO                  | Primary key                     |
| user_id            | INT          | System/Upload         | User uploading doc              |
| vehicle_id         | INT          | Document Form Dropdown| Related vehicle                 |
| fuel_record_id     | INT          | System Link           | Related fuel record (optional)  |
| document_type      | VARCHAR(255) | File Upload System    | Type of doc (receipt, etc)      |
| file_path          | VARCHAR(255) | File Upload System    | Path to doc                     |
| original_filename  | VARCHAR(255) | File Upload System    | Original file name              |
| created_at         | TIMESTAMP    | System                | Auto-timestamp                  |
| updated_at         | TIMESTAMP    | System                | Auto-timestamp                  |

**Relationships (Many-to-One):**

- fuel_documents → users (user_id) [CASCADE DELETE]
- fuel_documents → vehicles (vehicle_id) [CASCADE DELETE]
- fuel_documents → fuel_records (fuel_record_id) [NULL ON DELETE]

---

## 14. **fuel_receipts**

Receipt details linked to a fuel record.

| Column             | Type          | Input Source          | Notes                           |
| ------------------ | ------------- | --------------------- | ------------------------------- |
| fuel_receipt_id    | INT           | AUTO                  | Primary key                     |
| fuel_record_id     | INT           | System Link           | Related fuel record (Unique)    |
| receipt_reference  | VARCHAR(255)  | Receipt Form Input    | Receipt reference number        |
| receipt_date       | DATE          | Receipt Form Input    | Date on the receipt             |
| amount             | DECIMAL(10,2) | Receipt Form Input    | Receipt amount                  |
| liters             | DECIMAL(8,2)  | Receipt Form Input    | Fuel quantity                   |
| remarks            | TEXT          | Receipt Form Input    | Additional notes                |
| created_at         | TIMESTAMP     | System                | Auto-timestamp                  |
| updated_at         | TIMESTAMP     | System                | Auto-timestamp                  |

**Relationships (One-to-One):**

- fuel_receipts → fuel_records (fuel_record_id) [CASCADE DELETE]

---

## 15. **fuel_withdrawal_slips**

Fuel withdrawal slip details.

| Column                  | Type         | Input Source          | Notes                               |
| ----------------------- | ------------ | --------------------- | ----------------------------------- |
| fuel_withdrawal_slip_id | INT          | AUTO                  | Primary key                         |
| fuel_record_id          | INT          | System Link           | Related fuel record (Nullable)      |
| slip_number             | VARCHAR(255) | Slip Form Input       | Withdrawal slip number              |
| date                    | DATE         | Slip Form Input       | Date of slip                        |
| charged_to              | VARCHAR(255) | Slip Form Input       | Office charged (e.g., M.O.)         |
| driver_name             | VARCHAR(255) | Slip Form Input       | Driver name                         |
| plate_number            | VARCHAR(255) | Slip Form Input       | Vehicle plate number                |
| approved_by             | VARCHAR(255) | Slip Form Input       | Name of approver                    |
| issued_by               | VARCHAR(255) | Slip Form Input       | Staff who issued the slip           |
| quantity                | DECIMAL(8,2) | Slip Form Input       | Quantity                            |
| unit                    | VARCHAR(255) | Slip Form Input       | Default: 'Liters'                   |
| particulars             | VARCHAR(255) | Slip Form Input       | Default: 'XCS'                      |
| purpose                 | TEXT         | Slip Form Input       | Purpose of withdrawal               |
| is_archived             | BOOLEAN      | System                | Soft delete flag                    |
| status                  | VARCHAR(255) | System/Workflow       | Default: 'pending'                  |
| user_id                 | INT          | System                | Creator of the slip (Nullable)      |
| created_at              | TIMESTAMP    | System                | Auto-timestamp                      |
| updated_at              | TIMESTAMP    | System                | Auto-timestamp                      |

**Relationships (Many-to-One):**

- fuel_withdrawal_slips → fuel_records (fuel_record_id) [CASCADE DELETE]
- fuel_withdrawal_slips → users (user_id) [SET NULL]

---

## 16. **fuel_trip_tickets**

Trip ticket details for fuel tracking.

| Column              | Type          | Input Source          | Notes                               |
| ------------------- | ------------- | --------------------- | ----------------------------------- |
| fuel_trip_ticket_id | INT           | AUTO                  | Primary key                         |
| fuel_record_id      | INT           | System Link           | Related fuel record (Unique)        |
| driver_name         | VARCHAR(255)  | Ticket Form Input     | Driver name                         |
| government_car      | VARCHAR(255)  | Ticket Form Input     | Government car identifier           |
| plate_number        | VARCHAR(255)  | Ticket Form Input     | Vehicle plate number                |
| authorized_passenger| VARCHAR(255)  | Ticket Form Input     | Authorized passenger name           |
| places_visited      | TEXT          | Ticket Form Input     | Places visited                      |
| purpose             | TEXT          | Ticket Form Input     | Trip purpose                        |
| time_departure_office| TIME         | Ticket Form Input     | Departure time from office          |
| issued_by_office    | VARCHAR(255)  | Ticket Form Input     | Office that issued ticket           |
| time_departure_from | TIME          | Ticket Form Input     | Departure time from destination     |
| time_arrival_office | TIME          | Ticket Form Input     | Arrival time at office              |
| approx_distance     | TIME          | Ticket Form Input     | Approximate time/distance           |
| distance_unit       | VARCHAR(255)  | Ticket Form Input     | Default: 'Kilometers'               |
| gas_balance_a       | DECIMAL(8,2)  | Ticket Form Input     | Balance in tank                     |
| gas_issued_b        | DECIMAL(8,2)  | Ticket Form Input     | Gas issued                          |
| gas_purchased_c     | DECIMAL(8,2)  | Ticket Form Input     | Gas purchased                       |
| gas_used_d          | DECIMAL(8,2)  | Ticket Form Input     | Gas used                            |
| gas_ending_e        | DECIMAL(8,2)  | Ticket Form Input     | Ending balance                      |
| gear_oil            | DECIMAL(8,2)  | Ticket Form Input     | Gear oil used                       |
| lube_oil            | DECIMAL(8,2)  | Ticket Form Input     | Lube oil used                       |
| grease              | DECIMAL(8,2)  | Ticket Form Input     | Grease used                         |
| speedo_begin        | DECIMAL(10,2) | Ticket Form Input     | Speedometer beginning               |
| speedo_end          | DECIMAL(10,2) | Ticket Form Input     | Speedometer end                     |
| speedo_distance     | DECIMAL(10,2) | Ticket Form Input     | Distance computed                   |
| remarks             | TEXT          | Ticket Form Input     | Additional notes                    |
| created_at          | TIMESTAMP     | System                | Auto-timestamp                      |
| updated_at          | TIMESTAMP     | System                | Auto-timestamp                      |

**Relationships (One-to-One):**

- fuel_trip_tickets → fuel_records (fuel_record_id) [CASCADE DELETE]

---

## Entity-Relationship Diagram (Crow's Foot Notation)

The following diagram illustrates the database structure and the vice-versa (two-way) relationships between tables using Crow's Foot notation.

```mermaid
erDiagram
    users ||--o{ activity_logs : "one-to-many"
    users ||--o{ notifications : "one-to-many"
    users ||--o{ sessions : "one-to-many"
    users ||--o{ maintenances : "one-to-many"
    users ||--o{ fuel_records : "one-to-many"
    users ||--o{ fuel_staff_assets : "one-to-many"
    users ||--o{ fuel_documents : "one-to-many"
    users ||--o{ fuel_withdrawal_slips : "one-to-many"
    
    vehicles ||--o{ registrations : "one-to-many"
    vehicles ||--o{ insurances : "one-to-many"
    vehicles ||--o{ maintenances : "one-to-many"
    vehicles ||--o{ documents : "one-to-many"
    vehicles ||--o{ expenses : "one-to-many"
    vehicles ||--o{ notifications : "one-to-many"
    vehicles ||--o{ fuel_records : "one-to-many"
    vehicles ||--o{ fuel_staff_assets : "one-to-many"
    vehicles ||--o{ fuel_documents : "one-to-many"

    maintenances ||--o{ maintenance_parts : "one-to-many"
    maintenances ||--o{ documents : "one-to-many"

    fuel_records ||--o{ fuel_documents : "one-to-many"
    fuel_records ||--o| fuel_receipts : "one-to-one"
    fuel_records ||--o| fuel_trip_tickets : "one-to-one"
    fuel_records ||--o{ fuel_withdrawal_slips : "one-to-many"
```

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
| fuel_records      | Fuel Entry Form           | Any User/Fleet Mgr   | Multiple times        |
| fuel_withdrawal_slips | Withdrawal Slip Form  | Staff/Admin          | Multiple times        |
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
| fuel_records      | Fuel History         | High (50-200/month)     |
| fuel_withdrawal_slips | Fuel Withdrawals | High (50-200/month)     |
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

2026-07-28
System tracks all user inputs and auto-generated system data
