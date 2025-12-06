<?php
session_start();
include_once 'database.php';
include_once 'language.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get doctors list
$doctors = getResults("SELECT * FROM users WHERE user_type = 'doctor'");

// Get communications
$communications = getResults("
    SELECT c.*, u.name as sender_name 
    FROM communications c 
    JOIN users u ON c.senderID = u.userID 
    WHERE (c.senderID = $user_id OR c.receiverID = $user_id) 
    ORDER BY c.timestamp DESC 
    LIMIT 20
");
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="<?php echo get_text_direction(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communication - RemediCare</title>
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
                    <li><a href="medications.php"><i class="fas fa-pills"></i> <?php echo t('medications'); ?></a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <?php echo t('appointments'); ?></a></li>
                    <li><a href="communication.php" class="active"><i class="fas fa-comments"></i> <?php echo t('communication'); ?></a></li>
                    <li><a href="profile.php"><i class="fas fa-user"></i> <?php echo t('profile'); ?></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?></a></li>
                </ul>
            </div>
        </div>

        <div class="row">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-comments"></i> Contact Your Doctor</h3>
                </div>
                
                <div class="communication-options">
                    <div class="communication-option phone">
                        <div class="option-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="option-content">
                            <h4>Phone Call</h4>
                            <button class="btn btn-primary" onclick="showDoctorsList('phone')">
                                <i class="fas fa-phone"></i> Call Doctor
                            </button>
                        </div>
                    </div>
                    
                    <div class="communication-option chat">
                        <div class="option-icon">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <div class="option-content">
                            <h4>Chat</h4>
                            <button class="btn btn-secondary" onclick="showDoctorsList('chat')">
                                <i class="fas fa-comment-dots"></i> Start Chat
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" style="flex: 2;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> Recent Communications</h3>
                </div>
                
                <?php if(count($communications) > 0): ?>
                    <?php foreach($communications as $comm): ?>
                        <div class="message-item">
                            <div class="message-sender">
                                <?php echo $comm['sender_name']; ?>
                                <span class="message-type">
                                    <?php 
                                    if($comm['message_type'] == 'text') echo 'Chat';
                                    elseif($comm['message_type'] == 'phone') echo 'Phone Call';
                                    else echo ucfirst($comm['message_type']);
                                    ?>
                                </span>
                            </div>
                            <div class="message-content">
                                <?php echo $comm['message']; ?>
                            </div>
                            <div class="message-time">
                                <?php echo date('M j, Y - h:i A', strtotime($comm['timestamp'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No communications yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Doctors Modal -->
    <div id="doctorsModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <span class="close">&times;</span>
            <h3 id="modalTitle">Select Doctor</h3>
            <div id="doctorsList">
                <?php foreach($doctors as $doctor): ?>
                    <div class="doctor-item" data-id="<?php echo $doctor['userID']; ?>">
                        <div class="doctor-name"><?php echo $doctor['name']; ?></div>
                        $specialization = isset($_POST['specialization']) ? $_POST['specialization'] : '';
                   </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        let communicationType = '';
        
        function showDoctorsList(type) {
            communicationType = type;
            const modal = document.getElementById('doctorsModal');
            const title = document.getElementById('modalTitle');
            
            if (type === 'phone') {
                title.textContent = 'Select Doctor to Call';
            } else {
                title.textContent = 'Select Doctor to Chat With';
            }
            
            modal.style.display = "block";
        }

        document.querySelectorAll('.doctor-item').forEach(item => {
            item.addEventListener('click', function() {
                const doctorId = this.getAttribute('data-id');
                const doctorName = this.querySelector('.doctor-name').textContent;
                
                if (communicationType === 'phone') {
                    alert('Initiating phone call to ' + doctorName + '...');
                    // هنا يمكنك إضافة كود الاتصال الفعلي
                } else {
                    window.location.href = 'chat.php?doctor_id=' + doctorId;
                }
                
                document.getElementById('doctorsModal').style.display = "none";
            });
        });

        document.querySelector('.close').addEventListener('click', function() {
            document.getElementById('doctorsModal').style.display = "none";
        });

        window.addEventListener('click', function(event) {
            const modal = document.getElementById('doctorsModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        });
    </script>
</body>
</html>