<?php
declare(strict_types=1);
ob_start();
session_start();
require_once 'config.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Query;
use MongoDB\Driver\Command;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$manager = Database::getManager();
$dbName = Database::getDbName();
$message = '';
$appointment = null;
$error_details = '';

// === GET ALL PATIENTS FOR DROPDOWN ===
$patientsList = [];
try {
    $patientsQuery = new Query(['status' => 'active'], ['sort' => ['name' => 1]]);
    $patientsCursor = $manager->executeQuery("{$dbName}.patients", $patientsQuery);
    $patientsList = iterator_to_array($patientsCursor);
} catch (Exception $e) {
    $error_details = "Patients load error: " . $e->getMessage();
}

// === HANDLE FORM SUBMISSION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        if (empty($_POST['patient_id']) || empty($_POST['doctor']) || empty($_POST['department']) || empty($_POST['appointment_date'])) {
            throw new Exception("All required fields must be filled!");
        }

        $patient_id = new ObjectId($_POST['patient_id']);
        
        // Get patient name for denormalization
        $patientQuery = new Query(['_id' => $patient_id]);
        $patientCursor = $manager->executeQuery("{$dbName}.patients", $patientQuery);
        $patientData = iterator_to_array($patientCursor);
        $patientName = $patientData[0]->name ?? 'Unknown Patient';
        $patientPhone = $patientData[0]->phone ?? '';

        $data = [
            'patient_id' => $patient_id,
            'patient_name' => $patientName,
            'phone' => $patientPhone,
            'doctor' => trim($_POST['doctor']),
            'department' => trim($_POST['department']),
            'appointment_date' => new UTCDateTime(strtotime($_POST['appointment_date'] . ' ' . ($_POST['time'] ?? '10:00:00')) * 1000),
            'status' => $_POST['status'] ?? 'scheduled',
            'queue_number' => (int)($_POST['queue_number'] ?? 0),
            'notes' => trim($_POST['notes'] ?? ''),
            'created_at' => new UTCDateTime(),
            'updated_at' => new UTCDateTime()
        ];

        $bulk = new BulkWrite();
        
        if (!empty($_POST['edit_id'])) {
            // UPDATE
            $bulk->update(
                ['_id' => new ObjectId($_POST['edit_id'])],
                ['$set' => $data]
            );
            $message = "✅ Appointment updated successfully!";
        } else {
            // CREATE
            $bulk->insert($data);
            $message = "✅ New appointment created successfully!";
        }
        
        $result = $manager->executeBulkWrite("{$dbName}.appointments", $bulk);
        error_log("BulkWrite result: " . print_r($result, true));
        
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $error_details = $e->getTraceAsString();
        error_log("Appointment Error: " . $e->getMessage());
    }
}

// === DELETE APPOINTMENT ===
if (!empty($_GET['delete'])) {
    try {
        $bulk = new BulkWrite();
        $bulk->delete(['_id' => new ObjectId($_GET['delete'])]);
        $manager->executeBulkWrite("{$dbName}.appointments", $bulk);
        $message = "🗑️ Appointment deleted successfully!";
        header("Location: appointments.php?success=deleted");
        exit;
    } catch (Exception $e) {
        $message = "❌ Delete failed: " . $e->getMessage();
    }
}

// === LOAD APPOINTMENT FOR EDIT ===
if (!empty($_GET['edit'])) {
    try {
        $query = new Query(['_id' => new ObjectId($_GET['edit'])]);
        $cursor = $manager->executeQuery("{$dbName}.appointments", $query);
        $results = $cursor->toArray();
        $appointment = $results[0] ?? null;
        
        if (!$appointment) {
            $message = "❌ Appointment not found!";
        }
    } catch (Exception $e) {
        $message = "❌ Load failed: " . $e->getMessage();
    }
}

