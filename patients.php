<?php
declare(strict_types=1);
ob_start();
session_start();
require_once 'config.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Query;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$manager = Database::getManager();
$dbName = Database::getDbName();
$message = '';
$patient = null;

// **FIXED: Safe conversion function**
function convertMongoDoc($doc) {
    if (!$doc) return null;
    $array = json_decode(json_encode($doc), true);
    if (isset($array['_id']['$oid'])) {
        $array['_id'] = $array['_id']['$oid'];
    }
    return (object)$array;
}

// **1. HANDLE POST FIRST** (Create/Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = [
            'name' => trim($_POST['name']),
            'phone' => trim($_POST['phone']),
            'email' => trim($_POST['email']),
            'age' => (int)($_POST['age'] ?? 0),
            'gender' => $_POST['gender'] ?: null,
            'address' => trim($_POST['address']),
            'emergency_contact' => trim($_POST['emergency_contact']),
            'medical_history' => trim($_POST['medical_history']),
            'status' => $_POST['status'] ?? 'active'
        ];

        $bulk = new BulkWrite();
        if (!empty($_POST['edit_id']) && $_POST['edit_id'] !== '') {
            // UPDATE
            $data['updated_at'] = new UTCDateTime();
            $bulk->update(
                ['_id' => new ObjectId($_POST['edit_id'])],
                ['$set' => $data]
            );
            $message = "✅ Patient updated successfully!";
        } else {
            // CREATE
            $data['created_at'] = new UTCDateTime();
            $data['updated_at'] = new UTCDateTime();
            $bulk->insert($data);
            $message = "✅ Patient added successfully!";
        }
        
        $manager->executeBulkWrite("{$dbName}.patients", $bulk);
        $patient = null; // Reset form
        
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
    }
}

// **2. HANDLE DELETE**
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    try {
        $bulk = new BulkWrite();
        $bulk->delete(['patient_id' => new ObjectId($_GET['delete'])]);
        $manager->executeBulkWrite("{$dbName}.appointments", $bulk);
        
        $bulk = new BulkWrite();
        $bulk->delete(['_id' => new ObjectId($_GET['delete'])]);
        $manager->executeBulkWrite("{$dbName}.patients", $bulk);
        $message = "🗑️ Patient and appointments deleted successfully!";
    } catch (Exception $e) {
        $message = "❌ Delete failed: " . $e->getMessage();
    }
}

// **3. HANDLE EDIT**
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $query = new Query(['_id' => new ObjectId($_GET['edit'])]);
        $cursor = $manager->executeQuery("{$dbName}.patients", $query);
        $results = $cursor->toArray();
        
        if (!empty($results)) {
            $patient = convertMongoDoc($results[0]);
        } else {
            $message = "❌ Patient not found!";
        }
    } catch (Exception $e) {
        $message = "❌ Failed to load patient: " . $e->getMessage();
    }
}

// **4. LOAD ALL PATIENTS**
$patients = [];
try {
    $query = new Query([], ['sort' => ['created_at' => -1]]);
    $cursor = $manager->executeQuery("{$dbName}.patients", $query);
    $rawResults = iterator_to_array($cursor);
    
    foreach ($rawResults as $rawPatient) {
        $patients[] = convertMongoDoc($rawPatient);
    }
} catch (Exception $e) {
    $message = "❌ Failed to load patients!";
}

// **SAFE DISPLAY FUNCTION - FIXES htmlspecialchars ERROR**
function safeDisplay($value) {
    if ($value === null || $value === '') {
        return '';
    }
    if (is_int($value) || is_float($value)) {
        return (string)$value;
    }
    return htmlspecialchars((string)$value);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Patient Management</title>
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
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #fee2e8; color: #991b0b; }
        @media (max-width: 1200px) { .main-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-injured"></i> Patient Management</h1>
            <p>Complete CRUD Operations for Patients</p>
        </div>

        <?php if($message): ?>
            <div class="message <?= strpos($message, '❌') !== false || strpos($message, 'failed') !== false ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="main-grid">
            <!-- PATIENT FORM -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-user-plus"></i> 
                    <?= $patient ? 'Edit Patient' : 'Add New Patient' ?>
                </div>
                <form method="POST" class="form-grid">
                    <input type="hidden" name="edit_id" value="<?= safeDisplay($patient->_id ?? '') ?>">
                    
                    <div>
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input name="name" value="<?= safeDisplay($patient->name ?? '') ?>" required>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-phone"></i> Phone *</label>
                        <input name="phone" type="tel" value="<?= safeDisplay($patient->phone ?? '') ?>" required>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input name="email" type="email" value="<?= safeDisplay($patient->email ?? '') ?>">
                    </div>
                    
                    <div>
                        <label><i class="fas fa-birthday-cake"></i> Age</label>
                        <input name="age" type="number" min="1" max="120" value="<?= safeDisplay($patient->age ?? '') ?>">
                    </div>
                    
                    <div>
                        <label><i class="fas fa-venus-mars"></i> Gender</label>
                        <select name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male" <?= ($patient->gender ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($patient->gender ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($patient->gender ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea name="address" rows="3"><?= safeDisplay($patient->address ?? '') ?></textarea>
                    </div>
                    
                    <div>
                        <label><i class="fas fa-user-friends"></i> Emergency Contact</label>
                        <input name="emergency_contact" type="tel" value="<?= safeDisplay($patient->emergency_contact ?? '') ?>">
                    </div>
                    
                    <div>
                        <label><i class="fas fa-notes-medical"></i> Status</label>
                        <select name="status">
                            <option value="active" <?= ($patient->status ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($patient->status ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label><i class="fas fa-file-medical"></i> Medical History</label>
                        <textarea name="medical_history" rows="4"><?= safeDisplay($patient->medical_history ?? '') ?></textarea>
                    </div>
                    
                    <div style="grid-column: span 2; display: flex; gap: 15px;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            <i class="fas fa-save"></i> 
                            <?= $patient ? 'Update Patient' : 'Add Patient' ?>
                        </button>
                        <?php if($patient): ?>
                        <a href="patients.php" class="btn btn-secondary" style="flex: 1;">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- PATIENTS LIST -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-list"></i> All Patients (<?= count($patients) ?>)
                </div>
                <div class="table-responsive" style="padding: 20px;">
                    <?php if (empty($patients)): ?>
                        <p style="text-align: center; padding: 40px; color: #64748b;">No patients found. Add your first patient!</p>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Age</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($patients as $p): ?>
                            <tr>
                                <td><strong><?= safeDisplay($p->name ?? 'N/A') ?></strong></td>
                                <td><?= safeDisplay($p->phone ?? 'N/A') ?></td>
                                <td><?= safeDisplay($p->age ?? 'N/A') ?></td>
                                <td>
                                    <span class="status-badge status-<?= safeDisplay($p->status ?? 'active') ?>">
                                        <?= ucfirst(safeDisplay($p->status ?? 'Active')) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?= safeDisplay($p->_id) ?>" class="btn btn-primary" style="padding: 8px 12px; font-size: 12px;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= safeDisplay($p->_id) ?>" class="btn btn-danger" style="padding: 8px 12px; font-size: 12px;" 
                                       onclick="return confirm('Delete this patient and all their appointments?')">
                                        <i class="fas fa-trash"></i>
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

        <div style="text-align: center; margin-top: 30px;">
            <a href="dashboard.php" class="btn btn-primary" style="font-size: 18px; padding: 20px 50px;">
                <i class="fas fa-chart-bar"></i> Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>
