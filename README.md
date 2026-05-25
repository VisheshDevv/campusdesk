# CampusDesk — Education Management System

A full-featured school administration portal built with PHP, MySQL, and Tailwind CSS.

## Features

- **Student Management** — Add, edit, delete, and search student records with photo upload
- **Class Management** — Create and manage classes with section support
- **Notice Board** — Internal and public notice management
- **Reports** — Date-range filtered reports with CSV and PDF export (via FPDF)
- **Admin Profile** — Edit profile and change password with strength validation
- **Secure Auth** — bcrypt password hashing, session regeneration on login/logout, CSRF-protected deletes

## Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 8.x                           |
| Database   | MySQL (via PDO with prepared stmts)|
| Frontend   | Tailwind CSS, Font Awesome, SweetAlert2 |
| PDF Export | FPDF                              |
| Server     | Apache (XAMPP for local dev)      |

## Local Setup

### Prerequisites
- XAMPP (PHP 8.x + MySQL)
- Git

### Steps

```bash
# 1. Clone into htdocs
git clone https://github.com/YOUR_USERNAME/campusdesk.git C:/xampp/htdocs/campusdesk

# 2. Create the .env file from the example
cp .env.example .env
# Edit .env with your DB credentials

# 3. Create the database
# Open http://localhost/phpmyadmin → create database 'education'
# Import schema.sql in phpMyAdmin (creates all tables + default admin)

# 4. Create the images folder
mkdir images

# 5. Copy fpdf library
# Download from https://fpdf.org and place in fpdf/

# 6. Open in browser
# http://localhost/campusdesk/
#
# Default admin login: username `admin` / password `admin` (change immediately)
```

## Security Notes

- Passwords are hashed with `bcrypt` (`PASSWORD_BCRYPT`)
- All DB queries use PDO prepared statements — no raw interpolation
- Delete operations require a POST request + CSRF token
- Image uploads are validated by extension AND MIME type
- PHP execution is blocked in the `images/` upload directory via `.htaccess`
- `.env` and `includes/dbconnection.php` are in `.gitignore` — never committed

## Modifications from Base Template

This project started from an open-source PHP education template and has been significantly modified:

- Rebranded completely to CampusDesk
- Security overhaul: MD5 → bcrypt, CSRF protection, secure cookies, session regeneration
- Added FPDF-based PDF export
- Added CSV export
- Migrated to Tailwind CSS UI with SweetAlert2 dialogs
- Fixed broken image extension validation (now uses `pathinfo()` + MIME check)
- Replaced GET-based deletes with POST + CSRF token pattern
- Centralised auth guard (`includes/auth_guard.php`)
- Environment-based config via `.env`

## Deployment

See [Railway](https://railway.app) for free PHP + MySQL hosting with Docker support.