// === LOAD RECENT APPOINTMENTS ===
$appointments = [];
try {
    $query = new Query([], ['sort' => ['created_at' => -1], 'limit' => 20]);
    $cursor = $manager->executeQuery("{$dbName}.appointments", $query);
    $appointments = iterator_to_array($cursor);
} catch (Exception $e) {
    $error_details = "Appointments load error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📅 Appointment Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success: #10b981; --danger: #ef4444; --warning: #f59e0b;
            --glass: rgba(255,255,255,0.95); --shadow: 0 25px 50px rgba(0,0,0,0.15);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--primary); min-height: 100vh; padding: 20px; }
        .container { max-width: 1600px; margin: 0 auto; }
        .header { background: var(--glass); border-radius: 25px; padding: 35px; text-align: center; box-shadow: var(--shadow); margin-bottom: 30px; }
        .header h1 { font-size: 3em; background: linear-gradient(45deg, #ff6b6b, #4ecdc4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .main-grid { display: grid; grid-template-columns: 1fr 450px; gap: 40px; }
        .section { background: var(--glass); border-radius: 25px; box-shadow: var(--shadow); overflow: hidden; }
        .section-header { background: var(--primary); color: white; padding: 25px 35px; font-size: 1.5em; font-weight: 600; }
        .form-grid { padding: 40px; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
        input, select, textarea { width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 16px; transition: all 0.3s; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #4ecdc4; box-shadow: 0 0 0 3px rgba(78,205,196,0.1); }
        .btn { padding: 16px 30px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
        .btn-primary { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-secondary { background: #64748b; color: white; }
        .message { padding: 25px; margin-bottom: 20px; border-radius: 16px; font-weight: 700; text-align: center; font-size: 18px; }
        .message.success { background: #d1fae5; color: #065f46; border: 3px solid #a7f3d0; }
        .message.error { background: #fee2e2; color: #991b1b; border: 3px solid #fca5a5; }
        .table-responsive { overflow-x: auto; }
        .debug { background: #1e293b; color: #94a3b8; padding: 20px; border-radius: 12px; font-family: monospace; font-size: 12px; margin-top: 20px; max-height: 200px; overflow-y: auto; }
        @media (max-width: 1200px) { .main-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-calendar-plus"></i> Appointment Management</h1>
            <p>Complete Hospital Appointment System | <?= count($patientsList) ?> Active Patients</p>
        </div>

        <?php if($message): ?>
            <div class="message <?= strpos($message, '❌') !== false || strpos($message, 'failed') !== false ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if($error_details): ?>
            <div class="debug">
                <strong>Debug Info:</strong><br><?= htmlspecialchars($error_details) ?>
            </div>
        <?php endif; ?>

        <div class="main-grid">
            <!-- APPOINTMENT FORM -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-plus-circle"></i> 
                    <?= $appointment ? 'Edit Appointment' : 'Schedule New Appointment' ?>
                </div>
                
                <form method="POST" class="form-grid">
                    <input type="hidden" name="edit_id" value="<?= $appointment->_id ?? '' ?>">
                    
                    <div>
                        <label><i class="fas fa-user-md"></i> Select Patient <span style="color: #ef4444;">*</span></label>
                        <select name="patient_id" required>
                            <option value="">Choose Patient...</option>
                            <?php foreach($patientsList as $patient): ?>
                                <option value="<?= $patient->_id ?>" 
                                    <?= ($appointment && (string)$appointment->patient_id === (string)$patient->_id) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($patient->name) ?> (<?= htmlspecialchars($patient->phone) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-stethoscope"></i> Doctor <span style="color: #ef4444;">*</span></label>
                        <select name="doctor" required>
                            <option value="">Select Doctor</option>
                            <option value="Dr. John Smith" <?= ($appointment->doctor ?? '') === 'Dr. John Smith' ? 'selected' : '' ?>>Dr. John Smith (Cardiology)</option>
                            <option value="Dr. Sarah Johnson" <?= ($appointment->doctor ?? '') === 'Dr. Sarah Johnson' ? 'selected' : '' ?>>Dr. Sarah Johnson (Neurology)</option>
                            <option value="Dr. Michael Lee" <?= ($appointment->doctor ?? '') === 'Dr. Michael Lee' ? 'selected' : '' ?>>Dr. Michael Lee (Orthopedics)</option>
                            <option value="Dr. Priya Patel" <?= ($appointment->doctor ?? '') === 'Dr. Priya Patel' ? 'selected' : '' ?>>Dr. Priya Patel (Pediatrics)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-building-medical"></i> Department <span style="color: #ef4444;">*</span></label>
                        <select name="department" required>
                            <option value="">Select Department</option>
                            <option value="Cardiology" <?= ($appointment->department ?? '') === 'Cardiology' ? 'selected' : '' ?>>Cardiology</option>
                            <option value="Neurology" <?= ($appointment->department ?? '') === 'Neurology' ? 'selected' : '' ?>>Neurology</option>
                            <option value="Orthopedics" <?= ($appointment->department ?? '') === 'Orthopedics' ? 'selected' : '' ?>>Orthopedics</option>
                            <option value="Pediatrics" <?= ($appointment->department ?? '') === 'Pediatrics' ? 'selected' : '' ?>>Pediatrics</option>
                        </select>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-calendar"></i> Appointment Date <span style="color: #ef4444;">*</span></label>
                        <input name="appointment_date" type="date" 
                               value="<?= $appointment->appointment_date ? $appointment->appointment_date->toDateTime()->format('Y-m-d') : date('Y-m-d') ?>" 
                               required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div>
                        <label><i class="fas fa-clock"></i> Time</label>
                        <input name="time" type="time" value="<?= $appointment->appointment_date ? $appointment->appointment_date->toDateTime()->format('H:i') : '10:00' ?>" step="900">
                    </div>
                    
                    <div>
                        <label><i class="fas fa-list"></i> Status</label>
                        <select name="status">
                            <option value="scheduled" <?= ($appointment->status ?? 'scheduled') === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                            <option value="completed" <?= ($appointment->status ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= ($appointment->status ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="no-show" <?= ($appointment->status ?? '') === 'no-show' ? 'selected' : '' ?>>No Show</option>
                        </select>
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label><i class="fas fa-sticky-note"></i> Doctor Notes</label>
                        <textarea name="notes" rows="4" placeholder="Additional notes about the appointment..."><?= htmlspecialchars($appointment->notes ?? '') ?></textarea>
                    </div>
                    
                    <div style="grid-column: span 2; display: flex; gap: 15px; align-items: center;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            <i class="fas fa-save"></i> 
                            <?= $appointment ? 'Update Appointment' : 'Create Appointment' ?>
                        </button>
                        <?php if($appointment): ?>
                            <a href="appointments.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- RECENT APPOINTMENTS TABLE -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-list"></i> Recent Appointments (<?= count($appointments) ?>)
                </div>
                <div class="table-responsive" style="padding: 20px;">
                    <?php if(empty($appointments)): ?>
                        <div style="text-align: center; padding: 40px; color: #64748b;">
                            <i class="fas fa-calendar-times" style="font-size: 4em; margin-bottom: 20px;"></i>
                            <h3>No appointments yet</h3>
                            <p>Create your first appointment using the form above!</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($appointments as $apt): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($apt->patient_name ?? 'N/A') ?></strong></td>
                                <td><?= htmlspecialchars($apt->doctor ?? 'N/A') ?></td>
                                <td>
                                    <?php if(isset($apt->appointment_date) && $apt->appointment_date instanceof UTCDateTime): ?>
                                        <?= $apt->appointment_date->toDateTime()->format('M j, Y g:i A') ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge" style="
                                        <?php 
                                        $status = $apt->status ?? 'scheduled';
                                        if($status === 'scheduled') echo 'background: #fef3c7; color: #92400e;';
                                        elseif($status === 'completed') echo 'background: #d1fae5; color: #065f46;';
                                        elseif($status === 'cancelled') echo 'background: #fee2e2; color: #991b1b;';
                                        else echo 'background: #f3e8ff; color: #7c3aed;';
                                        ?>
                                    "><?= ucfirst($status) ?></span>
                                </td>
                                <td>
                                    <a href="?edit=<?= $apt->_id ?>" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <br><br>
                                    <a href="?delete=<?= $apt->_id ?>" class="btn btn-danger" style="padding: 8px 16px; font-size: 13px;" 
                                       onclick="return confirm('Delete this appointment? This cannot be undone!')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 40px; padding: 30px; background: var(--glass); border-radius: 20px;">
            <a href="dashboard.php" class="btn btn-primary" style="font-size: 18px; padding: 20px 60px;">
                <i class="fas fa-tachometer-alt"></i> Dashboard Home
            </a>
            &nbsp;
            <a href="patients.php" class="btn btn-secondary" style="font-size: 18px; padding: 20px 60px;">
                <i class="fas fa-users"></i> Manage Patients
            </a>
        </div>

        <!-- DEBUG INFO (Remove in production) -->
        <?php if($_GET['debug'] ?? false): ?>
        <div style="margin-top: 40px;">
            <h3>Debug Information:</h3>
            <p><strong>Patients loaded:</strong> <?= count($patientsList) ?></p>
            <p><strong>Appointments loaded:</strong> <?= count($appointments) ?></p>
            <p><strong>Current appointment:</strong> <?= $appointment ? 'Yes' : 'No' ?></p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>
