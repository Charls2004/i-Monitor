# i-Monitor Data Collection Database Structure

## All User-Input & System-Collected Data Tables

---

## 1. **users**

User account data collected during registration/setup and administration.

| Column                        | Type         | Input Source      | Notes                                                 |
| ----------------------------- | ------------ | ----------------- | ----------------------------------------------------- |
| user_id                       | INT          | AUTO              | Primary key                                           |
| name                          | VARCHAR(255) | User Registration | User full name (stored uppercase)                     |
| email                         | VARCHAR(255) | User Registration | Unique email                                          |
| email_verified_at             | TIMESTAMP    | System            | Auto-set on email verification                        |
| password                      | VARCHAR(255) | User Registration | Encrypted password                                    |
| role                          | VARCHAR(255) | Admin Assignment  | Default: 'staff1' (admin, staff1, staff2, fuel_staff, driver, department_head) |
| department                    | VARCHAR(255) | Admin Assignment  | Department assignment for department heads & drivers  |
| department_id                 | INT          | System Link       | Normalized department reference (Nullable)            |
| secondary_role                | VARCHAR(255) | Admin Assignment  | Dual role support (e.g. 'department_head' for admin)  |
| must_change_password          | BOOLEAN      | Admin Assignment  | Force password change flag                            |
| previous_password             | VARCHAR(255) | System            | Stores old password on reset                          |
| temporary_password_expires_at | TIMESTAMP    | System            | Temp password expiration time                         |
| remember_token                | VARCHAR(100) | System            | Auto-generated token                                  |
| is_active                     | BOOLEAN      | Admin Assignment  | Default: true                                         |
| created_at                    | TIMESTAMP    | System            | Auto-timestamp                                        |
| updated_at                    | TIMESTAMP    | System            | Auto-timestamp                                        |

**Data Input Methods:**

- Admin creates user accounts (Staff & Admin, Department Heads)
- Admin links dual roles (Administrator holding Department Head role)
- Email verification link clicked
- User updates profile name, email, or password in Settings

**Relationships (One-to-Many):**

- users → activity_logs (user_id)
- users → notifications (user_id)
- users → sessions (user_id)
- users → maintenances (requested_by)
- users → driver_vehicle_assignments (user_id)
- users → vehicle_defect_reports (reported_by, created_by, approved_by, declined_by, retracted_by, signed_confirmed_by)
- users → user_agreements (user_id)
- users → fuel_records (user_id)
- users → fuel_staff_assets (user_id)
- users → fuel_documents (user_id)
- users → fuel_withdrawal_slips (user_id, created_by, dept_head_id, declined_by)

---

## 2. **vehicles**

Vehicle data collected during vehicle registration/input.

| Column               | Type         | Input Source              | Notes                                    |
| -------------------- | ------------ | ------------------------- | ---------------------------------------- |
| vehicle_id           | INT          | AUTO                      | Primary key                              |
| file_no              | VARCHAR(255) | Vehicle Registration Form | Unique file number (optional identifier) |
| plate_number         | VARCHAR(255) | Vehicle Registration Form | Unique vehicle plate (nullable for floaters) |
| department           | VARCHAR(255) | Vehicle Form / Assignment | Assigned municipal department/office     |
| vehicle_type         | ENUM         | Vehicle Registration Form | motorcycle/four_wheels/floater/machinery |
| classification_model | VARCHAR(255) | Vehicle Registration Form | Model/type of vehicle                    |
| assigned_to          | VARCHAR(255) | Vehicle Form / Assignment | Legacy assignment label; synchronized from `department` by the 2026-11-19 repair migration |
| specifications       | TEXT         | Vehicle Registration Form | Detailed specs (optional)                |
| status               | ENUM         | Vehicle Update Form       | serviceable/unserviceable                |
| color                | VARCHAR(255) | Vehicle Registration Form | Vehicle color                            |
| specific_vehicle_type| VARCHAR(255) | Vehicle Registration Form | More specific type (e.g. Backhoe)        |
| remarks              | VARCHAR(255) | Vehicle Registration Form | Additional notes                         |
| fuel_service_category| VARCHAR(255) | Vehicle Registration Form | Fuel-service grouping; value comes from the category catalog |
| engine_number        | VARCHAR(255) | Vehicle Registration Form | Engine identifier (nullable)             |
| chassis_number       | VARCHAR(255) | Vehicle Registration Form | Vehicle chassis number                   |
| serial_number        | VARCHAR(255) | Vehicle Registration Form | Serial identifier (nullable)             |
| body_number          | VARCHAR(255) | Vehicle Registration Form | Body identifier (nullable)               |
| created_by_user_id   | INT          | Auth Context              | User who created the vehicle (nullable; null on user deletion) |
| qr_code_path         | VARCHAR(255) | System (Auto-generation)  | QR code generated                        |
| image_path           | VARCHAR(255) | Vehicle Upload Form       | Vehicle photo upload                     |
| created_at           | TIMESTAMP    | System                    | Auto-timestamp                           |
| updated_at           | TIMESTAMP    | System                    | Auto-timestamp                           |

**Data Input Methods:**

- Vehicle Registration Form (file_no, plate, department, type, model, fuel-service category)
- Vehicle Specifications Form (optional detailed specs, engine, chassis, serial, and body numbers)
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
- vehicles → driver_vehicle_assignments (vehicle_id) [CASCADE DELETE]
- vehicles → vehicle_defect_reports (vehicle_id) [CASCADE DELETE]
- vehicles → fuel_records (vehicle_id) [CASCADE DELETE]
- vehicles → fuel_staff_assets (vehicle_id) [CASCADE DELETE]
- vehicles → fuel_documents (vehicle_id) [CASCADE DELETE]
- users → vehicles (created_by_user_id) [NULL ON DELETE]

**Synchronization Note:**

