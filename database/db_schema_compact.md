# i-Monitor Compact Database Schema

This file lists each table with columns, data type, length/precision, constraints, and a short description.

---

## users

| Field                | Type      | Length / Precision | Constraints                  | Description                   |
| -------------------- | --------- | ------------------ | ---------------------------- | ----------------------------- |
| user_id              | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED | Primary key (user identifier) |
| name                 | VARCHAR   | 255                | NOT NULL                     | Full name                     |
| email                | VARCHAR   | 255                | NOT NULL, UNIQUE             | Email address                 |
| email_verified_at    | TIMESTAMP | —                  | NULLABLE                     | Email verification timestamp  |
| password             | VARCHAR   | 255                | NOT NULL                     | Hashed password               |
| role                 | VARCHAR   | 255                | NOT NULL, DEFAULT 'staff1'   | User role                     |
| must_change_password | BOOLEAN   | —                  | NULLABLE                     | Force password change flag    |
| remember_token       | VARCHAR   | 100                | NULLABLE                     | Remember-me token             |
| created_at           | TIMESTAMP | —                  | NULLABLE                     | Record creation time          |
| updated_at           | TIMESTAMP | —                  | NULLABLE                     | Record update time            |

---

## vehicles

| Field                | Type      | Length / Precision             | Constraints                     | Description                      |
| -------------------- | --------- | ------------------------------ | ------------------------------- | -------------------------------- |
| vehicle_id           | INT       | 11                             | PK, AUTO_INCREMENT, UNSIGNED    | Primary key (vehicle identifier) |
| plate_number         | VARCHAR   | 255                            | NOT NULL, UNIQUE                | Vehicle plate number             |
| vehicle_type         | ENUM      | motorcycle,four_wheels,floater | NOT NULL                        | Vehicle category                 |
| classification_model | VARCHAR   | 255                            | NOT NULL                        | Model/type description           |
| assigned_to          | VARCHAR   | 255                            | NOT NULL                        | Assigned person/unit             |
| specifications       | TEXT      | —                              | NULLABLE                        | Optional detailed specs          |
| status               | ENUM      | serviceable,unserviceable      | NOT NULL, DEFAULT 'serviceable' | Service status                   |
| qr_code_path         | VARCHAR   | 255                            | NULLABLE                        | Path to QR code image            |
| image_path           | VARCHAR   | 255                            | NULLABLE                        | Path to vehicle photo            |
| created_at           | TIMESTAMP | —                              | NULLABLE                        | Created at                       |
| updated_at           | TIMESTAMP | —                              | NULLABLE                        | Updated at                       |

---

## registrations

| Field           | Type      | Length / Precision | Constraints                                  | Description                        |
| --------------- | --------- | ------------------ | -------------------------------------------- | ---------------------------------- |
| registration_id | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                 | Primary key                        |
| vehicle_id      | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE CASCADE | Linked vehicle                     |
| or_number       | VARCHAR   | 255                | NOT NULL                                     | Official Receipt number            |
| cr_number       | VARCHAR   | 255                | NOT NULL                                     | Certificate of Registration number |
| issue_date      | DATE      | —                  | NOT NULL                                     | Issue date                         |
| expiry_date     | DATE      | —                  | NOT NULL                                     | Expiry date                        |
| amount          | DECIMAL   | 12,2               | NOT NULL, DEFAULT 0.00                       | Registration cost                  |
| created_at      | TIMESTAMP | —                  | NULLABLE                                     | Created at                         |
| updated_at      | TIMESTAMP | —                  | NULLABLE                                     | Updated at                         |

---

## insurances

| Field         | Type      | Length / Precision | Constraints                                  | Description             |
| ------------- | --------- | ------------------ | -------------------------------------------- | ----------------------- |
| insurance_id  | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                 | Primary key             |
| vehicle_id    | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE CASCADE | Linked vehicle          |
| provider      | VARCHAR   | 255                | NOT NULL                                     | Insurance provider name |
| policy_number | VARCHAR   | 255                | NOT NULL                                     | Policy number           |
| issue_date    | DATE      | —                  | NOT NULL                                     | Policy issue date       |
| expiry_date   | DATE      | —                  | NOT NULL                                     | Policy expiry date      |
| amount        | DECIMAL   | 12,2               | NOT NULL, DEFAULT 0.00                       | Premium amount          |
| created_at    | TIMESTAMP | —                  | NULLABLE                                     | Created at              |
| updated_at    | TIMESTAMP | —                  | NULLABLE                                     | Updated at              |

---

## maintenances

| Field            | Type      | Length / Precision | Constraints                                       | Description             |
| ---------------- | --------- | ------------------ | ------------------------------------------------- | ----------------------- |
| maintenance_id   | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                      | Primary key             |
| vehicle_id       | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE CASCADE      | Linked vehicle          |
| requested_by     | INT       | 11                 | FK -> users(user_id) ON DELETE SET NULL, NULLABLE | Requester user          |
| description      | TEXT      | —                  | NOT NULL                                          | Maintenance description |
| total_cost       | DECIMAL   | 12,2               | NOT NULL, DEFAULT 0.00                            | Sum of parts/costs      |
| maintenance_date | DATE      | —                  | NOT NULL                                          | Date of maintenance     |
| is_done          | BOOLEAN   | —                  | NULLABLE                                          | Completion flag         |
| is_paid          | BOOLEAN   | —                  | NULLABLE                                          | Payment flag            |
| created_at       | TIMESTAMP | —                  | NULLABLE                                          | Created at              |
| updated_at       | TIMESTAMP | —                  | NULLABLE                                          | Updated at              |

