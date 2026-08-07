<div align="center">

# 📋 Online Leave Management Application

**A comprehensive, role-based Employee Leave Management System built with PHP and MySQL.**

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B%20%7C%207.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%7C%208.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-3.3.7-563D7C?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active%20%26%20Running-brightgreen?style=for-the-badge)](#-running-the-application)

---

[Key Features](#-key-features) •
[System Architecture](#-system-architecture) •
[Default Credentials](#-default-credentials) •
[Quick Start](#-quick-start) •
[Database Setup](#-database-setup) •
[Project Structure](#-project-structure)

</div>

<br/>

## 🌟 Overview

The **Online Leave Management Application** streamlines and automates the entire employee leave request lifecycle. Designed for modern offices and institutions, it eliminates tedious paperwork by providing real-time leave tracking, a multi-tier approval workflow (Employee → Recommending Officer → Admin Approver), emergency delegate assignment, and printable leave records.

---

## ⚡ Key Features

### 👥 Role-Based Access Control (RBAC)
- **Administrator / HR Manager**: Complete system oversight, employee onboarding, department & designation setup, final leave approvals, and employee profile management.
- **Recommending Officer / Supervisor**: Review incoming leave requests from department staff, evaluate remaining balances, and add formal recommendations.
- **Employee**: Submit leave applications with custom date ranges, track live application status, view dynamic leave balances, and select emergency stand-by colleagues.

### 🌴 Intelligent Leave Balance Management
- Tracks multiple leave types out-of-the-box:
  - 🟢 **Casual Leave** (18 Days)
  - 🟡 **Sick Leave** (10 Days)
  - 🔵 **Earned Leave** (15 Days)
  - 🟣 **Maternity Leave** (180 Days)
- Automatic remaining day calculations and validation against requested duration.

### 📄 Digital Records & Printing
- **Printable Leave Applications**: Standardized print layout (`printApplication.php`) ready for physical archiving or official signatures.
- **Employee Blood Group Directory**: Searchable directory of staff members categorized by blood type for workplace emergency preparedness.
- **Audit History Log**: Preserves historical leave submissions in `employeeleaveapplicationdetails_history` for compliance.

---

## 🏗️ System Architecture

```mermaid
graph TD
    A[User Client Browser] -->|HTTP POST/GET| B[Index / View Controllers]
    B -->|Authenticate & Route| C[PHP MVC Controllers]
    C -->|Queries & Operations| D[PHP Models]
    D -->|MySQLi Database Driver| E[(MySQL / MariaDB Database)]
    C -->|Renders UI| F[Bootstrap Views & Forms]
```

### Approval Workflow

```mermaid
sequenceDiagram
    autonumber
    actor Emp as Employee
    actor Rec as Recommending Officer
    actor Adm as System Admin
    participant DB as MySQL Database

    Emp->>DB: Submit Leave Application (Specify Dates & Emergency Contact)
    DB-->>Rec: Application Notification / Pending List
    Rec->>DB: Review & Add Recommendation (Recommended / Rejected)
    DB-->>Adm: Pending Final Approval List
    Adm->>DB: Approve Application
    DB-->>Emp: Balance Updated & Final Status Active
```

---

## 🔑 Default Login Credentials

> [!IMPORTANT]
> The database contains pre-configured demonstration accounts for testing each user role.

| Role | Office Code / Username | Password | Access Level |
| :--- | :--- | :--- | :--- |
| **Administrator** | `BOE0001` | `123` | Full Administrative Privileges |
| **Recommending Officer** | `PRE0001` | `123` | Application Recommendation & Review |
| **General Employee** | `BOE0002` | `123` | Leave Application & Status View |
| **Fresh Copy Admin** | `Administrator` | `admin` | Initial System Administrator |

---

## 🚀 Running the Application

### Option 1: Built-in PHP Web Server (Quickest)

You can launch the application instantly using PHP's built-in development server.

1. **Start the local server**:
   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t c:\xampp\htdocs\onlineLeaveManagementApplication
   ```
2. **Access in Browser**:
   Open your browser and navigate to:
   ```
   http://127.0.0.1:8000
   ```

---

### Option 2: Running via XAMPP Apache Server

1. Ensure the project directory is located in `C:\xampp\htdocs\onlineLeaveManagementApplication`.
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open your browser and navigate to:
   ```
   http://localhost/onlineLeaveManagementApplication/
   ```

---

## 🗄️ Database Setup & Configuration

### Automated / Command-Line Setup

1. **Start MySQL Service** (via XAMPP Control Panel or command line).
2. **Create Database & Import Schema**:
   ```powershell
   # Create database
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS leaveapp;"

   # Import schema and sample data
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root leaveapp < database\leaveapp.sql"
   ```

### Connection Configuration

Database connection settings are configured in [model/ConnectionModel.php](file:///c:/xampp/htdocs/onlineLeaveManagementApplication/model/ConnectionModel.php):

```php
$serverName = "localhost";
$userName   = "root";
$password   = ""; // Automatic fallback to "root" if configured
$dbname     = "leaveapp";
```

---

## 📁 Project Structure

```
onlineLeaveManagementApplication/
├── 📂 assets/              # Bootstrap 3, FontAwesome, jQuery, Custom Styles
├── 📂 controller/          # Business logic controllers
│   ├── AddDepartmentController.php
│   ├── AddEmployeeController.php
│   ├── LeaveApplicationController.php
│   ├── LoginController.php
│   └── UserController.php
├── 📂 model/               # Database Models & Connections
│   ├── ConnectionModel.php
│   ├── DbOperationModel.php
│   ├── EmployeeModel.php
│   └── LeaveApplicationModel.php
├── 📂 view/                # Application Views & UI Templates
│   ├── Applications.php
│   ├── LeaveApplication.php
│   ├── ListEmployee.php
│   ├── ListOfUserBlood.php
│   ├── UserProfile.php
│   └── printApplication.php
├── 📂 database/            # SQL dumps & Database Schemas
│   ├── leaveapp.sql
│   └── leaveapp_[fresh_copy_administrator_admin].sql
├── 📂 documentation/       # Project requirements & documentation
├── index.php               # Login Portal & Application Entry point
└── README.md               # Project documentation
```

---

## ⚙️ Tech Stack & Dependencies

- **Backend**: PHP 8.2+ / PHP 7.x (Procedural & Object-Oriented blend)
- **Database**: MySQL / MariaDB (MySQLi driver)
- **Frontend**: HTML5, CSS3, JavaScript, jQuery 1.11.1
- **UI Framework**: Bootstrap 3.3.7, Font Awesome 4
- **Email Service**: SwiftMailer vendor integration

---

## 🤝 Contributing & Support

1. Fork the Repository.
2. Create a Feature Branch (`git checkout -b feature/AmazingFeature`).
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`).
4. Push to the Branch (`git push origin feature/AmazingFeature`).
5. Open a Pull Request.

---

<div align="center">

Crafted for efficient office leave management.

</div>
