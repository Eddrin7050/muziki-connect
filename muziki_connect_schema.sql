-- ============================================================
-- MUZIKI CONNECT - Database Schema
-- BIT II - Internet and Web Development Assignment
-- College of Business Education (CBE)
-- Normalized to Third Normal Form (3NF)
-- ============================================================

CREATE DATABASE IF NOT EXISTS muziki_connect;
USE muziki_connect;

-- ============================================================
-- 1. USERS TABLE (base table for all account types)
-- ============================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_encrypted TEXT NOT NULL,          -- AES-256-CBC encrypted phone number
    phone_iv VARCHAR(32) NOT NULL,          -- Initialization Vector for this field
    password_hash VARCHAR(255) NOT NULL,    -- bcrypt/password_hash()
    role ENUM('admin', 'instructor', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- 2. INSTRUMENTS TABLE (lookup table - avoids repeating groups)
-- ============================================================
CREATE TABLE instruments (
    instrument_id INT AUTO_INCREMENT PRIMARY KEY,
    instrument_name VARCHAR(50) NOT NULL UNIQUE  -- e.g. Piano, Bass Guitar, Vocals, Drums
);

-- ============================================================
-- 3. INSTRUCTORS TABLE (extends users where role = instructor)
-- ============================================================
CREATE TABLE instructors (
    instructor_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bio TEXT,
    experience_years INT NOT NULL DEFAULT 0,
    hourly_rate DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================================
-- 4. INSTRUCTOR_INSTRUMENTS (many-to-many join table)
--    One instructor can teach many instruments; one instrument
--    can be taught by many instructors -> prevents redundancy
-- ============================================================
CREATE TABLE instructor_instruments (
    instructor_id INT NOT NULL,
    instrument_id INT NOT NULL,
    PRIMARY KEY (instructor_id, instrument_id),
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id) ON DELETE CASCADE,
    FOREIGN KEY (instrument_id) REFERENCES instruments(instrument_id) ON DELETE CASCADE
);

-- ============================================================
-- 5. STUDENTS TABLE (extends users where role = student)
-- ============================================================
CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================================
-- 6. BOOKINGS TABLE
-- ============================================================
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    instructor_id INT NOT NULL,
    instrument_id INT NOT NULL,
    session_date DATETIME NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 60,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id) ON DELETE CASCADE,
    FOREIGN KEY (instrument_id) REFERENCES instruments(instrument_id)
);

-- ============================================================
-- 7. PAYMENTS TABLE
-- ============================================================
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mobile_money', 'card', 'cash') NOT NULL,
    transaction_ref_encrypted TEXT NOT NULL,   -- AES-256-CBC encrypted
    transaction_ref_iv VARCHAR(32) NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- ============================================================
-- 8. REVIEWS TABLE
-- ============================================================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- ============================================================
-- SAMPLE LOOKUP DATA
-- ============================================================
INSERT INTO instruments (instrument_name) VALUES
('Piano/Keyboard'), ('Bass Guitar'), ('Guitar'), ('Drums'), ('Vocals');
