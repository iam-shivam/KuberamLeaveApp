<div align="center">

# 📋 Kuberam Infotech - Employee Leave Management System

**An Enterprise, Role-Based Employee Onboarding, Attendance & Leave Management Solution built with PHP & MySQL.**

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B%20%7C%207.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%7C%208.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![MariaDB](https://img.shields.io/badge/MariaDB-10.4%2B-003545?style=for-the-badge&logo=mariadb&logoColor=white)](https://mariadb.org/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-3.3.7-563D7C?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active%20%26%20Production%20Ready-brightgreen?style=for-the-badge)](#-running-the-application)

---

[Overview](#-overview) •
[Key Features](#-key-features) •
[System Architecture](#-system-architecture) •
[Default Credentials](#-default-credentials) •
[Database & Migration Setup](#-database--migration-setup) •
[Configuration](#-configuration) •
[Running the Application](#-running-the-application) •
[Verification & Testing](#-verification--testing) •
[Project Structure](#-project-structure)

</div>

<br/>

## 🌟 Overview

The **Kuberam Infotech Employee Leave Management System** (Online Leave Management Application) is a comprehensive web application engineered to streamline employee onboarding, leave allocation tracking, multi-tiered approval workflows, holiday calculations, document attachments, leave cancellation requests, and automated monthly accruals.

Designed for enterprise governance and seamless HR administration, the system removes manual paperwork through real-time balance calculations, audit ledgers, email notifications, and printable application records.

---

## ⚡ Key Features

### 👥 Multi-Tier Role-Based Access Control (RBAC)
- **Super Administrator (Role 1)**: Complete administrative control, system settings, global leave policy configurations, role permission assignments, and comprehensive user management.
- **Admin / HR Manager (Role 2)**: Employee onboarding verification, department & designation management, leave credit allocations, final leave approvals, and employee records.
- **Recommending Officer / Supervisor (Role 3)**: Review department staff leave applications, evaluate remaining leave balances, add formal recommendations, and monitor team availability.
- **General Employee (Role 4)**: Employee onboarding completion, leave request submission with delegate assignment, document upload, status tracking, leave cancellation requests, and profile maintenance.

### 🌴 Dynamic Leave Allocation & Automated Accrual Engine
- **Flexible Leave Types**: Supports Casual Leave, Sick Leave, Earned Leave, Maternity Leave, Paternity Leave, and custom leave types with configurable rules (Paid/Unpaid, Gender-specific, Max days, Attachment required, Carry-forward rules).
- **Automated Monthly Accruals**: Automated monthly leave credit processing (`processMonthlySickLeaveAllocations()`) with maximum balance capping.
- **Leave Ledger & Audit Trail**: Full transaction history recorded in `leave_credits_ledger` detailing credits, debits, monthly accruals, carry-forwards, reserved days, and available balances.

### 📅 Holiday & Weekend-Aware Business Day Calculation
- **Intelligent Net Days**: Computes actual working leave days by excluding weekends (including Saturday holiday rules) and public holidays defined in the system calendar (`HolidayModel.php`).
- **Overlapping Prevention**: Validates dates against existing pending/approved requests to prevent multi-booking conflicts.

### 📑 Employee Onboarding Wizard & Document Management
- **Onboarding Workflow**: Guided step-by-step onboarding process (`INCOMPLETE` → `COMPLETED`) for new hires to submit personal details, bank information, and emergency contacts.
- **Document Attachments**: Attach supporting documents (e.g., medical certificates) for leave requests and view/manage uploaded documents in employee profiles.
- **Leave Cancellation Workflow**: Formal submission and approval workflow for cancelling previously requested or approved leaves.

### 📧 Notifications & System Verification
- **Email Alerts**: Automatic email notifications sent via SMTP (SwiftMailer) for application submissions, recommendations, approvals, and status updates.
- **In-App Notifications**: Real-time unread alert counters and activity logs for users.
- **Automated Verification Suite**: Built-in CLI test suite (`tests/verify_leave_system.php`) for regression testing system settings, net day math, overlap detection, accruals, and notifications.

---

## 🏗️ System Architecture

```mermaid
graph TD
    A[User Client Browser] -->|HTTP POST/GET| B[Index / Front Router]
    B -->|Authentication & Session Check| C[PHP MVC Controllers]
    C -->|RBAC & Business Logic| D[PHP Models]
    D -->|MySQLi Driver| E[(MySQL / MariaDB Database)]
    C -->|SMTP Protocol| F[SwiftMailer Email Gateway]
    C -->|Renders UI| F2[Bootstrap 3 Views & Templates]
```

### Multi-Tier Approval & Leave Workflow

```mermaid
sequenceDiagram
    autonumber
    actor Emp as Employee
    actor Rec as Recommending Officer
    actor Adm as HR Admin
    participant DB as MySQL Database
    participant Mail as Email Service

    Emp->>DB: Submit Leave Request (Dates, Standby Delegate, Attachments)
    DB-->>Mail: Dispatch Alert to Recommending Officer
    Rec->>DB: Review Request & Add Recommendation (Recommended / Rejected)
    DB-->>Mail: Dispatch Alert to HR Admin
    Adm->>DB: Final Approval / Rejection
    DB->>DB: Update Leave Balance Ledger & Credit Logs
    DB-->>Mail: Send Final Status Email to Employee
    DB-->>Emp: Balance Updated & Notification Dispatched
```

---

## 🔑 Default Login Credentials

> [!IMPORTANT]
> The application includes pre-seeded demonstration accounts for all system roles initialized via [database/safe_seeder.php](file:///c:/xampp/htdocs/onlineLeaveManagementApplication/database/safe_seeder.php).

| Role | Employee Code / Username | Password | Email Address | Access Level |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | `BOE0001` | `7359414155V&vinay` | `vinaypatel.vp4141@gmail.com` | Global System Access & Configuration |
| **Admin / HR Manager** | `BOE0002` | `8155943833J&jay` | `jmehta721@gmail.com` | Onboarding, Credits & Final Approvals |
| **Test Employee** | `BOE0003` | `Shivam@123` | `shivam.makwana@kuberaminfotech.com` | Onboarding, Leave Applications & Status |
| **Fresh Copy Legacy Admin** | `Administrator` | `admin` | - | Initial Administrative Setup |

---

## 🗄️ Database & Migration Setup

### 1. Database Creation & Base Schema
Start your MySQL server (via XAMPP or MySQL CLI) and execute:

```powershell
# Create database
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS leaveapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import baseline SQL schema & data
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root leaveapp < database\leaveapp.sql"
```

### 2. DDL Migrations & Enterprise Seeder
Run the safe seeder script to apply schema migrations (`migration_*.sql`) and populate production default roles:

```powershell
# Execute CLI Seeder
C:\xampp\php\php.exe database\safe_seeder.php
```

Alternatively, you can manually run the DDL migration scripts located in `database/`:
- `migration_employee_rbac_onboarding.sql` — RBAC & Onboarding tables
- `migration_centralized_leave_management.sql` — Centralized leave allocations & ledger
- `migration_leave_cancellation_documents.sql` — Leave cancellation & document uploads

---

## ⚙️ Configuration

### Database Credentials Configuration
Database connection parameters can be configured in [config/database.php](file:///c:/xampp/htdocs/onlineLeaveManagementApplication/config/database.php) or [.env.example](file:///c:/xampp/htdocs/onlineLeaveManagementApplication/.env.example):

```php
// config/database.php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'leaveapp');
```

Production environments dynamically fall back to Hostinger/Environment configurations inside [model/ConnectionModel.php](file:///c:/xampp/htdocs/onlineLeaveManagementApplication/model/ConnectionModel.php).

### SMTP Email Configuration
SMTP notification settings are managed in `config/smtp_config.php` or using environment variables as demonstrated in `.env.example`:

```ini
SMTP_HOST=smtp.gmail.com
SMTP_PORT=465
SMTP_ENCRYPTION=ssl
SMTP_USERNAME=kuberaminfotech@gmail.com
SMTP_PASSWORD="your_app_password"
```

---

## 🚀 Running the Application

### Option 1: Built-in PHP Development Server (Recommended for local dev)

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t c:\xampp\htdocs\onlineLeaveManagementApplication
```

Access in your web browser at: **`http://127.0.0.1:8000`**

### Option 2: Apache via XAMPP

1. Place the project directory at `C:\xampp\htdocs\onlineLeaveManagementApplication`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Access in your web browser at: **`http://localhost/onlineLeaveManagementApplication/`**

---

## 🧪 Verification & Testing

The repository contains an automated verification suite to validate system operations, database integrity, net day logic, and leave allocation models:

```powershell
C:\xampp\php\php.exe tests\verify_leave_system.php
```

**Verified Test Scenarios:**
- ✅ System Settings Retrieval & Default Cap Rules
- ✅ Net Leave Days Math (excluding holidays & weekend rules)
- ✅ Leave Credit Balance Summary (Total, Used, Reserved, Available)
- ✅ Overlapping Date Conflict Checks
- ✅ Monthly Sick/Earned Leave Allocation Trigger (`processMonthlySickLeaveAllocations()`)
- ✅ Notification Creation & Unread Count Calculation

---

## 📁 Project Structure

```
onlineLeaveManagementApplication/
├── 📂 assets/              # Bootstrap 3.3.7, FontAwesome 4, jQuery, CSS & JS assets
├── 📂 config/              # Central configuration files
│   ├── EmailNotificationHelper.php  # Email dispatch helper
│   ├── app_config.php               # General app metadata
│   ├── database.php                 # Database credentials
│   └── smtp_config.php              # SMTP mailer credentials
├── 📂 controller/          # Application MVC Controllers
│   ├── AddDepartmentController.php
│   ├── AddDesignationController.php
│   ├── AddEmployeeController.php
│   ├── DocumentController.php
│   ├── GetEmployeeDetailsController.php
│   ├── HolidayController.php
│   ├── LeaveAllocationController.php
│   ├── LeaveApplicationController.php
│   ├── LeaveCreditController.php
│   ├── LeaveDocumentController.php
│   ├── LeaveTypeController.php
│   ├── LoginController.php
│   ├── LogoutController.php
│   ├── OnboardingController.php
│   ├── RoleController.php
│   ├── UserController.php
│   └── vendorSwiftMailerController.php
├── 📂 database/            # SQL dumps, migrations, and database seeders
│   ├── migration_centralized_leave_management.sql
│   ├── migration_employee_rbac_onboarding.sql
│   ├── migration_leave_cancellation_documents.sql
│   ├── safe_seeder.php               # CLI enterprise seeder
│   ├── seed.php                      # Web seeder
│   ├── leaveapp.sql                  # Primary database schema dump
│   └── kuberam_leaveapp_complete_hostinger.sql
├── 📂 model/               # Data Access & Database Models
│   ├── ConnectionModel.php           # Database connection handler
│   ├── DbOperationModel.php          # Generic database helper
│   ├── EmployeeModel.php
│   ├── HolidayModel.php              # Holiday & net day logic
│   ├── LeaveAllocationModel.php
│   ├── LeaveApplicationModel.php
│   ├── LeaveCreditModel.php          # Balance & ledger manager
│   ├── LeavePolicyModel.php
│   ├── LeaveTypeModel.php
│   ├── NotificationModel.php         # In-app notifications
│   ├── OnboardingModel.php
│   ├── RbacModel.php                 # Dynamic role permissions
│   └── SystemSettingModel.php
├── 📂 tests/               # Automated test scripts
│   └── verify_leave_system.php       # Verification test suite
├── 📂 uploads/             # Storage for leave attachments & documents
├── 📂 vendor/              # Third-party dependencies (SwiftMailer)
├── 📂 view/                # Front-end UI Views & Templates
│   ├── Applications.php              # Leave applications dashboard
│   ├── EmployeeDocuments.php         # Document management view
│   ├── HolidayCalendar.php           # Holiday calendar management
│   ├── LeaveApplication.php          # Leave submission form
│   ├── LeaveAuditHistory.php         # Leave audit log
│   ├── LeaveLedger.php               # Employee credit ledger view
│   ├── ListEmployee.php              # Employee management list
│   ├── ListOfUserBlood.php           # Emergency blood donor directory
│   ├── ManageCredits.php             # Leave credit allocation tool
│   ├── ManageLeaveTypes.php          # Leave type administration
│   ├── ManageRoles.php               # RBAC permission manager
│   ├── Onboarding.php                # Onboarding wizard form
│   ├── RecomandedApplications.php    # Recommendation queue
│   ├── SystemSettings.php            # Global settings view
│   ├── UserProfile.php               # User profile settings
│   └── printApplication.php          # Printable application view
├── .env.example            # Environment configuration template
├── index.php               # Application entry point & login portal
├── test_saturday_holidays.php # Saturday holiday rule test helper
└── README.md               # System documentation
```

---

## 🛠️ Tech Stack

- **Backend**: PHP 8.2+ / PHP 7.4+ (OOP & Procedural Architecture)
- **Database**: MySQL 5.7+ / MariaDB 10.4+ (MySQLi Connection Driver)
- **Frontend**: HTML5, CSS3, JavaScript (ES6), jQuery 1.11.1
- **UI Framework**: Bootstrap 3.3.7, Font Awesome 4
- **Mailing Engine**: SwiftMailer (SMTP over SSL/TLS)

---

<div align="center">

Crafted for efficient office leave management and HR operations.

</div>
