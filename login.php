<?php
// بدء الجلسة مرة واحدة فقط
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include 'database.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = escapeInput($_POST['email']);
    $password = escapeInput($_POST['password']);
    
    // المصادقة البسيطة (في الإنتاج، استخدم password_hash و password_verify)
    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
    $result = executeQuery($sql);
    
    if($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['userID'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_type'] = $user['user_type'];
        
        header('Location: dashboard.php');
        exit();
    } else {
        header('Location: index.php?error=invalid_credentials');
        exit();
    }
}
?>