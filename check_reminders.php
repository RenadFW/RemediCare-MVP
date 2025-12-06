<?php
session_start();
include 'database.php';

if(!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check for overdue medications
$overdue_medications = getResults("
    SELECT COUNT(*) as count 
    FROM medications m 
    JOIN reminders r ON m.medicationID = r.medicationID 
    WHERE m.userID = $user_id 
    AND r.status = 'sent' 
    AND r.reminder_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)
    AND DATE(r.reminder_time) = CURDATE()
");

header('Content-Type: application/json');
echo json_encode([
    'overdue_count' => $overdue_medications[0]['count'],
    'timestamp' => date('Y-m-d H:i:s')
]);
?>