Student Result Management System (SRMS)
======================================

## Overview

This project is a Student Result Management System built with `HTML`, `CSS`, `JavaScript`, and `PHP`, designed to run on `XAMPP` (Apache + MySQL + PHP).  
It provides role-based access for admins, teachers, and students to manage student records and exam results.

## Features

- Role-based login for `Admin`, `Teacher`, and `Student` (backend/login.php:1)
- Admin dashboard with key statistics and recent audit activity (frontend/admin_dashboard.php:1)
- Teacher dashboard with teacher-specific stats and recent actions (frontend/teacher_dashboard.php:1)
- Student dashboard showing the student profile and result history (frontend/student_dashboard.php:1)
- Manage students list and details (frontend/manage_students_list.php:1)
- Add new students with class/stream and auto-suggested classes from subjects (frontend/add_student.php:1)
- Manage teachers and admin users, including passwords and active status (frontend/manage_users.php:1, backend/manage_users.php:1)
- Manage subjects per class, including max and pass marks (frontend/manage_subjects.php:1)
- Enter and update marks per subject for a selected student and exam type (frontend/enter_marks.php:1, backend/enter_marks.php:1)
- Automatic calculation of total marks, percentage, grade, and pass/fail status (backend/enter_marks.php:1, backend/config.php:62)
- View all results with student information and filters by role (frontend/view_all_results.php:1)
- View detailed result sheet with subject-wise marks and summary (frontend/view_detailed_result.php:1)
- Printable result view for official printouts (frontend/print_result.php:1)
- Database diagnostics page to check schema, data, and overall health (frontend/database_diagnostic.php:1)
- Centralized database connection, sanitization, CSRF helpers, and audit logging (backend/config.php:1)

## Tech Stack

- `Frontend`: HTML, CSS, JavaScript
- `Backend`: PHP (procedural)
- `Database`: MySQL (via XAMPP)
- `Server`: Apache (XAMPP)

## Project Structure

At the root of the project you will find:

- `frontend/`  
  - `login.html` – main login page for all roles  
  - `admin_dashboard.php` – admin home/dashboard  
  - `teacher_dashboard.php` – teacher dashboard  
  - `student_dashboard.php` – student dashboard  
  - `manage_students_list.php`, `manage_subjects.php`, `manage_users.php` – management screens  
  - `enter_marks.php`, `view_all_results.php`, `view_detailed_result.php`, `print_result.php` – result-related pages  
  - `database_diagnostic.php` – basic database/connectivity diagnostics  
  - `css/styles.css` – global styles

- `backend/`  
  - `config.php` – database connection, session helpers, security utilities  
  - `login.php`, `logout.php` – authentication endpoints  
  - `add_student.php`, `edit_student.php`, `enter_marks.php` – student and marks handlers  
  - `get_student_details.php`, `get_subjects.php` – AJAX/data endpoints  
  - `manage_subjects.php`, `manage_users.php` – backend logic for admin tools  
  - `test_student_password.php` – test/utility script

## Requirements

- XAMPP (Apache + MySQL + PHP 7.4+ or PHP 8+)
- A modern web browser

## Getting Started (XAMPP)

1. Place the project folder into your XAMPP `htdocs` directory.  
   Example path:  
   `C:\xampp\htdocs\srms1 - backup`

2. Start `Apache` and `MySQL` from the XAMPP Control Panel.

3. Open phpMyAdmin in your browser:  
   `http://localhost/phpmyadmin`

4. Create the database:
   - Create a database named `srms_db` (this matches `backend/config.php`).

5. Create the required tables:
   - Add tables for users, students, subjects, marks, and any other entities your version of the project needs.
   - Check the PHP files in `backend/` to see exactly which tables and columns are expected.

6. Configure database credentials (if needed):
   - Open `backend/config.php`.
   - Adjust the constants if your XAMPP setup uses different credentials:
     - `DB_HOST` (default `localhost`)
     - `DB_USER` (default `root`)
     - `DB_PASS` (default empty password)
     - `DB_NAME` (default `srms_db`)

7. Access the application:
   - Go to `http://localhost/srms1 - backup/frontend/login.html` in your browser.

## Default Login Accounts

From `frontend/login.html`, the demo credentials are:

- Admin:  
  - Username: `admin`  
  - Password: `admin123`

- Teacher:  
  - Username: `teacher1`  
  - Password: `admin123`

- Student:  
  - Roll Number: `S001`  
  - Password: `student123`

Make sure corresponding records exist in your database tables (users/students) so that these demo accounts can log in.

## Security Notes

- Authentication and session handling are centralized through `backend/config.php` and `backend/login.php`.
- `config.php` also includes helper functions such as `sanitize_input`, `verify_session`, `check_role`, and basic CSRF token utilities.
- For production use, update default passwords, enforce stronger password policies, and restrict access to diagnostic or test scripts like `database_diagnostic.php` and `test_student_password.php`.

## Customization

- Update `frontend/css/styles.css` to change the visual style.
- Modify dashboard and management pages in `frontend/` to add or remove features.
- Extend backend logic in `backend/` to support more complex grading rules, additional reports, or integrations.