- `department` is the current department assignment. Migration `2026_11_19_000001` repairs older rows by copying a non-empty `department` value to the duplicate `assigned_to` field when the two values differ.

---

## 3. **registrations**

Vehicle official registration renewal and historical records (OR/CR).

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

- Registration Renewal Tab in Vehicle Documents Registry
- OCR / Document scanning extraction
- OR Image Upload (required on renewal) and CR Image Upload (optional, retains previous)

**Relationships (Many-to-One):**

- registrations → vehicles (vehicle_id) [CASCADE DELETE]

---

## 4. **insurances**

Vehicle insurance renewal and historical policy records.

| Column          | Type          | Input Source            | Notes                         |
| --------------- | ------------- | ----------------------- | ----------------------------- |
| insurance_id    | INT           | AUTO                    | Primary key                   |
| vehicle_id      | INT           | Insurance Form Dropdown | Selected vehicle              |
| policy_number   | VARCHAR(255)  | Insurance Input Form    | Policy number                 |
| provider        | VARCHAR(255)  | Insurance Input Form    | Insurance company provider    |
| issue_date      | DATE          | Insurance Input Form    | Coverage start date           |
| expiry_date     | DATE          | Insurance Input Form    | Coverage expiry date          |
| amount          | DECIMAL(12,2) | Insurance Input Form    | Insurance premium cost        |
| created_at      | TIMESTAMP     | System                  | Auto-timestamp                |
| updated_at      | TIMESTAMP     | System                  | Auto-timestamp                |

**Data Input Methods:**

- Insurance Renewal Tab in Vehicle Documents Registry
- Policy document image upload (required on renewal)

**Relationships (Many-to-One):**

- insurances → vehicles (vehicle_id) [CASCADE DELETE]

---

## 5. **maintenances**

Vehicle maintenance records and service history.

| Column           | Type          | Input Source              | Notes                            |
| ---------------- | ------------- | ------------------------- | -------------------------------- |
| maintenance_id   | INT           | AUTO                      | Primary key                      |
| defect_report_id | INT           | System (Job Order)        | Linked defect report (Unique, Nullable) |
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

- Maintenance Request Form / Defect Job Order Creation
- Parts Entry Form (line items)
- Status Update (Done / Paid / Archive)

**Relationships (Many-to-One):**

- maintenances → vehicles (vehicle_id) [CASCADE DELETE]
- maintenances → users (requested_by) [NULL ON DELETE]
- maintenances → vehicle_defect_reports (defect_report_id) [NULL ON DELETE]

**Relationships (One-to-Many):**

- maintenances → maintenance_parts (maintenance_id) [CASCADE DELETE]
- maintenances → documents (maintenance_id) [CASCADE DELETE]

---

## 6. **maintenance_parts**

Parts and materials used during maintenance.

| Column              | Type          | Input Source     | Notes                      |
| ------------------- | ------------- | ---------------- | -------------------------- |
| maintenance_part_id | INT           | AUTO             | Primary key                |
| maintenance_id      | INT           | System Link      | Related maintenance record |
| part_name           | VARCHAR(255)  | Parts Entry Form | Name of part/item          |
| quantity            | INT           | Parts Entry Form | Number of units used       |
| cost                | DECIMAL(10,2) | Parts Entry Form | Unit cost of part          |
| created_at          | TIMESTAMP     | System           | Auto-timestamp             |
| updated_at          | TIMESTAMP     | System           | Auto-timestamp             |

**Relationships (Many-to-One):**

- maintenance_parts → maintenances (maintenance_id) [CASCADE DELETE]

---

## 7. **documents**

Uploaded document files (OR, CR, Insurance policies, maintenance receipts).

| Column         | Type         | Input Source        | Notes                            |
| -------------- | ------------ | ------------------- | -------------------------------- |
| document_id    | INT          | AUTO                | Primary key                      |
| vehicle_id     | INT          | System / Selection  | Related vehicle (Nullable)       |
| maintenance_id | INT          | System / Selection  | Related maintenance (Nullable)   |
| document_type  | VARCHAR(255) | Upload Form / Tab   | or_image, cr_image, insurance_image, etc. |
| file_path      | VARCHAR(255) | System File Storage | Storage file path                |
| original_name  | VARCHAR(255) | Upload File Metadata| Original filename                |
| mime_type      | VARCHAR(255) | System File Read    | File MIME type                   |
| file_size      | BIGINT       | System File Read    | Size in bytes                    |
| created_at     | TIMESTAMP    | System              | Auto-timestamp                   |
| updated_at     | TIMESTAMP    | System              | Auto-timestamp                   |

**Relationships (Many-to-One):**

- documents → vehicles (vehicle_id) [CASCADE DELETE]
- documents → maintenances (maintenance_id) [CASCADE DELETE]

---

## 8. **expenses**

Financial ledger tracking vehicle-related expenditures.

| Column          | Type          | Input Source       | Notes                                      |
| --------------- | ------------- | ------------------ | ------------------------------------------ |
| expense_id      | INT           | AUTO               | Primary key                                |
| vehicle_id      | INT           | System Link        | Related vehicle (Nullable)                 |
| expense_date    | DATE          | System / Form      | Date expense incurred                      |
| category        | VARCHAR(255)  | System Auto-detect | registration, insurance, maintenance, fuel |
| amount          | DECIMAL(12,2) | System / Form      | Expense monetary amount                    |
| description     | TEXT          | System / Form      | Description of expense                     |
| created_at      | TIMESTAMP     | System             | Auto-timestamp                             |
| updated_at      | TIMESTAMP     | System             | Auto-timestamp                             |

**Relationships (Many-to-One):**

- expenses → vehicles (vehicle_id) [NULL ON DELETE]

---

## 9. **notifications**

System-generated reminders, workflow alerts, and request updates.

