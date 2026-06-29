# Student Management System
**Core PHP + MySQL | Internship Project**

---

## 🚀 Quick Setup

### 1. Requirements
- PHP 7.4+ (with MySQLi extension)
- MySQL 5.7+ / MariaDB
- Apache / Nginx (XAMPP / WAMP / Laragon recommended)

### 2. Copy Project
Place the `student-management-system` folder inside your web root:
- XAMPP → `htdocs/student-management-system`
- WAMP  → `www/student-management-system`

### 3. Import Database
Open **phpMyAdmin** (or your MySQL client) and run:
```
database/student_portal.sql
```
This creates the database, all tables, and inserts default credentials.

### 4. Configure DB Connection
Edit `includes/db.php` if your credentials differ:
```php
$host     = "localhost";
$user     = "root";
$password = "";          // change if you set a MySQL password
$database = "student_portal";
```

### 5. Open in Browser
```
http://localhost/student-management-system/auth/login.php
```

---

## 🔑 Default Credentials

| Role    | Username / Email       | Password    |
|---------|------------------------|-------------|
| Admin   | `admin`                | `admin123`  |
| Student | `student@example.com`  | `student123`|

---

## 📁 Folder Structure

```
student-management-system/
├── admin/
│   ├── dashboard.php       ← Admin dashboard with stats
│   ├── students.php        ← List + search all students
│   ├── add_student.php     ← Add a new student (with file upload)
│   ├── edit_student.php    ← Edit student details + replace photo
│   ├── view_student.php    ← View full student profile
│   └── delete_student.php  ← Delete student + removes image file
├── auth/
│   ├── login.php           ← Unified login (admin + student)
│   ├── logout.php          ← Destroys auth token + cookie
│   ├── forgot_password.php ← Generate password reset link
│   └── reset_password.php  ← Reset password via token
├── student/
│   ├── dashboard.php       ← Student home
│   └── profile.php         ← Student can update phone/address/photo
├── includes/
│   ├── db.php              ← Database connection
│   ├── config.php          ← Site-wide constants
│   ├── functions.php       ← validateImage, cleanInput, showError/Success…
│   ├── token_auth.php      ← Token issuance, validation, destruction
│   ├── admin_auth.php      ← Protect admin pages
│   ├── student_auth.php    ← Protect student pages
│   ├── admin_sidebar.php   ← Reusable admin layout (sidebar + topbar)
│   └── admin_sidebar_close.php
├── assets/
│   └── css/style.css       ← Custom CSS (no Bootstrap dependency)
├── uploads/                ← Profile images stored here
└── database/
    └── student_portal.sql  ← Full DB schema + seed data
```

---

## 🔐 Authentication Flow

1. User selects role (Admin / Student) on login page and submits credentials.
2. Server validates username/email + bcrypt password hash.
3. On success, a **random 64-char hex token** is inserted into `auth_tokens` with a 24-hour expiry.
4. Token is stored in an **HttpOnly cookie** (`auth_token`).
5. Every protected page calls `getAuthUser()`, which looks up the cookie value in the DB and checks expiry.
6. Role mismatch (student accessing admin page) returns **"Unauthorized Access"**.
7. Logout deletes the token from DB and clears the cookie.

---

## 🖼️ File Upload Handling

- Images are stored in `uploads/`
- Filename is renamed: `student_{timestamp}_{random}.{ext}`
- Validation checks:
  - Allowed extensions: `jpg`, `jpeg`, `png`
  - MIME type verified with `mime_content_type()`
  - Max size: **5 MB**
- On delete/replace, old file is removed with `unlink()`

---

## ✅ Validation Summary

| Layer    | Checks |
|----------|--------|
| Frontend | Required fields, email format, password `minlength`, file `accept` |
| Backend  | `empty()` checks, `filter_var(FILTER_VALIDATE_EMAIL)`, password length, duplicate email, image ext + MIME + size |

---

## 🔒 Security

- All passwords hashed with `password_hash()` / verified with `password_verify()`
- All DB queries use **prepared statements** (MySQLi) — no SQL injection possible
- User input sanitized with `htmlspecialchars()` + `trim()`
- Direct URL access blocked by auth checks on every protected page
- Cookies are `HttpOnly` + `SameSite=Strict`

---

## ⭐ Bonus Features Implemented

1. **Token-based authentication** — stateless cookie tokens stored in DB instead of plain sessions
2. **Forgot Password / Reset Password** — token-based reset link with 1-hour expiry

---
