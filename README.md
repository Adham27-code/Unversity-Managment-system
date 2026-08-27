# University Management System

A complete university management system (Full Stack) built with PHP + MySQL, featuring a unified design across three dashboards: **Admin**, **Doctor**, **Student**.

## Installation (XAMPP)

1. Copy the entire `university_management` folder to:
   ```
   C:\xampp\htdocs\university_management
   ```
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin**: `http://localhost/phpmyadmin`
4. Import the `database.sql` file (this will automatically create the database, tables, and sample data).
5. Open your browser at:
   ```
   http://localhost/university_management/
   ```

## Sample Accounts (Seed Data)

The password for all the following accounts is: **123456**

| Role | Email | Password |
|---|---|---|
| Admin | admin@university.com | 123456 |
| Doctor | ahmed.samir@university.com | 123456 |
| Student | mona.khaled@university.com | 123456 |

## Project Structure

```
university_management/
├── config/
│   └── database.php          # Database connection
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── admin/
│   ├── dashboard.php         # General statistics
│   ├── students.php          # Student CRUD
│   ├── doctors.php           # Doctor CRUD
│   ├── courses.php           # Course CRUD + doctor assignment
│   └── departments.php       # Department CRUD
├── doctor/
│   ├── dashboard.php
│   ├── courses.php           # Courses taught by the doctor
│   ├── grades.php            # Record student grades
│   └── profile.php
├── student/
│   ├── dashboard.php
│   ├── courses.php           # Browse and enroll in courses
│   ├── my_courses.php        # Enrolled courses
│   ├── grades.php            # Grades + GPA
│   └── profile.php
├── assets/css/style.css      # Unified design for all pages
├── database.sql
└── index.php                 # Redirects automatically based on the role
```

## Important Notes

- All pages use **Prepared Statements** to prevent SQL Injection.
- Passwords are stored securely using `password_hash()` (bcrypt).
- Every page verifies the Session and Role before allowing access.
- The entire design is kept in one file (`assets/css/style.css`) so any styling change applies to all pages at once, instead of repeating the same CSS in every file.
- In the admin `courses.php`, you can leave the "Doctor" field empty and the course will remain "Unassigned" until you assign a doctor to it.

