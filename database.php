<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "remedicare";

$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// إنشاء قاعدة البيانات مرة واحدة فقط
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    $conn->select_db($dbname);

    // فقط نتأكد أن الجداول موجودة، بدون تشغيل database.sql كل مرة
    createTablesManually();
}

function createTablesManually() {
    global $conn;
    
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            userID INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            phone VARCHAR(20),
            password VARCHAR(255) NOT NULL,
            user_type ENUM('patient', 'doctor') DEFAULT 'patient',
            date_of_birth DATE NULL,
            emergency_contact VARCHAR(20) NULL,
            medical_history TEXT NULL,
            specialization VARCHAR(100) NULL,
            license_number VARCHAR(50) NULL,
            language ENUM('en', 'ar') DEFAULT 'en',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS medications (
            medicationID INT AUTO_INCREMENT PRIMARY KEY,
            userID INT,
            name VARCHAR(100) NOT NULL,
            dosage VARCHAR(50) NOT NULL,
            frequency VARCHAR(50) NOT NULL,
            time TIME,
            start_date DATE,
            end_date DATE,
            notes TEXT,
            image_path VARCHAR(255)
        )",
        
        "CREATE TABLE IF NOT EXISTS reminders (
            reminderID INT AUTO_INCREMENT PRIMARY KEY,
            medicationID INT,
            reminder_time DATETIME,
            status ENUM('pending', 'sent', 'completed', 'missed') DEFAULT 'pending',
            sent_at DATETIME
        )",
        
        "CREATE TABLE IF NOT EXISTS adherence_records (
            recordID INT AUTO_INCREMENT PRIMARY KEY,
            medicationID INT,
            taken_time DATETIME,
            status ENUM('taken', 'missed') DEFAULT 'taken',
            notes TEXT
        )",
        
        "CREATE TABLE IF NOT EXISTS appointments (
            appointmentID INT AUTO_INCREMENT PRIMARY KEY,
            patientID INT,
            doctorID INT,
            appointment_date DATETIME,
            type ENUM('video_call', 'clinic_visit', 'phone_call') DEFAULT 'clinic_visit',
            status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
            notes TEXT
        )",
        
        "CREATE TABLE IF NOT EXISTS communications (
            communicationID INT AUTO_INCREMENT PRIMARY KEY,
            senderID INT,
            receiverID INT,
            message TEXT,
            message_type ENUM('text', 'image', 'file') DEFAULT 'text',
            file_path VARCHAR(255),
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_read BOOLEAN DEFAULT FALSE
        )",
        
        "CREATE TABLE IF NOT EXISTS health_reports (
            reportID INT AUTO_INCREMENT PRIMARY KEY,
            patientID INT,
            doctorID INT,
            report_name VARCHAR(255),
            file_path VARCHAR(255),
            report_date DATE,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS prescriptions (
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
            is_active BOOLEAN DEFAULT TRUE
        )"
    ];
    
    foreach ($tables as $tableSql) {
        $conn->query($tableSql);
    }
}

function executeQuery($sql) {
    global $conn;
    return $conn->query($sql);
}

function getResults($sql) {
    global $conn;
    $result = $conn->query($sql);
    $rows = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function escapeInput($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}
?>