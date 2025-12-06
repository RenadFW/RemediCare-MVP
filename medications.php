<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
global $conn;

// ===== حذف دواء =====
if (isset($_GET['delete'])) {
    $med_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM medications WHERE medicationID = $med_id AND userID = $user_id");
    header("Location: medications.php");
    exit();
}

// ===== جلب دواء للتعديل (Edit) =====
$edit_med = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM medications WHERE medicationID = $edit_id AND userID = $user_id");
    if ($res && mysqli_num_rows($res) > 0) {
        $edit_med = mysqli_fetch_assoc($res);
    }
}

// ===== إضافة / تعديل دواء =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medication'])) {

    $medication_id = !empty($_POST['medication_id']) ? (int)$_POST['medication_id'] : 0;

    $name       = escapeInput($_POST['name']);
    $dosage     = escapeInput($_POST['dosage']);
    $frequency  = escapeInput($_POST['frequency']);
    $time       = escapeInput($_POST['time']);
    $start_date = escapeInput($_POST['start_date'] ?? date('Y-m-d'));
    $end_date   = !empty($_POST['end_date']) ? escapeInput($_POST['end_date']) : NULL;
    $notes      = escapeInput($_POST['notes'] ?? '');

    // صورة
    $image_path = isset($_POST['current_image']) ? $_POST['current_image'] : '';

    if (isset($_FILES['medication_image']) && $_FILES['medication_image']['error'] == 0) {
        $upload_dir = 'uploads/medications/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_ext    = pathinfo($_FILES['medication_image']['name'], PATHINFO_EXTENSION);
        $file_name   = time() . '_' . uniqid() . '.' . $file_ext;
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['medication_image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    $end_date_sql = $end_date ? "'$end_date'" : "NULL";

    if ($medication_id > 0) {
        // تحديث (Edit)
        $sql = "
            UPDATE medications 
            SET name = '$name',
                dosage = '$dosage',
                frequency = '$frequency',
                time = '$time',
                start_date = '$start_date',
                end_date = $end_date_sql,
                notes = '$notes',
                image_path = " . ($image_path ? ("'$image_path'") : "NULL") . "
            WHERE medicationID = $medication_id AND userID = $user_id
        ";
    } else {
        // إضافة جديدة
        $sql = "
            INSERT INTO medications (userID, name, dosage, frequency, time, start_date, end_date, notes, image_path)
            VALUES ('$user_id', '$name', '$dosage', '$frequency', '$time', '$start_date', $end_date_sql, '$notes', " . ($image_path ? "'$image_path'" : "NULL") . ")
        ";
    }

    if (mysqli_query($conn, $sql)) {
        header("Location: medications.php?success=1");
        exit();
    } else {
        $error = "Failed to save medication: " . mysqli_error($conn);
    }
}

// ===== جلب كل أدوية المستخدم =====
$medications = [];
$result = mysqli_query($conn, "SELECT * FROM medications WHERE userID = $user_id ORDER BY time");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $medications[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medications - RemediCare</title>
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
                    <li><a href="medications.php" class="active"><i class="fas fa-pills"></i> Medications</a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                    <li><a href="communication.php"><i class="fas fa-comments"></i> Communication</a></li>
                    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>

        <div class="row">
            <!-- الفورم -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-plus-circle"></i> 
                        <?php echo $edit_med ? 'Edit Medication' : 'Add Medication'; ?>
                    </h3>
                </div>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(isset($_GET['success'])): ?>
                    <div class="alert alert-success">Medication saved successfully!</div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="medication_id" value="<?php echo $edit_med['medicationID'] ?? ''; ?>">
                    <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($edit_med['image_path'] ?? ''); ?>">

                    <div class="form-group">
                        <label class="form-label">Medication Name *</label>
                        <input type="text" name="name" class="form-control" 
                               placeholder="e.g., Aspirin" required
                               value="<?php echo htmlspecialchars($edit_med['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Dosage *</label>
                        <input type="text" name="dosage" class="form-control" 
                               placeholder="e.g., 500mg" required
                               value="<?php echo htmlspecialchars($edit_med['dosage'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Frequency *</label>
                        <select name="frequency" class="form-control" required>
                            <?php
                            $freq = $edit_med['frequency'] ?? 'once_daily';
                            ?>
                            <option value="once_daily"   <?php if($freq=='once_daily')   echo 'selected'; ?>>Once Daily</option>
                            <option value="twice_daily"  <?php if($freq=='twice_daily')  echo 'selected'; ?>>Twice Daily</option>
                            <option value="three_times"  <?php if($freq=='three_times' || $freq=='three_times_daily') echo 'selected'; ?>>Three Times Daily</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Medication Time *</label>
                        <input type="time" name="time" class="form-control" required
                               value="<?php echo isset($edit_med['time']) ? $edit_med['time'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control"
                               value="<?php echo isset($edit_med['start_date']) ? $edit_med['start_date'] : date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control"
                               value="<?php echo $edit_med['end_date'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Medication Image (Optional)</label>
                        <input type="file" name="medication_image" class="form-control" accept="image/*">
                        <?php if(!empty($edit_med['image_path'])): ?>
                            <small>Current image: <?php echo htmlspecialchars($edit_med['image_path']); ?></small>
                        <?php endif; ?>
                    </div>

                   
                    
                    <button type="submit" name="add_medication" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $edit_med ? 'Update Medication' : 'Save Medication'; ?>
                    </button>
                    <?php if($edit_med): ?>
                        <a href="medications.php" class="btn btn-secondary" style="margin-left:10px;">
                            Cancel
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- قائمة الأدوية مع Edit / Delete -->
            <div class="card" style="flex: 2;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Your Medications</h3>
                </div>
                
                <?php if(count($medications) > 0): ?>
                    <div class="medications-list">
                        <?php foreach($medications as $med): ?>
                            <div class="medication-item" style="display:flex; align-items:center; justify-content:space-between;">
                                <div style="display:flex; align-items:center;">
                                    <?php if(!empty($med['image_path']) && file_exists($med['image_path'])): ?>
                                        <img src="<?php echo $med['image_path']; ?>" 
                                             style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; margin-right: 15px;">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 8px; margin-right: 15px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-pills" style="font-size: 24px; color: #999;"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div>
                                        <div style="font-weight: bold; font-size: 16px;">
                                            <?php echo htmlspecialchars($med['name']); ?>
                                        </div>
                                        <div style="color: #666; margin-top: 5px; font-size:14px;">
                                            <span style="margin-right: 15px;"><?php echo htmlspecialchars($med['dosage']); ?></span>
                                            <span style="margin-right: 15px;">
                                                <?php 
                                                $freq_map = [
                                                    'once_daily' => 'Once Daily',
                                                    'twice_daily' => 'Twice Daily',
                                                    'three_times' => 'Three Times Daily',
                                                    'three_times_daily' => 'Three Times Daily'
                                                ];
                                                echo $freq_map[$med['frequency']] ?? ucfirst($med['frequency']);
                                                ?>
                                            </span>
                                            <span>
                                                <i class="fas fa-clock"></i> 
                                                <?php echo date('h:i A', strtotime($med['time'])); ?>
                                            </span>
                                        </div>
                                        <?php if(!empty($med['notes'])): ?>
                                            <div style="margin-top: 8px; color: #777; font-size: 13px;">
                                                <?php echo htmlspecialchars($med['notes']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- أزرار Edit / Delete -->
                                <div style="display:flex; flex-direction:column; gap:6px; margin-left:10px;">
                                    <a href="medications.php?edit=<?php echo $med['medicationID']; ?>" 
                                       class="btn btn-secondary" 
                                       style="padding:4px 10px; font-size:12px;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="medications.php?delete=<?php echo $med['medicationID']; ?>" 
                                       class="btn btn-danger" 
                                       style="padding:4px 10px; font-size:12px;"
                                       onclick="return confirm('Are you sure you want to delete this medication?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No medications added yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

