<?php
session_start();
include 'database.php';
include 'language.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'doctor') {
    header('Location: dashboard.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];

// Get patients list
$patients = getResults("SELECT * FROM users WHERE user_type = 'patient'");

// Handle prescription actions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['add_prescription'])) {
        $patientID = escapeInput($_POST['patientID']);
        $medication_name = escapeInput($_POST['medication_name']);
        $dosage = escapeInput($_POST['dosage']);
        $frequency = escapeInput($_POST['frequency']);
        $instructions = escapeInput($_POST['instructions']);
        $start_date = escapeInput($_POST['start_date']);
        $end_date = escapeInput($_POST['end_date']);
        
        $sql = "INSERT INTO prescriptions (patientID, doctorID, medication_name, dosage, frequency, instructions, start_date, end_date) 
                VALUES ('$patientID', '$doctor_id', '$medication_name', '$dosage', '$frequency', '$instructions', '$start_date', '$end_date')";
        
        if(executeQuery($sql)) {
            $success = "Prescription added successfully!";
        } else {
            $error = "Failed to add prescription. Please try again.";
        }
    }
    
    if(isset($_POST['update_prescription'])) {
        $prescriptionID = escapeInput($_POST['prescriptionID']);
        $medication_name = escapeInput($_POST['medication_name']);
        $dosage = escapeInput($_POST['dosage']);
        $frequency = escapeInput($_POST['frequency']);
        $instructions = escapeInput($_POST['instructions']);
        $start_date = escapeInput($_POST['start_date']);
        $end_date = escapeInput($_POST['end_date']);
        
        $sql = "UPDATE prescriptions SET 
                medication_name = '$medication_name',
                dosage = '$dosage',
                frequency = '$frequency',
                instructions = '$instructions',
                start_date = '$start_date',
                end_date = '$end_date'
                WHERE prescriptionID = '$prescriptionID' AND doctorID = '$doctor_id'";
        
        if(executeQuery($sql)) {
            $success = "Prescription updated successfully!";
        } else {
            $error = "Failed to update prescription. Please try again.";
        }
    }
}

