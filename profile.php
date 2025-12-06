<?php
session_start();
include 'database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = getResults("SELECT * FROM users WHERE userID = $user_id")[0];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $emergency_number = $_POST['emergency_number'];
    
    $sql = "UPDATE users SET 
            name = '$full_name', 
            email = '$email', 
            phone = '$phone', 
            emergency_number = '$emergency_number' 
            WHERE userID = $user_id";
    
    executeQuery($sql);
    $_SESSION['user_name'] = $full_name;
    header('Location: profile.php?success=1');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - RemediCare</title>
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
                
                <ul class="nav-links">
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="medications.php"><i class="fas fa-pills"></i> Medications</a></li>
                    <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-cog"></i> Profile Settings</h3>
            </div>
            
            <?php if(isset($_GET['success'])): ?>
                <div style="background: #4CAF50; color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    Profile updated successfully!
                </div>
            <?php endif; ?>
            
            <form method="POST" action="profile.php">
                <!-- Full Name -->
                <div style="margin-bottom: 25px;">
                    <div style="font-size: 14px; color: #666; margin-bottom: 8px;">Full Name</div>
                    <input type="text" name="full_name"
                           style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px;" 
                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                </div>
                
                <!-- Email -->
                <div style="margin-bottom: 25px;">
                    <div style="font-size: 14px; color: #666; margin-bottom: 8px;">Email</div>
                    <input type="email" name="email"
                           style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px;" 
                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                </div>
                
                <!-- Phone Number -->
                <div style="margin-bottom: 25px;">
                    <div style="font-size: 14px; color: #666; margin-bottom: 8px;">Phone Number</div>
                    <input type="text" name="phone"
                           style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px;" 
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
                
                <!-- Emergency Number -->
                <div style="margin-bottom: 30px;">
                    <div style="font-size: 14px; color: #666; margin-bottom: 8px;">Emergency Number</div>
                    <input type="text" name="emergency_number"
                           style="width: 100%; 
                                  padding: 12px 15px; 
                                  border: 1px solid #ddd; 
                                  border-radius: 6px; 
                                  font-size: 16px;
                                  background: white;" 
                           value="<?php echo htmlspecialchars($user['emergency_number'] ?? ''); ?>"
                           placeholder="+966 5X XXX XXXX">
                </div>
                
                <button type="submit" 
                        style="padding: 12px 30px; 
                               background: #4a90e2; 
                               color: white; 
                               border: none; 
                               border-radius: 6px; 
                               font-size: 16px;
                               cursor: pointer;">
                    Update Profile
                </button>
            </form>
        </div>
    </div>
</body>
</html>