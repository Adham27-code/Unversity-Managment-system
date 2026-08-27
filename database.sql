-- ============================================
-- University Management System - Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS university_management
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE university_management;

-- ---------------------------------
-- Users (auth table for all roles)
-- ---------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'doctor', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------
-- Departments
-- ---------------------------------
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------
-- Doctors (extends users)
-- ---------------------------------
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    department_id INT NOT NULL,
    phone VARCHAR(30),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- ---------------------------------
-- Students (extends users)
-- ---------------------------------
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    department_id INT NOT NULL,
    student_code VARCHAR(30) NOT NULL UNIQUE,
    level INT NOT NULL DEFAULT 1,
    phone VARCHAR(30),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- ---------------------------------
-- Courses
-- ---------------------------------
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    department_id INT NOT NULL,
    doctor_id INT,
    credit_hours INT NOT NULL DEFAULT 3,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

-- ---------------------------------
-- Enrollments (student <-> course, holds grade)
-- ---------------------------------
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    grade VARCHAR(5) DEFAULT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- ============================================
-- Seed data
-- ============================================

INSERT INTO departments (name) VALUES
('Computer Science'),
('Information Systems'),
('Business Administration');

-- Password for ALL seed users below is: 123456
-- (hashed with PHP password_hash / bcrypt)
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@university.com', '$2y$10$92IXUNpkjO0rOQ5by0/6..VULiyOD6Wjy7QDgvFV3G5CFYqQ.7WCK', 'admin'),
('Dr. Ahmed Samir', 'ahmed.samir@university.com', '$2y$10$92IXUNpkjO0rOQ5by0/6..VULiyOD6Wjy7QDgvFV3G5CFYqQ.7WCK', 'doctor'),
('Mona Khaled', 'mona.khaled@university.com', '$2y$10$92IXUNpkjO0rOQ5by0/6..VULiyOD6Wjy7QDgvFV3G5CFYqQ.7WCK', 'student');

INSERT INTO doctors (user_id, department_id, phone) VALUES
(2, 1, '01000000001');

INSERT INTO students (user_id, department_id, student_code, level, phone) VALUES
(3, 1, 'CS2024001', 2, '01000000002');

INSERT INTO courses (name, code, department_id, doctor_id, credit_hours) VALUES
('Introduction to Programming', 'CS101', 1, 1, 3),
('Data Structures', 'CS201', 1, 1, 4),
('Database Systems', 'CS301', 1, 1, 3);

INSERT INTO enrollments (student_id, course_id, grade) VALUES
(1, 1, 'A'),
(1, 2, NULL);
