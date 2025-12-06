<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include_once 'database.php';
include_once 'language.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$user_type = $_SESSION['user_type'] ?? 'patient';

// ========= معالجة أزرار Taken / Missed =========
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['medicationID'])) {
        $medicationID = (int)escapeInput($_POST['medicationID']);

        // نمسح أي تسجيل سابق لنفس الدواء في نفس اليوم
        executeQuery("
            DELETE FROM adherence_records
            WHERE medicationID = $medicationID
              AND DATE(taken_time) = CURDATE()
        ");

        if (isset($_POST['mark_taken'])) {
            $sql = "INSERT INTO adherence_records (medicationID, taken_time, status)
                    VALUES ($medicationID, NOW(), 'taken')";
            executeQuery($sql);

            $update_sql = "UPDATE reminders
                           SET status = 'completed'
                           WHERE medicationID = $medicationID
                             AND DATE(reminder_time) = CURDATE()";
            executeQuery($update_sql);
        }

        if (isset($_POST['mark_missed'])) {
            $sql = "INSERT INTO adherence_records (medicationID, taken_time, status)
                    VALUES ($medicationID, NOW(), 'missed')";
            executeQuery($sql);

            $update_sql = "UPDATE reminders
                           SET status = 'missed'
                           WHERE medicationID = $medicationID
                             AND DATE(reminder_time) = CURDATE()";
            executeQuery($update_sql);
        }
    }
}

// ========= الأدوية المتأخرة (من reminders) =========
$overdue_medications = getResults("
    SELECT m.*, r.reminder_time
    FROM medications m
    JOIN reminders r ON m.medicationID = r.medicationID
    WHERE m.userID = $user_id
      AND r.status = 'sent'
      AND r.reminder_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)
      AND DATE(r.reminder_time) = CURDATE()
");

foreach ($overdue_medications as $med) {
    $update_sql = "UPDATE reminders
                   SET status = 'missed'
                   WHERE medicationID = {$med['medicationID']}
                     AND DATE(reminder_time) = CURDATE()";
    executeQuery($update_sql);
}