// Get doctor's prescriptions
$prescriptions = getResults("
    SELECT p.*, u.name as patient_name 
    FROM prescriptions p 
    JOIN users u ON p.patientID = u.userID 
    WHERE p.doctorID = $doctor_id 
    ORDER BY p.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="<?php echo $current_lang == 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions - RemediCare</title>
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
                    <li><a href="prescriptions.php" class="active"><i class="fas fa-prescription"></i> Prescriptions</a></li>
                    <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <?php echo t('appointments'); ?></a></li>
                    <li><a href="communication.php"><i class="fas fa-comments"></i> <?php echo t('communication'); ?></a></li>
                    <li><a href="profile.php"><i class="fas fa-user"></i> <?php echo t('profile'); ?></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?></a></li>
                </ul>
            </div>
        </div>

        <div class="row">
            <!-- Add/Edit Prescription Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-prescription"></i> 
                        <?php echo isset($_GET['edit']) ? 'Edit Prescription' : 'Add New Prescription'; ?>
                    </h3>
                </div>
                
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php
                    $editing_prescription = null;
                    if(isset($_GET['edit'])) {
                        $prescriptionID = escapeInput($_GET['edit']);
                        $editing_prescription = getResults("SELECT * FROM prescriptions WHERE prescriptionID = '$prescriptionID' AND doctorID = '$doctor_id'")[0];
                    }
                    ?>
                    
                    <div class="form-group">
                        <label class="form-label">Patient</label>
                        <select name="patientID" class="form-control" required <?php echo $editing_prescription ? 'disabled' : ''; ?>>
                            <option value="">Select Patient</option>
                            <?php foreach($patients as $patient): ?>
                                <option value="<?php echo $patient['userID']; ?>" 
                                    <?php echo $editing_prescription && $editing_prescription['patientID'] == $patient['userID'] ? 'selected' : ''; ?>>
                                    <?php echo $patient['name']; ?> (<?php echo $patient['email']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if($editing_prescription): ?>
                            <input type="hidden" name="patientID" value="<?php echo $editing_prescription['patientID']; ?>">
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Medication Name</label>
                        <input type="text" name="medication_name" class="form-control" 
                               value="<?php echo $editing_prescription ? $editing_prescription['medication_name'] : ''; ?>" 
                               placeholder="e.g., Aspirin" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Dosage</label>
                        <input type="text" name="dosage" class="form-control" 
                               value="<?php echo $editing_prescription ? $editing_prescription['dosage'] : ''; ?>" 
                               placeholder="e.g., 500mg" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Frequency</label>
                        <select name="frequency" class="form-control" required>
                            <option value="once_daily" <?php echo $editing_prescription && $editing_prescription['frequency'] == 'once_daily' ? 'selected' : ''; ?>>Once Daily</option>
                            <option value="twice_daily" <?php echo $editing_prescription && $editing_prescription['frequency'] == 'twice_daily' ? 'selected' : ''; ?>>Twice Daily</option>
                            <option value="three_times_daily" <?php echo $editing_prescription && $editing_prescription['frequency'] == 'three_times_daily' ? 'selected' : ''; ?>>Three Times Daily</option>
                            <option value="four_times_daily" <?php echo $editing_prescription && $editing_prescription['frequency'] == 'four_times_daily' ? 'selected' : ''; ?>>Four Times Daily</option>
                            <option value="as_needed" <?php echo $editing_prescription && $editing_prescription['frequency'] == 'as_needed' ? 'selected' : ''; ?>>As Needed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Instructions</label>
                        <textarea name="instructions" class="form-control" placeholder="Special instructions..." rows="3"><?php echo $editing_prescription ? $editing_prescription['instructions'] : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" 
                               value="<?php echo $editing_prescription ? $editing_prescription['start_date'] : date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">End Date (Optional)</label>
                        <input type="date" name="end_date" class="form-control" 
                               value="<?php echo $editing_prescription ? $editing_prescription['end_date'] : ''; ?>">
                    </div>
                    
                    <?php if($editing_prescription): ?>
                        <input type="hidden" name="prescriptionID" value="<?php echo $editing_prescription['prescriptionID']; ?>">
                        <button type="submit" name="update_prescription" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Prescription
                        </button>
                        <a href="prescriptions.php" class="btn btn-secondary">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="add_prescription" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Prescription
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Prescriptions List -->
            <div class="card" style="flex: 2;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Your Prescriptions</h3>
                    <span class="badge"><?php echo count($prescriptions); ?> prescriptions</span>
                </div>
                
                <?php if(count($prescriptions) > 0): ?>
                    <?php foreach($prescriptions as $pres): ?>
                        <div class="prescription-item <?php echo $pres['is_active'] ? 'active' : 'inactive'; ?>">
                            <div class="prescription-header">
                                <div class="prescription-info">
                                    <div class="prescription-medication">
                                        <strong><?php echo $pres['medication_name']; ?></strong>
                                        <span class="prescription-dosage"><?php echo $pres['dosage']; ?></span>
                                    </div>
                                    <div class="prescription-patient">
                                        For: <?php echo $pres['patient_name']; ?>
                                    </div>
                                </div>
                                <div class="prescription-status">
                                    <span class="status-badge <?php echo $pres['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $pres['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="prescription-details">
                                <div class="prescription-frequency">
                                    <i class="fas fa-redo"></i>
                                    <?php 
                                    $freq_map = [
                                        'once_daily' => 'Once Daily',
                                        'twice_daily' => 'Twice Daily',
                                        'three_times_daily' => 'Three Times Daily',
                                        'four_times_daily' => 'Four Times Daily',
                                        'as_needed' => 'As Needed'
                                    ];
                                    echo $freq_map[$pres['frequency']];
                                    ?>
                                </div>
                                <div class="prescription-dates">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('M j, Y', strtotime($pres['start_date'])); ?>
                                    <?php if($pres['end_date']): ?>
                                        - <?php echo date('M j, Y', strtotime($pres['end_date'])); ?>
                                    <?php else: ?>
                                        - No end date
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if($pres['instructions']): ?>
                                <div class="prescription-instructions">
                                    <strong>Instructions:</strong> <?php echo $pres['instructions']; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="prescription-actions">
                                <a href="prescriptions.php?edit=<?php echo $pres['prescriptionID']; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <?php if($pres['is_active']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="prescriptionID" value="<?php echo $pres['prescriptionID']; ?>">
                                        <button type="submit" name="deactivate_prescription" class="btn btn-warning btn-sm">
                                            <i class="fas fa-pause"></i> Deactivate
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="prescriptionID" value="<?php echo $pres['prescriptionID']; ?>">
                                        <button type="submit" name="activate_prescription" class="btn btn-success btn-sm">
                                            <i class="fas fa-play"></i> Activate
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No prescriptions created yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>