| Column                  | Type         | Input Source          | Notes                                     |
| ----------------------- | ------------ | --------------------- | ----------------------------------------- |
| notification_id         | INT          | AUTO                  | Primary key                               |
| user_id                 | INT          | System Auto-trigger   | Recipient user                            |
| vehicle_id              | INT          | System Auto-trigger   | Related vehicle (Nullable)                |
| defect_report_id        | INT          | System Link           | Related defect request (Nullable)         |
| fuel_withdrawal_slip_id | BIGINT       | System Link           | Related withdrawal slip (Nullable)        |
| title                   | VARCHAR(255) | System Template       | Notification title                        |
| message                 | TEXT         | System Template       | Notification message                      |
| data                    | JSON         | System Context        | Structured metadata payload (Nullable)    |
| event_key               | VARCHAR(255) | System Workflow       | Per-recipient workflow event key (Nullable) |
| expiry_type             | VARCHAR(255) | System Auto-detect    | registration, insurance, workflow         |
| due_date                | DATE         | System Auto-detect    | Expiry due date (Nullable)                |
| is_read                 | BOOLEAN      | User Action (Click)   | Mark as read (Default: false)             |
| sent_at                 | DATETIME     | System Auto-timestamp | When sent                                 |
| created_at              | TIMESTAMP    | System                | Auto-timestamp                            |
| updated_at              | TIMESTAMP    | System                | Auto-timestamp                            |

**Relationships (Many-to-One):**

- notifications → users (user_id) [NULL ON DELETE]
- notifications → vehicles (vehicle_id) [CASCADE DELETE]
- notifications → vehicle_defect_reports (defect_report_id) [NULL ON DELETE]
- notifications → fuel_withdrawal_slips (fuel_withdrawal_slip_id) [NULL ON DELETE]

---

## 10. **activity_logs**

System-wide security and operational audit trail.

| Column      | Type         | Input Source          | Notes                            |
| ----------- | ------------ | --------------------- | -------------------------------- |
| activity_id | INT          | AUTO                  | Primary key                      |
| user_id     | INT          | Auth Context          | User performing the action       |
| action      | VARCHAR(255) | System Action Code    | e.g. role_switch, defect_approved|
| description | TEXT         | System Audit Message  | Human-readable description       |
| created_at  | TIMESTAMP    | System                | Auto-timestamp                   |
| updated_at  | TIMESTAMP    | System                | Auto-timestamp                   |

**Relationships (Many-to-One):**

- activity_logs → users (user_id) [NULL ON DELETE]

---

## 11. **fuel_records**

Fuel allocation, purchase, and dispensing logs.

| Column           | Type          | Input Source          | Notes                            |
| ---------------- | ------------- | --------------------- | -------------------------------- |
| fuel_record_id   | INT           | AUTO                  | Primary key                      |
| slip_id          | BIGINT        | System Link           | Source withdrawal slip (Nullable, Unique) |
| charged_to       | VARCHAR(255)  | Slip / Fuel Form      | Office charged for the fuel record (Nullable) |
| vehicle_id       | INT           | Fuel Form Selection   | Associated vehicle               |
| user_id          | INT           | Auth Context          | User who recorded the entry      |
| transaction_date | DATE          | Fuel Form             | Date fuel dispensed              |
| liters           | DECIMAL(8,2)  | Fuel Form             | Fuel volume in liters            |
| expense_amount   | DECIMAL(12,2) | Fuel Form             | Cost of fuel                     |
| odometer_km      | DECIMAL(10,2) | Fuel Form             | Odometer reading at dispensing   |
| approval_status  | VARCHAR(50)   | System Workflow       | approved, pending, declined      |
| is_archived      | BOOLEAN       | Status Update Form    | Archive flag                     |
| created_at       | TIMESTAMP     | System                | Auto-timestamp                   |
| updated_at       | TIMESTAMP     | System                | Auto-timestamp                   |

**Relationships (Many-to-One):**

- fuel_records → vehicles (vehicle_id) [CASCADE DELETE]
- fuel_records → users (user_id) [CASCADE DELETE]

**Relationships (One-to-One / One-to-Many):**

- fuel_records → fuel_receipts (fuel_record_id) [CASCADE DELETE]
- fuel_records → fuel_trip_tickets (fuel_record_id) [CASCADE DELETE]
- fuel_records → fuel_withdrawal_slips (fuel_record_id) [CASCADE DELETE]
- fuel_records → fuel_documents (fuel_record_id) [CASCADE DELETE]

---

## 12. **fuel_staff_assets**

Pivot table assigning vehicles to Fuel Staff members for asset management.

| Column              | Type      | Input Source | Notes                      |
| ------------------- | --------- | ------------ | -------------------------- |
| fuel_staff_asset_id | INT       | AUTO         | Primary key                |
| user_id             | INT       | Admin Action | Fuel Staff user            |
| vehicle_id          | INT       | Admin Action | Assigned vehicle           |
| assigned_by_user_id | INT       | Auth Context | Admin who assigned         |
| created_at          | TIMESTAMP | System       | Auto-timestamp             |
| updated_at          | TIMESTAMP | System       | Auto-timestamp             |

**Relationships (Many-to-One):**

- fuel_staff_assets → users (user_id) [CASCADE DELETE]
- fuel_staff_assets → vehicles (vehicle_id) [CASCADE DELETE]
- fuel_staff_assets → users (assigned_by_user_id) [SET NULL]

---

## 13. **fuel_documents**

File uploads related to fuel transactions (receipt photos, slips).

| Column           | Type         | Input Source        | Notes                            |
| ---------------- | ------------ | ------------------- | -------------------------------- |
| fuel_document_id | INT          | AUTO                | Primary key                      |
| fuel_record_id   | INT          | System Link         | Associated fuel record           |
| vehicle_id       | INT          | System Link         | Associated vehicle               |
| user_id          | INT          | Auth Context        | Uploading user                   |
| document_type    | VARCHAR(255) | Form Selection      | receipt, trip_ticket, slip, etc. |
| file_path        | VARCHAR(255) | System File Storage | Storage file path                |
| original_name    | VARCHAR(255) | File Upload Info    | Original filename                |
| mime_type        | VARCHAR(255) | File Upload Info    | MIME type                        |
| file_size        | BIGINT       | File Upload Info    | File size in bytes               |
| created_at       | TIMESTAMP    | System              | Auto-timestamp                   |
| updated_at       | TIMESTAMP    | System              | Auto-timestamp                   |