// ========= أدوية اليوم (من جدول medications + adherence_records) =========
$today_medications = getResults("
    SELECT 
        m.*,
        ar.status AS adherence_status,
        CASE
            WHEN ar.status = 'taken'  THEN 'taken'
            WHEN ar.status = 'missed' THEN 'overdue'
            ELSE 'pending'
        END AS current_status
    FROM medications m
    LEFT JOIN adherence_records ar
        ON m.medicationID = ar.medicationID
       AND DATE(ar.taken_time) = CURDATE()
    WHERE m.userID = $user_id
      AND (m.start_date IS NULL OR m.start_date <= CURDATE())
      AND (m.end_date   IS NULL OR m.end_date   >= CURDATE())
");

// ========= الإحصائيات + Adherence Rate =========

// إجمالي أدوية المستخدم (كلها)
$total_medications_row = getResults("
    SELECT COUNT(*) AS c
    FROM medications
    WHERE userID = $user_id
");
$total_medications = isset($total_medications_row[0]['c']) ? (int)$total_medications_row[0]['c'] : 0;

// عدد الأدوية المقررة لليوم
$today_total_row = getResults("
    SELECT COUNT(*) AS c
    FROM medications
    WHERE userID = $user_id
      AND (start_date IS NULL OR start_date <= CURDATE())
      AND (end_date   IS NULL OR end_date   >= CURDATE())
");
$today_total = isset($today_total_row[0]['c']) ? (int)$today_total_row[0]['c'] : 0;

// عدد الجرعات التي تم تناولها اليوم
$taken_row = getResults("
    SELECT COUNT(*) AS c
    FROM adherence_records ar
    JOIN medications m ON m.medicationID = ar.medicationID
    WHERE m.userID = $user_id
      AND DATE(ar.taken_time) = CURDATE()
      AND ar.status = 'taken'
      AND (m.start_date IS NULL OR m.start_date <= CURDATE())
      AND (m.end_date   IS NULL OR m.end_date   >= CURDATE())
");
$taken_today = isset($taken_row[0]['c']) ? (int)$taken_row[0]['c'] : 0;

// عدد الجرعات التي تم تمييزها كـ Missed اليوم
$missed_row = getResults("
    SELECT COUNT(*) AS c
    FROM adherence_records ar
    JOIN medications m ON m.medicationID = ar.medicationID
    WHERE m.userID = $user_id
      AND DATE(ar.taken_time) = CURDATE()
      AND ar.status = 'missed'
      AND (m.start_date IS NULL OR m.start_date <= CURDATE())
      AND (m.end_date   IS NULL OR m.end_date   >= CURDATE())
");
$missed_today = isset($missed_row[0]['c']) ? (int)$missed_row[0]['c'] : 0;

// إجمالي الجرعات اللي اختار لها المستخدم Taken أو Missed
$total_decisions = $taken_today + $missed_today;

// نسبة الالتزام من 100% (بناءً على ما اختاره المستخدم)
if ($total_decisions > 0) {
    $adherence_rate = round(($taken_today / $total_decisions) * 100);
} else {
    // ما حدد لا Taken ولا Missed → نخلي النسبة 0%
    $adherence_rate = 0;
}

// عدد الجرعات الفائتة لليوم
$missed_count = $missed_today;

// ========= المواعيد القادمة =========
$appointments = getResults("
    SELECT a.*, u.name AS doctor_name, u.specialization
    FROM appointments a
    JOIN users u ON a.doctorID = u.userID
    WHERE a.patientID = $user_id
      AND a.status = 'scheduled'
      AND a.appointment_date > NOW()
    ORDER BY a.appointment_date
    LIMIT 3
");
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="<?php echo get_text_direction(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('dashboard'); ?> - RemediCare</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <!-- Navbar -->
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
                    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <?php echo t('dashboard'); ?></a></li>
                    <li><a href="medications.php"><i class="fas fa-pills"></i> <?php echo t('medications'); ?></a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <?php echo t('appointments'); ?></a></li>
                    <li><a href="communication.php"><i class="fas fa-comments"></i> <?php echo t('communication'); ?></a></li>
                    <li><a href="profile.php"><i class="fas fa-user"></i> <?php echo t('profile'); ?></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?></a></li>
                </ul>
            </div>
        </div>

        <!-- تنبيه الأدوية المتأخرة -->
        <?php if(count($overdue_medications) > 0): ?>
            <div class="alert alert-danger">
                <h4><i class="fas fa-exclamation-triangle"></i> <?php echo t('overdue'); ?> <?php echo t('medications'); ?></h4>
                <p>You have <?php echo count($overdue_medications); ?> medication(s) that are overdue.</p>
                <?php foreach($overdue_medications as $med): ?>
                    <div class="medication-alert">
                        <strong><?php echo htmlspecialchars($med['name']); ?></strong> - <?php echo htmlspecialchars($med['dosage']); ?>
                        (Due: <?php echo date('h:i A', strtotime($med['reminder_time'])); ?>)
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Welcome card -->
        <div class="card">
            <h2><?php echo t('welcome'); ?>, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
            <p>Here's your medication overview for today.</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_medications; ?></div>
                <div class="stat-label">Total <?php echo t('medications'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $today_total; ?></div>
                <div class="stat-label">Today's Doses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $missed_count; ?></div>
                <div class="stat-label">Missed Doses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $adherence_rate; ?>%</div>
                <div class="stat-label">Adherence Rate</div>
            </div>
        </div>

        <div class="row">
            <!-- Today's Medications -->
            <div class="card" style="flex: 2%;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clock"></i> Today's <?php echo t('medications'); ?>
                    </h3>
                    <span class="badge"><?php echo count($today_medications); ?> <?php echo t('medications'); ?></span>
                </div>

                <?php if(count($today_medications) > 0): ?>
                    <?php foreach($today_medications as $med): ?>
                        <div class="medication-item <?php echo $med['current_status']; ?>">
                            <div class="medication-name">
                                <?php echo htmlspecialchars($med['name']); ?>
                                <?php if($med['current_status'] == 'taken'): ?>
                                    <span class="status-badge taken">
                                        <i class="fas fa-check"></i> <?php echo t('taken'); ?>
                                    </span>
                                <?php elseif($med['current_status'] == 'overdue'): ?>
                                    <span class="status-badge overdue">
                                        <i class="fas fa-exclamation-triangle"></i> <?php echo t('overdue'); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="medication-details">
                                <span><i class="fas fa-syringe"></i> <?php echo htmlspecialchars($med['dosage']); ?></span>
                                <?php if(!empty($med['time'])): ?>
                                    <span>
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('h:i A', strtotime($med['time'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="medication-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="medicationID" value="<?php echo $med['medicationID']; ?>">
                                    <button type="submit" name="mark_taken" class="btn btn-success btn-sm">
                                        <i class="fas fa-check"></i> <?php echo t('taken'); ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="medicationID" value="<?php echo $med['medicationID']; ?>">
                                    <button type="submit" name="mark_missed" class="btn btn-danger btn-sm">
                                        <i class="fas fa-times"></i> <?php echo t('missed'); ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No medications scheduled for today.</p>
                <?php endif; ?>
            </div>

            <!-- Quick actions + Upcoming appointments -->
            <div style="display: flex; flex-direction: column; gap: 25px;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="medications.php" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">
                            <i class="fas fa-plus"></i> <?php echo t('add_medication'); ?>
                        </a>
                        <a href="appointments.php" class="btn btn-secondary" style="width: 100%; margin-bottom: 10px;">
                            <i class="fas fa-calendar-plus"></i> Book <?php echo t('appointments'); ?>
                        </a>
                        <a href="communication.php" class="btn btn-accent" style="width: 100%;">
                            <i class="fas fa-comment-medical"></i> Contact <?php echo t('doctor'); ?>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-check"></i> Upcoming <?php echo t('appointments'); ?></h3>
                    </div>

                    <?php if(count($appointments) > 0): ?>
                        <?php foreach($appointments as $apt): ?>
                            <div class="appointment-item">
                                <div class="appointment-doctor">
                                    <?php echo t('doctor'); ?>. <?php echo htmlspecialchars($apt['doctor_name']); ?>
                                </div>
                                <div class="appointment-details">
                                    <span><?php echo date('M j, h:i A', strtotime($apt['appointment_date'])); ?></span>
                                    <span class="appointment-type <?php echo $apt['type']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $apt['type'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No upcoming <?php echo t('appointments'); ?>.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>

