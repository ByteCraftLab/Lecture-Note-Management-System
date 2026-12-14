# Lecture Notes Management Portal - Documentation & Installation Guide

Welcome to the **Lecture Notes Management Portal**, a professional, highly secure, and responsive web portal built from scratch using **PHP 8+**, **MySQL**, **HTML5**, **CSS3**, and **Bootstrap 5**.

This portal has been developed without any external PHP frameworks, adhering to standard modular architectural patterns, ensuring robust security mitigations and clear maintainability. It is perfect for a university project defense.

---

## 🔑 Default Administrator Credentials
For initial deployment and grading, a default administrator is auto-seeded upon database initialization:
- **Email**: `admin@university.edu`
- **Password**: `AdminPassword123`

---

## 🛠️ Installation & Setup Guide

### Prerequisites
1. **PHP 8.0+** installed on your system.
2. **MySQL / MariaDB 5.7+** database server.
3. A local server manager like **XAMPP**, **WAMP**, **MAMP**, or a standalone **Apache + PHP + MySQL** installation.

### Step 1: Copy Codebase to Web Directory
Copy the entire `lecture_notes_portal` directory into your server's public root:
- For XAMPP (Windows): `C:\xampp\htdocs\lecture_notes_portal`
- For Linux/macOS: `/var/www/html/lecture_notes_portal` or equivalent.

### Step 2: MySQL Database Initialization
You can set up the database in **two ways**:

#### Option A: Zero-Config Automatic Setup (Recommended)
1. Ensure your local MySQL server is running on `localhost:3306` with username `root` and password `` (empty).
2. Open your web browser and navigate to `http://localhost/lecture_notes_portal/index.php`.
3. The system will **automatically detect** the missing database, run the `database/schema.sql` installation script, configure the tables, and seed the default Admin user. It will also create `/uploads/notes/` and `/uploads/profiles/` folders with proper access restrictions.

#### Option B: Manual Setup (via phpMyAdmin or CLI)
1. Log into your MySQL server (via `phpMyAdmin` or command-line client).
2. Create a new database named `lecture_notes_db` with `utf8mb4_unicode_ci` collations:
   ```sql
   CREATE DATABASE `lecture_notes_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the SQL schema file located at `database/schema.sql`.

*Note: If your local database username, password, or port is different, edit the definition constants inside `config/database.php`.*

---

## 📁 Project Folder Structure

```
lecture_notes_portal/
│
├── config/                  # Core System configurations & library helpers
│   ├── database.php         # PDO DB configuration and zero-config table installer
│   └── helpers.php          # Escape tools, session controls, upload checkers, CSRF tokens
│
├── database/                # Database architecture scripts
│   └── schema.sql           # Database schema SQL containing structured tables
│
├── includes/                # Shared layout components
│   ├── header.php           # Meta-tags, navbar, theme toggles, check authorizations
│   ├── sidebar.php          # Responsive navigation menu items mapped by roles
│   └── footer.php           # Closing wrappers, Bootstrap Javascript libraries
│
├── assets/                  # CSS styles and front-end scripts
│   ├── css/
│   │   └── style.css        # Theme stylesheet (transitions, glassmorphism, dark/light theme)
│   └── js/
│       └── main.js          # Dark theme toggle, client validations, alert closures, AJAX search
│
├── auth/                    # Sign In and account registrations
│   ├── login.php            # Secure login form with session hijack validations
│   ├── register.php         # Student registration page (validates matching emails/passwords)
│   └── logout.php           # Terminates session, clears cookies, logs out audit trail
│
├── admin/                   # Administrator Module Pages
│   ├── dashboard.php        # Metric card summary, Chart.js metrics, audit trail logs
│   ├── users.php            # Users CRUD (creation of lecturers, students, admins)
│   ├── courses.php          # Academic Course CRUD (CSC101, CSC203)
│   └── assignments.php      # Course-Lecturer mapping & Student enrollment registers
│
├── lecturer/                # Lecturer Module Pages
│   ├── dashboard.php        # Summary count logs, download statistics, teaching load
│   └── notes.php            # Lecture notes PDF CRUD (file uploads & physical removals)
│
├── student/                 # Student Module Pages
│   ├── dashboard.php        # List registered courses, recent uploads checklist
│   └── notes.php            # Browse available lecture notes with filters & downloads
│
├── uploads/                 # File storage target directories (automatically protected)
│   ├── notes/               # Target folder for PDF lecture documents (.htaccess protected)
│   └── profiles/            # Target folder for user profile picture uploads (.htaccess protected)
│
├── download.php             # Secure gateway to stream PDF files (prevents directory traversals)
├── profile.php              # Personal Profile settings (change password & upload avatars)
└── README.md                # System Documentation (this file)
```