**Relationships (Many-to-One):**

- fuel_documents → fuel_records (fuel_record_id) [CASCADE DELETE]
- fuel_documents → vehicles (vehicle_id) [CASCADE DELETE]
- fuel_documents → users (user_id) [CASCADE DELETE]

---

## 14. **fuel_receipts**

Structured receipt data for fuel purchases.

| Column          | Type          | Input Source | Notes                             |
| --------------- | ------------- | ------------ | --------------------------------- |
| fuel_receipt_id | INT           | AUTO         | Primary key                       |
| fuel_record_id  | INT           | System Link  | Related fuel record (Unique)      |
| receipt_number  | VARCHAR(255)  | Form Input   | Official receipt number           |
| station_name    | VARCHAR(255)  | Form Input   | Gas station name                  |
| fuel_type       | VARCHAR(255)  | Form Input   | Fuel variant                      |
| unit_price      | DECIMAL(8,2)  | Form Input   | Price per liter                   |
| total_amount    | DECIMAL(12,2) | Form Input   | Total receipt cost                |
| created_at      | TIMESTAMP     | System       | Auto-timestamp                    |
| updated_at      | TIMESTAMP     | System       | Auto-timestamp                    |

**Relationships (One-to-One):**

- fuel_receipts → fuel_records (fuel_record_id) [CASCADE DELETE]

---

## 15. **fuel_withdrawal_slips**

Fuel withdrawal slip requests, reviews, approvals, and revisions.

| Column                  | Type          | Input Source          | Notes                                    |
| ----------------------- | ------------- | --------------------- | ---------------------------------------- |
| fuel_withdrawal_slip_id | BIGINT        | AUTO                  | Primary key                              |
| fuel_record_id          | INT           | System Link           | Related fuel record (Nullable)           |
| slip_number             | VARCHAR(255)  | Slip Form Input       | Withdrawal slip serial/tracking number   |
| date                    | DATE          | Slip Form Input       | Date of slip                             |
| charged_to              | VARCHAR(255)  | Slip Form Input       | Office charged (e.g., M.O., Engineering) |
| driver_name             | VARCHAR(255)  | Slip Form Input       | Driver name                              |
| plate_number            | VARCHAR(255)  | Slip Form Input       | Vehicle plate number                     |
| approved_by             | VARCHAR(255)  | Form / System         | Name of final approver                   |
| issued_by               | VARCHAR(255)  | Form / System         | Fuel staff who issued fuel               |
| quantity                | DECIMAL(8,2)  | Slip Form Input       | Requested fuel volume                    |
| unit                    | VARCHAR(255)  | Slip Form Input       | Default: 'LITERS'                        |
| particulars             | VARCHAR(255)  | Slip Form Input       | Default: 'XCS'                           |
| purpose                 | TEXT          | Slip Form Input       | Purpose of travel/withdrawal             |
| status                  | VARCHAR(255)  | System / Workflow     | pending, pending_staff, approved, declined|
| feedback                | TEXT          | Workflow Decline Form | Reason/feedback when declined (Nullable) |
| declined_by             | INT           | Auth Context          | User who declined (Nullable)             |
| declined_by_role        | VARCHAR(50)   | Auth Context          | Role of user who declined (Nullable)     |
| declined_at             | TIMESTAMP     | System                | When request was declined (Nullable)     |
| resubmitted_at          | TIMESTAMP     | System                | When requester resubmitted (Nullable)    |
| revision_count          | INT           | System Counter        | Revisions/edits counter (Default: 0)     |
| dept_head_approved_at   | TIMESTAMP     | System                | Timestamp of Department Head approval    |
| dept_head_id            | INT           | Workflow / Auth Context | Nullable FK to `users.user_id`; selected from an eligible head when filed and set to the actual approving user when Department Head approval occurs |
| user_id                 | INT           | Auth Context          | Target driver / assigned user (Nullable) |
| created_by              | INT           | Auth Context          | Actual user who filed the slip (Nullable)|
| created_by_role         | VARCHAR(50)   | Auth Context          | Role of creator at filing (Nullable)     |
| driver_home_department_id | INT         | System Routing        | Selected driver's home department; may differ from requesting department (Nullable) |
| requesting_department_id  | INT         | System Routing        | Department that owns the fuel request, including cross-department Department Head requests (Nullable) |
| admin_fallback            | BOOLEAN     | System Routing        | True when no eligible Department Head reviewer exists |
| is_archived             | BOOLEAN       | System Archive        | Soft delete flag (Default: false)        |
| created_at              | TIMESTAMP     | System                | Auto-timestamp                           |
| updated_at              | TIMESTAMP     | System                | Auto-timestamp                           |

**Relationships (Many-to-One):**

- fuel_withdrawal_slips → fuel_records (fuel_record_id) [CASCADE DELETE]
- fuel_withdrawal_slips → users (user_id) [SET NULL]
- fuel_withdrawal_slips → users (created_by) [SET NULL]
- fuel_withdrawal_slips → users (dept_head_id → user_id) [FOREIGN KEY, SET NULL ON DELETE]
- fuel_withdrawal_slips → users (declined_by) [SET NULL]

**Relationships (One-to-Many):**

- fuel_withdrawal_slips → notifications (fuel_withdrawal_slip_id) [SET NULL]

**Department Head Resolution:**

