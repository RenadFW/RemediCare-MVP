<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include_once 'database.php';

if(isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $user_id_input = escapeInput($_POST['user_id']);
    $name = escapeInput($_POST['name']);
    $email = escapeInput($_POST['email']);
    $phone = escapeInput($_POST['phone']);
    $password = escapeInput($_POST['password']);
    $user_type = escapeInput($_POST['user_type']);
    
    if($user_type == 'doctor') {
        $specialization = escapeInput($_POST['specialization']);
        $license_number = escapeInput($_POST['license_number']);
    } else {
        $date_of_birth = escapeInput($_POST['date_of_birth']);
        $emergency_contact = escapeInput($_POST['emergency_contact']);
        
        // Handle medical history file upload
        $medical_history_file = '';
        if(isset($_FILES['medical_history_file']) && $_FILES['medical_history_file']['error'] == 0) {
            $upload_dir = 'uploads/medical_history/';
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['medical_history_file']['name'], PATHINFO_EXTENSION);
            $filename = 'medical_' . $user_id_input . '_' . time() . '.' . $file_extension;
            $medical_history_file = $upload_dir . $filename;
            
            move_uploaded_file($_FILES['medical_history_file']['tmp_name'], $medical_history_file);
        }
        
        $medical_history_text = escapeInput($_POST['medical_history']);
    }
    
    $check_sql = "SELECT * FROM users WHERE email = '$email'";
    $result = executeQuery($check_sql);
    
    if($result && $result->num_rows == 0) {
        if($user_type == 'doctor') {
            $sql = "INSERT INTO users (userID, name, email, phone, password, user_type, specialization, license_number) 
                    VALUES ('$user_id_input', '$name', '$email', '$phone', '$password', '$user_type', '$specialization', '$license_number')";
        } else {
            $sql = "INSERT INTO users (userID, name, email, phone, password, user_type, date_of_birth, emergency_contact, medical_history, medical_history_file) 
                    VALUES ('$user_id_input', '$name', '$email', '$phone', '$password', '$user_type', '$date_of_birth', '$emergency_contact', '$medical_history_text', '$medical_history_file')";
        }
        
        if(executeQuery($sql)) {
            $success = "Registration successful! Please login.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = "Email already exists!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RemediCare - Your Medication Companion</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 20px;
        }
        
        .login-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 900px; /* كانت 500، كبّرنا العرض */
            margin: 20px;
        }

        /* نخلي نموذج التسجيل يستغل العرض في شاشتك */
        #registerForm form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        /* الحقول الأساسية تكون عمودين في الشاشات الكبيرة */
        #registerForm form > .form-group {
            flex: 1 1 calc(50% - 15px);
        }

        /* الحقول الكبيرة + الأقسام الفرعية تاخذ العرض كامل */
        #registerForm #patientFields,
        #registerForm #doctorFields,
        #registerForm form > button {
            flex: 1 1 100%;
        }

        /* نضمن إن العناصر داخل الحقول تتمدد صح */
        #registerForm .form-group input,
        #registerForm .form-group select,
        #registerForm .form-group textarea {
            width: 100%;
        }
        
        @media (max-width: 768px) {
            .login-card {
                padding: 30px 20px;
                margin: 10px;
            }

            /* على الشاشات الصغيرة يرجع عمود واحد */
            #registerForm form > .form-group {
                flex: 1 1 100%;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 25px 15px;
                margin: 5px;
            }
            
            .login-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo" style="justify-content: center; margin-bottom: 20px;">
                    <div class="logo-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="logo-text">
                        <h1>RemediCare</h1>
                        <p>We provide remedies with care</p>
                    </div>
                </div>
                <h2>Welcome Back</h2>
                <p>Sign in to your account</p>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 20px;">
                <p>Don't have an account? <a href="#" id="showRegister" style="color: var(--primary);">Sign Up</a></p>
            </div>

            <!-- Register Form -->
            <div id="registerForm" style="display: none; margin-top: 20px; border-top: 1px solid #eee; padding-top: 20px;">
                <h3 style="text-align: center; margin-bottom: 20px;">Create New Account</h3>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">ID Number</label>
                        <input type="text" name="user_id" class="form-control" placeholder="Enter your ID" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="Enter your phone number" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Create password" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">I am a</label>
                        <select name="user_type" id="userType" class="form-control" required onchange="toggleUserFields()">
                            <option value="patient">Patient</option>
                            <option value="doctor">Doctor</option>
                        </select>
                    </div>
                    
                    <div id="patientFields">
                        <div class="form-group">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Emergency Contact Number</label>
                            <input type="tel" name="emergency_contact" class="form-control" placeholder="Emergency contact number" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Medical History (Text)</label>
                            <textarea name="medical_history" class="form-control" placeholder="Brief medical history..." rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Medical History (File Upload)</label>
                            <input type="file" name="medical_history_file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <small class="form-text">Upload medical history file (PDF, Word, Images)</small>
                        </div>
                    </div>
                    
                    <div id="doctorFields" style="display: none;">
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="specialization" class="form-control" placeholder="e.g., Cardiology, Pediatrics" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">License Number</label>
                            <input type="text" name="license_number" class="form-control" placeholder="Medical license number" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="register" class="btn btn-secondary" style="width: 100%;">
                        <i class="fas fa-user-plus"></i> Save Account
                    </button>
                </form>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="#" id="showLogin" style="color: var(--primary);">Back to Login</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleUserFields() {
            const userType = document.getElementById('userType').value;
            document.getElementById('patientFields').style.display = userType === 'patient' ? 'block' : 'none';
            document.getElementById('doctorFields').style.display = userType === 'doctor' ? 'block' : 'none';
        }

        document.getElementById('showRegister').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('registerForm').style.display = 'block';
            document.querySelector('form[action="login.php"]').style.display = 'none';
            this.parentElement.style.display = 'none';
        });

        document.getElementById('showLogin').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('registerForm').style.display = 'none';
            document.querySelector('form[action="login.php"]').style.display = 'block';
            document.querySelector('#showRegister').parentElement.style.display = 'block';
        });
    </script>
</body>
</html>