---

## 🛡️ Implemented Security Architecture

This portal has been built to exceed standard university project requirements by implementing industry-standard security mitigations:

1. **SQL Injection Prevention**:
   - Every single database interaction is processed using **PDO Prepared Statements** with bound parameters. Zero raw input variables are concatenated into SQL strings.
2. **Cross-Site Scripting (XSS) Prevention**:
   - All dynamic output rendered in the HTML view is wrapped in the custom `e()` helper function, which uses `htmlspecialchars($data, ENT_QUOTES, 'UTF-8')`. This blocks JavaScript injection attempts.
3. **CSRF Mitigation (Cross-Site Request Forgery)**:
   - Form operations (login, registration, password edits, and deletions) require a cryptographically secure token. The token is generated via `random_bytes(32)`, stored in the session, and checked upon form submissions.
4. **Session Hijacking Mitigation**:
   - Session cookies are configured with `HttpOnly` and `SameSite=Strict` options. Upon login, `session_regenerate_id(true)` is triggered to change the active session identifier.
5. **Session Inactivity Timeout**:
   - Accounts are automatically logged out after **15 minutes** (900 seconds) of inactivity. Active log activity records are stored in the database audits table.
6. **Path Traversal Protection**:
   - File downloads are channeled through `download.php` using the clean filename check `basename($filename)`. Directly writing relative paths (e.g. `../../etc/`) returns an access denied error.
7. **Secure File Upload Constraints**:
   - Lecturers can only upload files with the `.pdf` extension. The MIME type is checked at runtime using PHP `finfo` / `mime_content_type()`.
   - Maximum upload size is restricted to **20MB**.
   - Filenames are randomized with a cryptographically secure hex prefix, preventing attackers from overwriting server files or executing malicious scripts.
8. **Malicious Script Execution Prevention in Uploads Directory**:
   - Apache configurations (`.htaccess` files) are automatically written to `/uploads/notes/` and `/uploads/profiles/`. This disables script engines, ensuring that even if a php file bypasses upload validation, Apache refuses to execute it, returning it as a static download instead.

---

## 📊 Database Schema Relationships

```
┌──────────────┐
│    users     │
└──────┬───────┘
       │ 1
       ├─────────────────────────┐
       │ 1:M (Foreign Key)       │ 1:M (Foreign Key)
       ▼                         ▼
┌──────────────┐          ┌──────────────┐
│lecturer_cours│          │student_course│
└──────┬───────┘          └──────┬───────┘
       │ M                       │ M
       │ M:1 (Foreign Key)       │ M:1 (Foreign Key)
       ├─────────────────────────┘
       ▼
┌──────────────┐
│   courses    │
└──────┬───────┘
       │ 1
       │ 1:M (Foreign Key)
       ▼
┌──────────────┐
│lecture_notes │
└──────────────┘
```

- **`users` Table**: Master account table containing credentials, hashed passwords, roles (`admin`, `lecturer`, `student`), and profile pictures.
- **`courses` Table**: Master list of academic courses containing unique course codes (e.g. CSC203).
- **`lecturer_courses` Table**: Pivot table representing the many-to-many relationship mapping courses to lecturers. Unique constraint on `(lecturer_id, course_id)` prevents duplicates.
- **`student_courses` Table**: Pivot table mapping enrolled courses to students. Unique constraint on `(student_id, course_id)` prevents duplicates.
- **`lecture_notes` Table**: Tracks uploaded notes. Connected via one-to-many relationship to `courses` and `users`.
- **`activity_logs` Table**: Tracks session audits. Cascades on `user_id` removal by setting the identifier field to `NULL`, maintaining history log records without database constraint errors.
