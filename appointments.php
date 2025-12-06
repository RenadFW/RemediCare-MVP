<?php
session_start();
include 'database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// ================== معالجة إلغاء / إعادة جدولة ==================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // إلغاء موعد
    if (isset($_POST['cancel_appointment'])) {
        $apt_id = (int)$_POST['appointmentID'];

        executeQuery("
            UPDATE appointments
            SET status = 'cancelled'
            WHERE appointmentID = $apt_id
              AND patientID = $user_id
        ");

        header("Location: appointments.php");
        exit();
    }

    // إعادة جدولة موعد
    if (isset($_POST['reschedule_appointment'])) {
        $apt_id    = (int)$_POST['appointmentID'];
        $new_date  = escapeInput($_POST['new_date']);
        $new_time  = escapeInput($_POST['new_time']);

        if (!empty($new_date) && !empty($new_time)) {
            $new_datetime = $new_date . ' ' . $new_time;

            executeQuery("
                UPDATE appointments
                SET appointment_date = '$new_datetime',
                    status = 'scheduled'
                WHERE appointmentID = $apt_id
                  AND patientID = $user_id
            ");
        }

        header("Location: appointments.php");
        exit();
    }

    // حجز موعد جديد
    if(isset($_POST['book_appointment'])) {
        $doctorID         = escapeInput($_POST['doctorID']);
        $appointment_date = escapeInput($_POST['appointment_date']);
        $appointment_time = escapeInput($_POST['appointment_time']);
        $type             = escapeInput($_POST['type']);
        $notes            = escapeInput($_POST['notes'] ?? '');

        $datetime = $appointment_date . ' ' . $appointment_time;

        if(empty($doctorID)) {
            $error = "Please select a doctor.";
        } elseif(empty($appointment_date) || empty($appointment_time)) {
            $error = "Please select both date and time.";
        } else {
            // تقصير قيمة type إذا كانت طويلة
            $type = substr($type, 0, 20);

            $sql = "INSERT INTO appointments (patientID, doctorID, appointment_date, type, notes, status) 
                    VALUES ('$user_id', '$doctorID', '$datetime', '$type', '$notes', 'scheduled')";

            if(executeQuery($sql)) {
                header("Location: appointments.php?success=1");
                exit();
            } else {
                $error = "Failed to book appointment. Please try again.";
            }
        }
    }
}

// ================== إضافة دكاترة افتراضيين لو ما فيه ==================
$doctors_count = getResults("SELECT COUNT(*) as count FROM users WHERE user_type = 'doctor'");
if ($doctors_count && $doctors_count[0]['count'] == 0) {
    $default_doctors = [
        ['Dr. Ahmed Al-Mansour', 'Cardiology',    '12345', 'ahmed@remedicare.com'],
        ['Dr. Sarah Johnson',    'Pediatrics',    '12346', 'sarah@remedicare.com'],
        ['Dr. Mohammed Rahman',  'Neurology',     '12347', 'mohammed@remedicare.com'],
        ['Dr. Fatima Hassan',    'Dermatology',   '12348', 'fatima@remedicare.com'],
        ['Dr. James Wilson',     'Orthopedics',   '12349', 'james@remedicare.com'],
        ['Dr. Leila Abbas',      'Endocrinology', '12350', 'leila@remedicare.com']
    ];

    foreach ($default_doctors as $doctor) {
        $sql = "INSERT INTO users (userID, name, email, specialization, license_number, user_type, password) 
                VALUES ('" . rand(1000, 9999) . "', '$doctor[0]', '$doctor[3]', '$doctor[1]', '$doctor[2]', 'doctor', 'doctor123')";
        executeQuery($sql);
    }
}

// قائمة الدكاترة
$doctors = getResults("SELECT userID, name, specialization FROM users WHERE user_type = 'doctor'");

// مواعيد المستخدم
$appointments = getResults("
    SELECT a.*, u.name as doctor_name, u.specialization 
    FROM appointments a 
    JOIN users u ON a.doctorID = u.userID 
    WHERE a.patientID = $user_id 
    ORDER BY a.appointment_date DESC
");

// رسالة نجاح عند الحجز
if(isset($_GET['success'])) {
    $success = "Appointment booked successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - RemediCare</title>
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
                    <li><a href="appointments.php" class="active"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                    <li><a href="communication.php"><i class="fas fa-comments"></i> Communication</a></li>
                    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>

        <div class="row">
            <!-- حجز موعد جديد -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-calendar-plus"></i> Book New Appointment</h3>
                </div>
                
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" id="appointmentForm">
                    <div class="form-group">
                        <label class="form-label">Select Doctor</label>
                        <select name="doctorID" class="form-control" required id="doctorSelect">
                            <option value="">Choose a doctor</option>
                            <?php foreach($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['userID']; ?>">
                                    <?php echo $doctor['name']; ?> 
                                    (<?php echo $doctor['specialization'] ?? 'General'; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Appointment Type</label>
                        <select name="type" class="form-control" required id="typeSelect">
                            <option value="phone">Phone Call</option>
                            <option value="chat">Chat</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Appointment Date</label>
                        <input type="date" name="appointment_date" class="form-control" required 
                               min="<?php echo date('Y-m-d'); ?>" id="dateInput">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Appointment Time</label>
                        <input type="time" name="appointment_time" class="form-control" required 
                               min="08:00" max="18:00" id="timeInput">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" placeholder="Any specific concerns or notes..." rows="3" id="notesInput"></textarea>
                    </div>
                    
                    <button type="submit" name="book_appointment" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-calendar-check"></i> Book Appointment
                    </button>
                </form>
            </div>

            <!-- المواعيد الحالية -->
            <div class="card" style="flex: 2;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Your Appointments</h3>
                </div>
                
                <?php if(count($appointments) > 0): ?>
                    <?php foreach($appointments as $apt): ?>
                        <div class="appointment-card <?php echo $apt['status'] ?? 'scheduled'; ?>">
                            <div class="appointment-header">
                                <div class="appointment-doctor">
                                    <strong>Dr. <?php echo $apt['doctor_name']; ?></strong>
                                    <?php if(!empty($apt['specialization'])): ?>
                                        <span class="specialization"><?php echo $apt['specialization']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="appointment-status <?php echo $apt['status'] ?? 'scheduled'; ?>">
                                    <?php echo ucfirst($apt['status'] ?? 'Scheduled'); ?>
                                </span>
                            </div>
                            
                            <div class="appointment-details">
                                <div class="appointment-time">
                                    <i class="fas fa-clock"></i>
                                    <?php 
                                    if(!empty($apt['appointment_date'])) {
                                        echo date('M j, Y - h:i A', strtotime($apt['appointment_date']));
                                    } else {
                                        echo 'Date not set';
                                    }
                                    ?>
                                </div>
                                <div class="appointment-type">
                                    <i class="fas fa-video"></i>
                                    <?php 
                                    if(!empty($apt['type'])) {
                                        echo ucfirst(str_replace('_', ' ', $apt['type']));
                                    } else {
                                        echo 'Not specified';
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <?php if(!empty($apt['notes'])): ?>
                                <div class="appointment-notes">
                                    <strong>Notes:</strong> <?php echo $apt['notes']; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if(($apt['status'] ?? 'scheduled') == 'scheduled'): ?>
                                <div class="appointment-actions">
                                    <!-- Cancel -->
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="appointmentID" value="<?php echo $apt['appointmentID']; ?>">
                                        <button type="submit" name="cancel_appointment" class="btn btn-danger btn-sm">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    </form>

                                    <!-- Reschedule -->
                                    <form method="POST" style="display:inline-block; margin-left:8px;">
                                        <input type="hidden" name="appointmentID" value="<?php echo $apt['appointmentID']; ?>">
                                        <input type="date" name="new_date" required style="max-width:140px;">
                                        <input type="time" name="new_time" required style="max-width:110px;">
                                        <button type="submit" name="reschedule_appointment" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-edit"></i> Reschedule
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No appointments booked yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // تعيين تاريخ اليوم كحد أدنى
        document.getElementById('dateInput').min = new Date().toISOString().split('T')[0];
        
        // التحقق من الحقول قبل الإرسال
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            const doctor = document.getElementById('doctorSelect').value;
            const date   = document.getElementById('dateInput').value;
            const time   = document.getElementById('timeInput').value;
            
            if(!doctor) {
                e.preventDefault();
                alert('Please select a doctor.');
                return false;
            }
            
            if(!date || !time) {
                e.preventDefault();
                alert('Please select both date and time.');
                return false;
            }
        });
    </script>
</body>
</html>
