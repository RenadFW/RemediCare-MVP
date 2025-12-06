-- Create database
CREATE DATABASE IF NOT EXISTS remedicare;
USE remedicare;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    userID INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    user_type ENUM('patient', 'doctor') DEFAULT 'patient',
    date_of_birth DATE,
    emergency_contact VARCHAR(20),
    medical_history TEXT,
    specialization VARCHAR(100),
    license_number VARCHAR(50),
    language ENUM('en', 'ar') DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Medications table
CREATE TABLE IF NOT EXISTS medications (
    medicationID INT AUTO_INCREMENT PRIMARY KEY,
    userID INT,
    name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency ENUM('once_daily', 'twice_daily', 'three_times_daily', 'four_times_daily', 'as_needed') DEFAULT 'once_daily',
    specific_times TEXT,
    startDate DATE,
    endDate DATE,
    reminder_time TIME,
    medication_image VARCHAR(255),
    instructions TEXT,
    FOREIGN KEY (userID) REFERENCES users(userID) ON DELETE CASCADE
);

-- Medication schedules for multiple times
CREATE TABLE IF NOT EXISTS medication_schedules (
    scheduleID INT AUTO_INCREMENT PRIMARY KEY,
    medicationID INT,
    schedule_time TIME,
    FOREIGN KEY (medicationID) REFERENCES medications(medicationID) ON DELETE CASCADE
);

-- Reminders table
CREATE TABLE IF NOT EXISTS reminders (
    reminderID INT AUTO_INCREMENT PRIMARY KEY,
    medicationID INT,
    reminder_time DATETIME,
    status ENUM('pending', 'sent', 'completed', 'missed') DEFAULT 'pending',
    sent_at DATETIME,
    FOREIGN KEY (medicationID) REFERENCES medications(medicationID) ON DELETE CASCADE
);

-- Adherence records
CREATE TABLE IF NOT EXISTS adherence_records (
    recordID INT AUTO_INCREMENT PRIMARY KEY,
    medicationID INT,
    taken_time DATETIME,
    status ENUM('taken', 'missed') DEFAULT 'taken',
    notes TEXT,
    FOREIGN KEY (medicationID) REFERENCES medications(medicationID) ON DELETE CASCADE
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    appointmentID INT AUTO_INCREMENT PRIMARY KEY,
    patientID INT,
    doctorID INT,
    appointment_date DATETIME,
    type ENUM('video_call', 'clinic_visit', 'phone_call') DEFAULT 'clinic_visit',
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    FOREIGN KEY (patientID) REFERENCES users(userID) ON DELETE CASCADE,
    FOREIGN KEY (doctorID) REFERENCES users(userID) ON DELETE CASCADE
);

-- Communications table
CREATE TABLE IF NOT EXISTS communications (
    communicationID INT AUTO_INCREMENT PRIMARY KEY,
    senderID INT,
    receiverID INT,
    message TEXT,
    message_type ENUM('text', 'image', 'file') DEFAULT 'text',
    file_path VARCHAR(255),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (senderID) REFERENCES users(userID),
    FOREIGN KEY (receiverID) REFERENCES users(userID)
);

-- Health reports table
CREATE TABLE IF NOT EXISTS health_reports (
    reportID INT AUTO_INCREMENT PRIMARY KEY,
    patientID INT,
    doctorID INT,
    report_name VARCHAR(255),
    file_path VARCHAR(255),
    report_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patientID) REFERENCES users(userID) ON DELETE CASCADE,
    FOREIGN KEY (doctorID) REFERENCES users(userID)
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    prescriptionID INT AUTO_INCREMENT PRIMARY KEY,
    patientID INT,
    doctorID INT,
    medication_name VARCHAR(100),
    dosage VARCHAR(50),
    frequency VARCHAR(50),
    instructions TEXT,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (patientID) REFERENCES users(userID) ON DELETE CASCADE,
    FOREIGN KEY (doctorID) REFERENCES users(userID)
);
-- تحديث هيكل جدول الأدوية
ALTER TABLE medications 
MODIFY COLUMN medication_image VARCHAR(255) DEFAULT NULL,
MODIFY COLUMN instructions TEXT DEFAULT NULL,
MODIFY COLUMN endDate DATE DEFAULT NULL,
MODIFY COLUMN specific_times TEXT DEFAULT NULL;

-- تحديث البيانات الحالية لتعيين القيم الافتراضية
UPDATE medications 
SET 
    medication_image = NULL WHERE medication_image = '',
    instructions = NULL WHERE instructions = '',
    endDate = NULL WHERE endDate = '0000-00-00',
    specific_times = NULL WHERE specific_times = '';
    ALTER TABLE users ADD COLUMN emergency_number VARCHAR(20);
    ALTER TABLE users ADD COLUMN specialization VARCHAR(100) AFTER user_type;
    ALTER TABLE users ADD COLUMN specialization VARCHAR(100);
    SELECT userID, name, email, specialization, user_type 
FROM users 
WHERE user_type = 'doctor';
UPDATE users 
SET specialization = 'cadriology' 
WHERE name LIKE '%Ahmed Alotaibi%';
FROM users 
WHERE user_type = 'doctor';
UPDATE users 
SET specialization = 'General Medicine' 
WHERE name LIKE '%Khaled Mohammed%';
FROM users 
WHERE user_type = 'doctor';
UPDATE users 
SET specialization = 'Otolaryngology (ENT)' 
WHERE name LIKE '%Sami Abdulrahman%';
FROM users 
WHERE user_type = 'doctor';
UPDATE users 
SET specialization = 'Consultant Psychiatrist' 
WHERE name LIKE '%Nawaf Al-Mutairi %';
FROM users 
WHERE user_type = 'doctor';
UPDATE users 
SET specialization = 'Consultant Orthopedic Surgeon' 
WHERE name LIKE '%Ibrahim Al-Sarhani%';
DESCRIBE appointments;
ALTER TABLE appointments MODIFY type VARCHAR(50) NOT NULL;
CREATE TABLE IF NOT EXISTS medications (
    medicationID INT AUTO_INCREMENT PRIMARY KEY,
    userID INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    time TIME NOT NULL,
    start_date DATE,
    end_date DATE,
    notes TEXT,
    image_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- استبدل جدول medications بآخر مطابق
DROP TABLE IF EXISTS medications;

CREATE TABLE medications (
    medicationID INT AUTO_INCREMENT PRIMARY KEY,
    userID INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    time TIME NOT NULL,
    start_date DATE,
    end_date DATE,
    notes TEXT,
    image_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
DESCRIBE medications;
INSERT INTO medications (userID, name, dosage, frequency, specific_times, startDate, endDate, instructions, medication_image) 
VALUES (1, 'Aspirin', '500mg', 'once_daily', '08:00:00', '2024-01-08', NULL, 'Test medication', NULL);
INSERT INTO medications (userID, name, dosage, frequency) 
VALUES ('1', 'Aspirin', '500mg', 'once_daily');