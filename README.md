# land-survey-system

A web-based land survey and record management platform designed to simplify survey tracking, approval workflows, document management, and GIS-based land visualization.

---

## Project Overview

The **Land Survey Management System** is developed to digitize land survey operations by allowing authorized users to upload, verify, approve, and manage survey records efficiently.

The system supports multiple user roles and provides secure access to approved land records, survey documents, and mapping tools.

---

## Features

### Authentication System
- User Registration
- Secure Login
- Forgot Password
- Logout
- Session Management

### Role-Based Access
The platform supports multiple user roles:

- **Admin**
  - Manage users
  - Monitor system
  - View reports

- **Surveyor**
  - Add survey details
  - Upload land data
  - Submit survey for approval

- **Official**
  - Review submitted surveys
  - Approve or reject survey records

- **User**
  - Search approved land records
  - View survey details
  - Access PDF documents

---

## Core Functionalities

### Survey Management
- Add new survey records
- Save survey details
- Fetch survey information
- View survey status

### GIS & Mapping
- Interactive map using Leaflet.js
- GPS location tracking
- Marker clustering
- Land area measurement tool

### Document Management
- Upload PDF documents
- View land survey PDFs
- Secure file access

### Workflow Process
1. Survey uploaded by Surveyor
2. Survey data verification
3. Official approval process
4. Approved records published
5. Users can access approved surveys

---

## Additional Modules
- Task Scheduler
- Job Scheduler
- Project Tasks
- Performance Reports
- Status Tracking
- Analytics Reports

---

## Technologies Used

### Frontend
- HTML
- CSS
- JavaScript

### Backend
- PHP

### Database
- MySQL

### Libraries
- Leaflet.js
- Leaflet Marker Cluster
- Font Awesome

---

## Security Features
- Role-based authentication
- Session protection
- Approval-based record visibility
- Protected PDF access
- Data validation checks

---

## Folder Structure

```bash
land-survey-system/
│
├── auth/
│   ├── login.php
│   ├── signup.php
│   ├── logout.php
│
├── dashboards/
│   ├── admin_dashboard.php
│   ├── user_dashboard.php
│   ├── surveyor_dashboard.php
│   ├── official_dashboard.php
│
├── uploads/
│   ├── pdfs/
│   ├── photos/
│
├── db/
│   └── db_config.php
│
└── index.php

---

## LandIntel Upgrade (AI error detection, tamper detection, audit log)

1. **Database:** open phpMyAdmin -> `survey_db` -> SQL tab -> paste and run `db/landintel_upgrade.sql`.
2. **AI service:** install Python 3.9+, then
   ```
   cd ai_service
   pip install -r requirements.txt
   python app.py
   ```
   Keep it running on `http://127.0.0.1:5000` while using the app.
3. **Use it:** log in as official/admin -> *AI Error Detection* card (`dashboards/ai_analysis.php`).
   - Surveys are analysed automatically when a surveyor submits one.
   - Admin: click *Store SHA-256 for existing files* once to baseline old uploads.
   - Admin: `dashboards/audit_log.php` shows login, upload, approve/reject and report events.


---

## Ports / host configuration

All ports live in **`config.php`** (project root). Edit only that file:

- `DB_PORT` (default `3307`) – your MySQL/MariaDB port. XAMPP's default is `3306`. If the configured port refuses the connection, the app automatically retries the other common port (3306/3307).
- `LI_AI_URL` (default `http://127.0.0.1:5000/analyze`) – Flask AI service. To change the Flask port, set `LAND_AI_PORT` before `python app.py` and update `LI_AI_URL` to match.
- PHP dev server (VS Code launch config) uses `localhost:8000`.

## Survey report by email

When an official approves/rejects a survey, the report is emailed to `MAIL_TO` in `config.php` (set to `bnsahana02@gmail.com`). Set `MAIL_TO` to `''` to email each owner at their `login_id` instead. Sent with the bundled PHPMailer over SMTP.

1. In `config.php` set `MAIL_USER` and `MAIL_PASS` (or the env vars `LAND_MAIL_USER` / `LAND_MAIL_PASS`). Defaults are Gmail (`smtp.gmail.com`, port 587, TLS) - for Gmail use an **App password**, not your normal password.
2. Enable `extension=openssl` in `php.ini` (needed for TLS).
3. If XAMPP gives an SSL certificate error, set `MAIL_VERIFY_SSL` to `false` in `config.php`.

If the owner's `login_id` is not a valid email, or email is not configured, nothing is sent and the reason is shown on the approval page and written to the audit log (approval is never blocked). To re-test surveys already marked sent:
`UPDATE surveys SET report_emailed_at=NULL, status='Pending' WHERE id IN (1,2);`