- `dept_head_id` identifies the user account assigned to or completing Department Head review; it does not store a department ID.
- For a driver-created request, the workflow selects an eligible Department Head whose `users.department_id` matches the slip's `requesting_department_id`.
- For a Department Head-created request, it is initially that Department Head's `users.user_id` and the request skips to `pending_staff`.
- On Department Head approval, the workflow writes the approving user's `user_id` to `dept_head_id` and records `dept_head_approved_at`.
- The department link is indirect: `fuel_withdrawal_slips.dept_head_id` → `users.user_id`, then `users.department_id` → `departments.department_id`.

---

## 16. **fuel_trip_tickets**

Trip ticket details for fuel tracking and vehicle travel logs.

| Column               | Type          | Input Source          | Notes                               |
| -------------------- | ------------- | --------------------- | ----------------------------------- |
| fuel_trip_ticket_id  | INT           | AUTO                  | Primary key                         |
| fuel_record_id       | INT           | System Link           | Related fuel record (Unique)        |
| driver_name          | VARCHAR(255)  | Ticket Form Input     | Driver name                         |
| government_car       | VARCHAR(255)  | Ticket Form Input     | Government car identifier           |
| plate_number         | VARCHAR(255)  | Ticket Form Input     | Vehicle plate number                |
| authorized_passenger | VARCHAR(255)  | Ticket Form Input     | Authorized passenger name           |
| places_visited       | TEXT          | Ticket Form Input     | Places visited                      |
| purpose              | TEXT          | Ticket Form Input     | Trip purpose                        |
| time_departure_office| TIME          | Ticket Form Input     | Departure time from office          |
| issued_by_office     | VARCHAR(255)  | Ticket Form Input     | Office that issued ticket           |
| time_departure_from  | TIME          | Ticket Form Input     | Departure time from destination     |
| time_arrival_office  | TIME          | Ticket Form Input     | Arrival time at office              |
| approx_distance      | TIME          | Ticket Form Input     | Approximate time/distance           |
| distance_unit        | VARCHAR(255)  | Ticket Form Input     | Default: 'Kilometers'               |
| gas_balance_a        | DECIMAL(8,2)  | Ticket Form Input     | Balance in tank                     |
| gas_issued_b         | DECIMAL(8,2)  | Ticket Form Input     | Gas issued                          |
| gas_purchased_c      | DECIMAL(8,2)  | Ticket Form Input     | Gas purchased                       |
| gas_used_d           | DECIMAL(8,2)  | Ticket Form Input     | Gas used                            |
| gas_ending_e         | DECIMAL(8,2)  | Ticket Form Input     | Ending balance                      |
| gear_oil             | DECIMAL(8,2)  | Ticket Form Input     | Gear oil used                       |
| lube_oil             | DECIMAL(8,2)  | Ticket Form Input     | Lube oil used                       |
| grease               | DECIMAL(8,2)  | Ticket Form Input     | Grease used                         |
| speedo_begin         | DECIMAL(10,2) | Ticket Form Input     | Speedometer beginning               |
| speedo_end           | DECIMAL(10,2) | Ticket Form Input     | Speedometer end                     |
| speedo_distance      | DECIMAL(10,2) | Ticket Form Input     | Distance computed                   |
| remarks              | TEXT          | Ticket Form Input     | Additional notes                    |
| created_at           | TIMESTAMP     | System                | Auto-timestamp                      |
| updated_at           | TIMESTAMP     | System                | Auto-timestamp                      |

**Relationships (One-to-One):**

- fuel_trip_tickets → fuel_records (fuel_record_id) [CASCADE DELETE]

---

## 17. **driver_vehicle_assignments**

Assignments linking Driver accounts to specific vehicles within their department.

| Column     | Type      | Input Source              | Notes                                     |
| ---------- | --------- | ------------------------- | ----------------------------------------- |
| id         | BIGINT    | AUTO                      | Primary key                               |
| user_id    | INT       | Driver / Admin Selection  | Driver user ID                            |
| vehicle_id | INT       | Vehicle Selection Dropdown| Assigned vehicle ID                       |
| created_at | TIMESTAMP | System                    | Auto-timestamp                            |
| updated_at | TIMESTAMP | System                    | Auto-timestamp                            |

**Constraints & Indexes:**

- `UNIQUE(user_id, vehicle_id)`: Prevents duplicate active assignments between the same driver and vehicle.

**Relationships (Many-to-One):**

- driver_vehicle_assignments → users (user_id) [CASCADE DELETE]
- driver_vehicle_assignments → vehicles (vehicle_id) [CASCADE DELETE]

---

## 18. **vehicle_defect_reports**

Defect reports, maintenance repair requests (MRF), and multi-stage approval workflow.

