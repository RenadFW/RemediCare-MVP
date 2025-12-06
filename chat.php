<?php
session_start();
include_once 'database.php';
include_once 'language.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$doctor_id = isset($_GET['doctor_id']) ? escapeInput($_GET['doctor_id']) : 0;

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $message = escapeInput($_POST['message']);
    $sql = "INSERT INTO communications (senderID, receiverID, message, message_type) 
            VALUES ('$user_id', '$doctor_id', '$message', 'text')";
    executeQuery($sql);
}

$messages = getResults("
    SELECT c.*, u.name as sender_name 
    FROM communications c 
    JOIN users u ON c.senderID = u.userID 
    WHERE (c.senderID = $user_id AND c.receiverID = $doctor_id) 
    OR (c.senderID = $doctor_id AND c.receiverID = $user_id)
    ORDER BY c.timestamp ASC
");
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="<?php echo get_text_direction(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - RemediCare</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="navbar">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="logo-text">
                        <h1>RemediCare</h1>
                        <p>We provide remedies with care</p>
                    </div>
                </div>
                
                <div class="language-switcher">
                    <a href="?lang=en" class="lang-btn <?php echo $current_lang == 'en' ? 'active' : ''; ?>">EN</a>
                    <a href="?lang=ar" class="lang-btn <?php echo $current_lang == 'ar' ? 'active' : ''; ?>">AR</a>
                </div>
                
                <ul class="nav-links">
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> <?php echo t('dashboard'); ?></a></li>
                    <li><a href="communication.php"><i class="fas fa-arrow-left"></i> Back to Communication</a></li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comment-dots"></i> Chat</h3>
            </div>
            
            <div class="chat-container">
                <div class="chat-messages">
                    <?php if(count($messages) > 0): ?>
                        <?php foreach($messages as $msg): ?>
                            <div class="message <?php echo $msg['senderID'] == $user_id ? 'sent' : 'received'; ?>">
                                <div class="message-sender"><?php echo $msg['sender_name']; ?></div>
                                <div class="message-content"><?php echo $msg['message']; ?></div>
                                <div class="message-time"><?php echo date('h:i A', strtotime($msg['timestamp'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No messages yet. Start the conversation!</p>
                    <?php endif; ?>
                </div>
                
                <form method="POST" class="chat-form">
                    <div class="form-group" style="display: flex; gap: 10px;">
                        <input type="text" name="message" class="form-control" placeholder="Type your message..." required>
                        <button type="submit" name="send_message" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>