# UFOSE HRM — Employee Shift & User Management Platform

A PHP web application for managing employees, shifts, attendance, leaves, tasks, projects, payroll/salary slips, notices, meetings, and internal messaging with role-based access control.

---

## Key Features

- **Role-Based Access Control (RBAC)**: Dedicated dashboards and permissions for **Admin**, **HR**, **Accountant**, **Project Manager**, and **Employee**, including support for dual-role assignments (e.g., HR + Accountant).
- **Authentication & Security**:
  - Session-based authentication (`ufose_session`) with CSRF protection, rate limiting, and audit logging.
  - User invitation workflow, registration, and password reset.
- **Attendance & Shift Management**:
  - Configurable shift types (Morning, General, Evening, Night) with grace periods.
  - Optional geolocation tracking for clock-in/clock-out.
- **HR & Leave Management**:
  - Leave requests, approvals, and employee directory management.
- **Payroll & Accounting**:
  - Salary slip calculation, previews, and downloadable PDF generation powered by **TCPDF**.
- **Project & Task Management**:
  - Department/group assignments, project phases, priority levels, and task status tracking.
- **Collaboration & Communication**:
  - Calendar view, internal messaging, company notices, real-time notifications, and **Jitsi** meeting integration.
- **UI & Experience**:
  - Responsive Bootstrap 5 interface with dark theme styling and a session-scoped vector reveal splash screen on initial visit.

---

## Tech Stack & Requirements

- **PHP**: `>= 8.2`
- **Database**: MySQL / MariaDB (`utf8mb4`)
- **Web Server**: Apache (with `mod_rewrite` enabled) or PHP built-in server for local development
- **Required PHP Extensions**:
  - `ext-pdo` & `ext-pdo_mysql`
  - `ext-mbstring`
  - `ext-openssl`
  - `ext-json`
  - `ext-fileinfo`
  - `ext-curl`
- **Composer Dependencies** (`composer.json`):
  - `phpmailer/phpmailer` (`^6.9`) — SMTP email delivery
  - `firebase/php-jwt` (`^6.10`) — JWT token generation (Jitsi integration)
  - `vlucas/phpdotenv` (`^5.6`) — `.env` configuration loader
  - `tecnickcom/tcpdf` (`^6.7`) — PDF salary slip and report generation

---

## Project Structure

```text
UFOSE HRM/
├── app/
│   ├── Controllers/      # Request handlers per module & role
│   ├── Core/             # App bootstrap, Router, Database, Model, Session, Csrf, Helpers
│   ├── Middleware/       # Auth, Role, CSRF, and RateLimit middleware
│   ├── Models/           # Database models
│   ├── Services/         # AuditService, NotificationService
│   ├── Views/            # PHP templates, layouts, partials, and error views
│   └── routes.php        # Application route definitions
├── assets/
│   ├── css/              # Stylesheets (app.css)
│   ├── img/              # Logos, favicon, and background images
│   ├── js/               # Frontend scripts & splash animation
│   └── uploads/          # Publicly served uploads (e.g., avatars)
├── database/
│   ├── install.php       # Creates database and imports schema.sql
│   ├── schema.sql        # Full MySQL table definitions
│   └── seed.php          # Seeds default settings, shifts, and admin account
├── storage/              # Logs, private uploads, and migration lock
├── vendor/               # Composer dependencies
├── .env.example          # Environment configuration template
├── .htaccess             # Apache rewrite rules & directory protection
├── composer.json         # PHP version, extensions, and package dependencies
└── index.php             # Front controller
```

---

## Local Setup & Installation

1. **Clone / Place the Project**
   Place the project files in your web directory or local workspace.

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Configure Environment Variables**
   Copy `.env.example` to `.env` and update your database, mail, and Jitsi settings:
   ```bash
   cp .env.example .env
   ```
   Key variables in `.env`:
   ```ini
   APP_NAME="UFOSE HRM"
   APP_URL=http://localhost:8000
   APP_ENV=development
   APP_DEBUG=true

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=ufose_hrm
   DB_USER=root
   DB_PASS=
   ```

4. **Create Database & Import Schema**
   Run the database installer script:
   ```bash
   php database/install.php
   ```

5. **Seed Initial Data**
   Populate default system settings, shift types, and the default admin account:
   ```bash
   php database/seed.php
   ```
   > **Default Admin Credentials** (from `database/seed.php` — change immediately after first login):
   > - **Email**: `admin@company.com`
   > - **Password**: `adminpassword123`

6. **Run the Development Server**
   ```bash
   php -S localhost:8000
   ```
   Then open `http://localhost:8000` in your browser.

---

## Shared Hosting Deployment (e.g., InfinityFree / cPanel)

- Upload all project files **directly into `htdocs/`** (or your domain's document root), not inside a nested subfolder.
- Ensure hidden dotfiles (`.htaccess` and `.env`) are uploaded.
- Select **PHP 8.2** (or higher) in your hosting control panel.
- Update `.env` with your production `APP_URL`, database credentials, `APP_ENV=production`, and `APP_DEBUG=false`.
- Note: [`app/Core/Helpers.php`](app/Core/Helpers.php) includes automatic host/protocol detection in `getBaseUrl()` as a fallback if `APP_URL` is left pointing to `localhost`.