| Column               | Type         | Input Source          | Notes                                              |
| -------------------- | ------------ | --------------------- | -------------------------------------------------- |
| defect_report_id     | INT          | AUTO                  | Primary key                                        |
| vehicle_id           | INT          | Report Defect Form    | Target vehicle                                     |
| reported_by          | INT          | Auth / Driver Select  | Driver associated with defect                      |
| created_by           | BIGINT       | Auth Context          | User who filed the report (Nullable)               |
| created_by_role      | VARCHAR(50)  | Auth Context          | Role of creator at filing (driver, dept_head, admin)|
| is_on_behalf         | BOOLEAN      | Form Context          | True if filed by Dept Head / Admin on behalf       |
| department           | VARCHAR(255) | Form / User Link      | Department of driver/vehicle                       |
| description          | TEXT         | Report Defect Form    | Kind/description of defect (Nullable)              |
| additional_notes     | TEXT         | Report Defect Form    | Additional context / notes (Nullable)              |
| severity             | VARCHAR(32)  | Report Defect Form    | low, medium, high, critical, minor, moderate       |
| defect_date          | DATE         | Report Defect Form    | Date defect occurred / reported                    |
| department_head_name | VARCHAR(255) | Form / System Link    | Department Head name (Nullable)                    |
| status               | ENUM         | Workflow Engine       | pending_approval, awaiting_signature, maintenance_created, rejected, retracted |
| feedback             | TEXT         | Decline Form          | Feedback provided when declined/rejected (Nullable)|
| declined_by          | INT          | Auth Context          | User who declined report (Nullable)                |
| declined_by_role     | VARCHAR(50)  | Auth Context          | Role of decliner (Nullable)                        |
| declined_at          | TIMESTAMP    | System                | When request was declined (Nullable)               |
| resubmitted_at       | TIMESTAMP    | System                | When requester resubmitted (Nullable)              |
| revision_count       | INT          | System Counter        | Number of revisions submitted (Default: 0)         |
| approved_by          | INT          | Dept Head Approval    | Department head who approved (Nullable)            |
| dept_head_approved_at| TIMESTAMP    | System                | Timestamp of Dept Head approval (Nullable)         |
| signed_confirmed_by  | INT          | Maintenance Staff     | Staff confirming signed paper copy (Nullable)      |
| signed_confirmed_at  | TIMESTAMP    | System                | Timestamp of signature confirmation (Nullable)     |
| maintenance_id       | INT          | System Link           | Generated maintenance record ID (Nullable)         |
| retracted_by         | INT          | Requester Action      | User who retracted pending report (Nullable)       |
| retracted_at         | TIMESTAMP    | System                | Timestamp of retraction (Nullable)                 |
| is_archived          | BOOLEAN      | User / System         | Archive flag (Default: false)                      |
| created_at           | TIMESTAMP    | System                | Auto-timestamp                                     |
| updated_at           | TIMESTAMP    | System                | Auto-timestamp                                     |

**Relationships (Many-to-One):**

- vehicle_defect_reports → vehicles (vehicle_id) [CASCADE DELETE]
- vehicle_defect_reports → users (reported_by) [CASCADE DELETE]
- vehicle_defect_reports → users (created_by) [SET NULL]
- vehicle_defect_reports → users (approved_by) [SET NULL]
- vehicle_defect_reports → users (declined_by) [SET NULL]
- vehicle_defect_reports → users (retracted_by) [SET NULL]
- vehicle_defect_reports → users (signed_confirmed_by) [SET NULL]
- vehicle_defect_reports → maintenances (maintenance_id) [SET NULL]

**Relationships (One-to-Many):**

- vehicle_defect_reports → defect_items (defect_report_id) [CASCADE DELETE]
- vehicle_defect_reports → notifications (defect_report_id) [SET NULL]

---

## 19. **defect_items**

Line items specifying parts, materials, units, and estimated costs for a defect report.

| Column          | Type          | Input Source       | Notes                                      |
| --------------- | ------------- | ------------------ | ------------------------------------------ |
| defect_item_id  | INT           | AUTO               | Primary key                                |
| defect_report_id| INT           | System Link        | Parent defect report                       |
| quantity        | INT           | Defect Form Table  | Number of units (Default: 1)               |
| unit            | VARCHAR(50)   | Defect Form Table  | Unit measurement (e.g., pc, set, lot, kg)  |
| particulars     | TEXT          | Defect Form Table  | Part description / repair specifics        |
| estimated_cost  | DECIMAL(12,2) | Defect Form Table  | Estimated price (Nullable)                 |
| remarks         | TEXT          | Defect Form Table  | Item remarks / repair reason               |
| created_at      | TIMESTAMP     | System             | Auto-timestamp                             |
| updated_at      | TIMESTAMP     | System             | Auto-timestamp                             |

**Relationships (Many-to-One):**

- defect_items → vehicle_defect_reports (defect_report_id) [CASCADE DELETE]

---

## 20. **departments**

Normalized departments used for cross-department fuel routing and user assignment.

| Column        | Type         | Input Source       | Notes                                      |
| ------------- | ------------ | ------------------ | ------------------------------------------ |
| department_id | INT          | AUTO               | Primary key                                |
| name          | VARCHAR(255) | Admin / Migration  | Unique department name                     |
| is_active     | BOOLEAN      | Admin Assignment   | Whether the department is active           |
| created_at    | TIMESTAMP    | System             | Auto-timestamp                             |
| updated_at    | TIMESTAMP    | System             | Auto-timestamp                             |

**Relationships:**

- `departments.department_id` is referenced by `users.department_id`.
- `departments.department_id` is referenced by `fuel_withdrawal_slips.driver_home_department_id` and `fuel_withdrawal_slips.requesting_department_id`.

---

## 21. **fuel_withdrawal_slip_revisions**

Immutable snapshots recorded whenever a withdrawal slip is revised or resubmitted.

| Column                  | Type      | Input Source    | Notes                                      |
| ----------------------- | --------- | --------------- | ------------------------------------------ |
| revision_id             | BIGINT    | AUTO            | Primary key                                |
| fuel_withdrawal_slip_id | BIGINT    | System Link     | Parent withdrawal slip                     |
| revision_number         | INT       | System Counter  | Sequential revision number per slip        |
| edited_by               | INT       | Auth Context    | User who submitted the revision (Nullable) |
| before_data             | JSON      | System Snapshot | Slip fields before the revision            |
| after_data              | JSON      | System Snapshot | Slip fields after the revision             |
| created_at              | TIMESTAMP | System          | Auto-timestamp                             |
| updated_at              | TIMESTAMP | System          | Auto-timestamp                             |

**Constraints & Indexes:**

- `UNIQUE(fuel_withdrawal_slip_id, revision_number)`: Prevents duplicate revision numbers per slip.

**Relationships:**

- `fuel_withdrawal_slip_revisions.fuel_withdrawal_slip_id` references `fuel_withdrawal_slips.fuel_withdrawal_slip_id` with cascade delete.
- `fuel_withdrawal_slip_revisions.edited_by` references `users.user_id` with null on delete.

---

## 22. **user_agreements**