---

## maintenance_parts

| Field          | Type      | Length / Precision | Constraints                                          | Description        |
| -------------- | --------- | ------------------ | ---------------------------------------------------- | ------------------ |
| part_id        | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                         | Primary key        |
| maintenance_id | INT       | 11                 | FK -> maintenances(maintenance_id) ON DELETE CASCADE | Parent maintenance |
| part_name      | VARCHAR   | 255                | NOT NULL                                             | Part/item name     |
| quantity       | INT       | 11                 | NOT NULL, DEFAULT 1                                  | Quantity used      |
| cost           | DECIMAL   | 12,2               | NOT NULL, DEFAULT 0.00                               | Cost per unit      |
| created_at     | TIMESTAMP | —                  | NULLABLE                                             | Created at         |
| updated_at     | TIMESTAMP | —                  | NULLABLE                                             | Updated at         |

---

## documents

| Field          | Type      | Length / Precision | Constraints                                                    | Description               |
| -------------- | --------- | ------------------ | -------------------------------------------------------------- | ------------------------- |
| document_id    | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                                   | Primary key               |
| maintenance_id | INT       | 11                 | FK -> maintenances(maintenance_id) ON DELETE CASCADE, NULLABLE | Linked maintenance        |
| vehicle_id     | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE CASCADE, NULLABLE         | Linked vehicle            |
| document_type  | VARCHAR   | 255                | NOT NULL                                                       | Type/category of document |
| file_path      | VARCHAR   | 255                | NOT NULL                                                       | Storage path              |
| created_at     | TIMESTAMP | —                  | NULLABLE                                                       | Created at                |
| updated_at     | TIMESTAMP | —                  | NULLABLE                                                       | Updated at                |

---

## expenses

| Field        | Type      | Length / Precision | Constraints                                             | Description      |
| ------------ | --------- | ------------------ | ------------------------------------------------------- | ---------------- |
| expense_id   | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                            | Primary key      |
| vehicle_id   | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE SET NULL, NULLABLE | Linked vehicle   |
| category     | VARCHAR   | 255                | NOT NULL                                                | Expense category |
| amount       | DECIMAL   | 12,2               | NOT NULL                                                | Expense amount   |
| expense_date | DATE      | —                  | NOT NULL                                                | Date of expense  |
| remarks      | TEXT      | —                  | NULLABLE                                                | Notes            |
| created_at   | TIMESTAMP | —                  | NULLABLE                                                | Created at       |
| updated_at   | TIMESTAMP | —                  | NULLABLE                                                | Updated at       |

---

## notifications

| Field           | Type      | Length / Precision | Constraints                                             | Description                   |
| --------------- | --------- | ------------------ | ------------------------------------------------------- | ----------------------------- |
| notification_id | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                            | Primary key                   |
| user_id         | INT       | 11                 | FK -> users(user_id) ON DELETE SET NULL, NULLABLE       | Recipient user                |
| vehicle_id      | INT       | 11                 | FK -> vehicles(vehicle_id) ON DELETE SET NULL, NULLABLE | Related vehicle               |
| title           | VARCHAR   | 255                | NOT NULL                                                | Notification title            |
| message         | TEXT      | —                  | NOT NULL                                                | Notification message          |
| expiry_type     | VARCHAR   | 255                | NULLABLE                                                | Type (registration/insurance) |
| due_date        | DATE      | —                  | NULLABLE                                                | Due/expiry date               |
| is_read         | BOOLEAN   | —                  | NOT NULL, DEFAULT 0                                     | Read flag                     |
| sent_at         | DATETIME  | —                  | NULLABLE                                                | Sent timestamp                |
| created_at      | TIMESTAMP | —                  | NULLABLE                                                | Created at                    |
| updated_at      | TIMESTAMP | —                  | NULLABLE                                                | Updated at                    |

---

## activity_logs

| Field       | Type      | Length / Precision | Constraints                                       | Description       |
| ----------- | --------- | ------------------ | ------------------------------------------------- | ----------------- |
| activity_id | INT       | 11                 | PK, AUTO_INCREMENT, UNSIGNED                      | Primary key       |
| user_id     | INT       | 11                 | FK -> users(user_id) ON DELETE SET NULL, NULLABLE | Actor user        |
| action      | VARCHAR   | 255                | NOT NULL                                          | Action type       |
| description | TEXT      | —                  | NULLABLE                                          | Details of action |
| created_at  | TIMESTAMP | —                  | NULLABLE                                          | Created at        |
| updated_at  | TIMESTAMP | —                  | NULLABLE                                          | Updated at        |

---

## sessions (aux)

| Field         | Type     | Length / Precision | Constraints                   | Description             |
| ------------- | -------- | ------------------ | ----------------------------- | ----------------------- |
| id            | VARCHAR  | 255                | PK                            | Session id              |
| user_id       | INT      | 11                 | FK -> users(user_id) NULLABLE | Linked user             |
| ip_address    | VARCHAR  | 45                 | NULLABLE                      | IP address              |
| user_agent    | TEXT     | —                  | NULLABLE                      | Browser/agent           |
| payload       | LONGTEXT | —                  | NOT NULL                      | Session payload         |
| last_activity | INT      | 11                 | NOT NULL                      | Last activity timestamp |

---

_Last updated: 2026-05-25_