Audit records of Privacy Policy and Terms of Use compliance acknowledgments.

| Column                 | Type        | Input Source          | Notes                                     |
| ---------------------- | ----------- | --------------------- | ----------------------------------------- |
| agreement_id           | BIGINT      | AUTO                  | Primary key                               |
| user_id                | INT         | Auth Context          | Acknowledging user                        |
| privacy_policy_version | VARCHAR(50) | System Policy Config  | Version date (e.g., '2026-10-30')         |
| terms_of_use_version   | VARCHAR(50) | System Terms Config   | Version date (e.g., '2026-10-30')         |
| status                 | VARCHAR(30) | User Agreement Dialog | Default: 'acknowledged'                   |
| acknowledged_at        | TIMESTAMP   | User Acceptance Click | Exact timestamp of agreement confirmation |
| created_at             | TIMESTAMP   | System                | Auto-timestamp                            |
| updated_at             | TIMESTAMP   | System                | Auto-timestamp                            |

**Constraints & Indexes:**

- `UNIQUE(user_id, privacy_policy_version, terms_of_use_version)`: Prevents duplicate agreement records for the same user and document versions.

**Relationships (Many-to-One):**

- user_agreements → users (user_id) [CASCADE DELETE]

---

## 23. **fuel_service_categories**

Catalog of allowed fuel-service categories used by vehicle registration and filtering.

| Column     | Type         | Input Source              | Notes                         |
| ---------- | ------------ | ------------------------- | ----------------------------- |
| id         | BIGINT       | AUTO                      | Primary key                   |
| name       | VARCHAR(255) | System Seed / Admin Input | Unique category display name  |
| created_at | TIMESTAMP    | System                    | Auto-timestamp                |
| updated_at | TIMESTAMP    | System                    | Auto-timestamp                |

**Initial Catalog Values:**

- Patrol Car
- Rescue Van
- Fire Truck
- Porlon
- Burial Services
- LGU Vehicle Services
- Machinery

The creation migration also imports distinct, non-empty legacy values from `vehicles.fuel_service_category`. The vehicle field currently stores the category name; there is no database foreign key between these tables.

---

## Entity-Relationship Diagram (Crow's Foot Notation)

The following diagram illustrates the current database structure and the relationships between all 23 operational tables.

```mermaid
erDiagram
    users ||--o{ activity_logs : "one-to-many"
    users ||--o{ notifications : "one-to-many"
    users ||--o{ sessions : "one-to-many"
    users ||--o{ maintenances : "one-to-many"
    users ||--o{ driver_vehicle_assignments : "one-to-many"
    users ||--o{ vehicle_defect_reports : "one-to-many"
    users ||--o{ user_agreements : "one-to-many"
    users ||--o{ fuel_records : "one-to-many"
    users ||--o{ fuel_staff_assets : "one-to-many"
    users ||--o{ fuel_documents : "one-to-many"
    users ||--o{ fuel_withdrawal_slips : "one-to-many"
    users ||--o{ fuel_withdrawal_slip_revisions : "one-to-many"
    users ||--o{ vehicles : "creates"
    departments ||--o{ users : "one-to-many"
    departments ||--o{ fuel_withdrawal_slips : "routes"
    
    vehicles ||--o{ registrations : "one-to-many"
    vehicles ||--o{ insurances : "one-to-many"
    vehicles ||--o{ maintenances : "one-to-many"
    vehicles ||--o{ documents : "one-to-many"
    vehicles ||--o{ expenses : "one-to-many"
    vehicles ||--o{ notifications : "one-to-many"
    vehicles ||--o{ driver_vehicle_assignments : "one-to-many"
    vehicles ||--o{ vehicle_defect_reports : "one-to-many"
    vehicles ||--o{ fuel_records : "one-to-many"
    vehicles ||--o{ fuel_staff_assets : "one-to-many"
    vehicles ||--o{ fuel_documents : "one-to-many"

    vehicle_defect_reports ||--o{ defect_items : "one-to-many"
    vehicle_defect_reports ||--o| maintenances : "one-to-one"
    vehicle_defect_reports ||--o{ notifications : "one-to-many"

    maintenances ||--o{ maintenance_parts : "one-to-many"
    maintenances ||--o{ documents : "one-to-many"

    fuel_records ||--o{ fuel_documents : "one-to-many"
    fuel_records ||--o| fuel_receipts : "one-to-one"
    fuel_records ||--o| fuel_trip_tickets : "one-to-one"
    fuel_records ||--o{ fuel_withdrawal_slips : "one-to-many"

    fuel_withdrawal_slips ||--o{ notifications : "one-to-many"
    fuel_withdrawal_slips ||--o{ fuel_withdrawal_slip_revisions : "one-to-many"
```

---

## Data Collection Flow Diagram

````
┌─────────────────────────────────────────────────────────────┐
│                    ADMIN / USER INPUT                       │
└─────────────────────────────────────────────────────────────┘
                           │
        ┌──────────────────┼──────────────────┐
        ▼                  ▼                  ▼
┌──────────────┐  ┌──────────────┐  ┌───────────────────────┐
│    USERS     │  │   VEHICLES   │  │  REGISTRATIONS /      │
│ Registration │  │ Vehicle Form │  │  INSURANCES RENEWALS  │
│ Dual Roles   │  │ Specifications│ │  (OR / CR / Policy)   │
└──────────────┘  └──────────────┘  └───────────────────────┘
        │                  │
        ▼                  ▼
┌─────────────────────────────────┐
│   DRIVER VEHICLE ASSIGNMENTS    │
└────────────────┬────────────────┘
                 │
                 ▼
┌─────────────────────────────────┐
│     VEHICLE DEFECT REPORTS      │
│  (MRF Request + Defect Items)   │
└────────────────┬────────────────┘
                 │
       [Workflow Approval]
                 │
                 ▼
┌─────────────────────────────────┐
│          MAINTENANCES           │
│   (Parts, Costs, Pay Status)    │
└────────────────┬────────────────┘
                 │
        ┌────────┴────────┬──────────────────┐
        ▼                 ▼                  ▼
┌───────────────┐ ┌───────────────┐ ┌─────────────────┐
│  MAINT_PARTS  │ │   DOCUMENTS   │ │    EXPENSES     │
│  Line Items   │ │ Upload Files  │ │ Financial Entry │
└───────────────┘ └───────────────┘ └─────────────────┘
        │                 │                  │
        └─────────────────┼──────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│                 ACTIVITY_LOGS & NOTIFICATIONS               │
│        (Auto-auditing, alert dispatch, workflow notices)    │
└─────────────────────────────────────────────────────────────┘
````

---

## Data Input Summary Table

| Table                      | Primary Input Method      | Who Inputs              | Frequency             |
| -------------------------- | ------------------------- | ----------------------- | --------------------- |
| users                      | Registration / Admin Form | Admin / User            | One-time per user     |
| vehicles                   | Vehicle Registration Form | Fleet Manager / Admin   | Once per vehicle      |
| registrations              | Registry Renewal Tab      | Registration Staff/Admin| Per renewal cycle     |
| insurances                 | Registry Renewal Tab      | Registration Staff/Admin| Per renewal cycle     |
| maintenances               | Maintenance Request Form  | Technician / Staff 2    | Multiple times        |
| maintenance_parts          | Parts Entry Form          | Technician / Staff 2    | With each maintenance |
| documents                  | Document Upload           | Any Authorized User     | Multiple times        |
| expenses                   | Expense Entry Form        | Accountant / Fleet Mgr  | Multiple times        |
| fuel_records               | Fuel Entry Form           | Fuel Staff / Fleet Mgr  | Multiple times        |
| fuel_withdrawal_slips      | Withdrawal Slip Form      | Driver / Fuel Staff / DH| Multiple times        |
| driver_vehicle_assignments | Vehicle Assignment Modal  | Department Head / Admin | As assignments change |
| vehicle_defect_reports     | Report Defect Form        | Driver / Dept Head / Adm| As defects arise      |
| defect_items               | Report Defect Item Table  | Requester               | With each defect      |
| user_agreements            | Terms Compliance Modal    | Every Authenticated User| Per version update    |
| departments                | Department Management     | Admin / System Migration| As departments change|
| fuel_service_categories    | Category Catalog          | System Seed / Admin     | As categories change |
| fuel_withdrawal_slip_revisions | Revision Snapshot     | System                  | With each slip revision |
| notifications              | System Auto-generation    | System                  | Auto-triggered        |
| activity_logs              | System Auto-logging       | System                  | Every action          |

---

## Total Records Collected

| Table                      | Data Type              | Growth Rate             |
| -------------------------- | ---------------------- | ----------------------- |
| users                      | User Accounts          | Slow (1-5/month)        |
| vehicles                   | Fleet Data             | Slow (1-5/month)        |
| registrations              | Registration Records   | Per vehicle / renewal   |
| insurances                 | Insurance Records      | Per vehicle / renewal   |
| maintenances               | Maintenance Records    | Medium (10-50/month)    |
| maintenance_parts          | Parts Used             | High (50-200/month)     |
| documents                  | Uploaded Files         | Medium (10-50/month)    |
| expenses                   | Expense Records        | High (50-200/month)     |
| fuel_records               | Fuel History           | High (50-200/month)     |
| fuel_withdrawal_slips      | Fuel Withdrawals       | High (50-200/month)     |
| driver_vehicle_assignments | Driver Fleet Bindings  | Low (1-10/month)        |
| vehicle_defect_reports     | Defect / Repair Trails | Medium (10-50/month)    |
| defect_items               | Defect Line Items      | Medium (20-100/month)   |
| user_agreements            | Legal Consents         | Low (Per active user)   |
| departments                | Department Catalog      | Very Low                |
| fuel_service_categories    | Fuel Service Catalog    | Very Low                |
| fuel_withdrawal_slip_revisions | Slip Audit History | Medium (per revision)   |
| notifications              | System Alerts          | High (100-500/month)    |
| activity_logs              | Audit Entries          | Very High (1000+/month) |

---

## Data Validation Rules

| Table                  | Field             | Validation                |
| ---------------------- | ----------------- | ------------------------- |
| users                  | email             | UNIQUE, NOT NULL, EMAIL   |
| vehicles               | plate_number      | UNIQUE (nullable floater) |
| vehicles               | file_no           | UNIQUE, NULLABLE          |
| vehicles               | vehicle_type      | Must be enum value        |
| vehicles               | fuel_service_category | Must match an allowed catalog name |
| registrations          | expiry_date       | >= issue_date             |
| insurances             | expiry_date       | >= issue_date             |
| maintenances           | maintenance_date  | Valid date                |
| maintenances           | total_cost        | >= 0, auto-calculated     |
| maintenance_parts      | quantity          | > 0                       |
| maintenance_parts      | cost              | >= 0                      |
| expenses               | amount            | > 0                       |
| fuel_withdrawal_slips  | quantity          | > 0                       |
| vehicle_defect_reports | defect_date       | <= today                  |
| defect_items           | quantity          | >= 1                      |
| user_agreements        | composite unique  | (user_id, privacy, terms) |
| notifications          | user_id           | Required recipient        |
| departments            | name              | UNIQUE, NOT NULL           |
| fuel_service_categories| name              | UNIQUE, NOT NULL           |
| fuel_withdrawal_slip_revisions | composite unique | (fuel_withdrawal_slip_id, revision_number) |

---

## Last Updated

2026-11-19

Updated through migration `2026_11_19_000001_sync_vehicle_assigned_to_with_department.php`. The system tracks all user inputs, normalized departments, fuel-service categories, multi-role configurations, workflow revisions, and auto-generated audit/system data.
