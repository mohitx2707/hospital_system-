<?php
declare(strict_types=1);
ob_start();
session_start();
require_once 'config.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;
use MongoDB\Driver\Command;
use MongoDB\BSON\UTCDateTime;
use MongoDB\BSON\ObjectId;

$manager = Database::getManager();
$dbName = Database::getDbName();

// === TOTAL COUNTS ===
$totalPatientsCmd = new Command(['count' => 'patients']);
$totalPatientsResult = $manager->executeCommand($dbName, $totalPatientsCmd);
$totalPatients = $totalPatientsResult->toArray()[0]->n ?? 0;

$totalAppointmentsCmd = new Command(['count' => 'appointments']);
$totalAppointmentsResult = $manager->executeCommand($dbName, $totalAppointmentsCmd);
$totalAppointments = $totalAppointmentsResult->toArray()[0]->n ?? 0;

// === TODAY'S DATA ===
$todayStart = new UTCDateTime(strtotime('today midnight') * 1000);
$todayEnd = new UTCDateTime(strtotime('tomorrow midnight') * 1000);

$totalTodayCmd = new Command(array(
    'aggregate' => 'appointments',
    'pipeline' => array(
        array('$match' => array('appointment_date' => array('$gte' => $todayStart, '$lt' => $todayEnd))),
        array('$count' => 'total')
    ),
    'cursor' => new stdClass()
));
$totalToday = 0;
try {
    $todayResult = $manager->executeCommand($dbName, $totalTodayCmd);
    $todayData = $todayResult->toArray();
    $totalToday = $todayData[0]->total ?? 0;
} catch (Exception $e) {}

$recentPatientsQuery = new Query(array('status' => 'active'), array('sort' => array('created_at' => -1), 'limit' => 8));
$recentPatients = array();
try {
    $patientsCursor = $manager->executeQuery($dbName . '.patients', $recentPatientsQuery);
    $recentPatients = iterator_to_array($patientsCursor);
} catch (Exception $e) {}

$todayAppointmentsQuery = new Query(
    array('appointment_date' => array('$gte' => $todayStart, '$lt' => $todayEnd)),
    array('sort' => array('appointment_date' => 1), 'limit' => 8)
);
$todayAppointments = array();
try {
    $appointmentsCursor = $manager->executeQuery($dbName . '.appointments', $todayAppointmentsQuery);
    $todayAppointments = iterator_to_array($appointmentsCursor);
} catch (Exception $e) {}

// === SAFE HTML FUNCTION ===
function safe_html($value) {
    if ($value === null) return 'N/A';
    if (is_scalar($value)) {
        return htmlspecialchars((string)$value);
    }
    return 'N/A';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏥 Hospital Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success: #10b981; 
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --glass: rgba(255,255,255,0.95);
            --shadow: 0 25px 50px rgba(0,0,0,0.15);
            --shadow-lg: 0 35px 70px rgba(0,0,0,0.25);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh; 
            padding: 20px 0;
        }
        .container { max-width: 1800px; margin: 0 auto; padding: 0 20px; }
        
        .navbar {
            background: var(--glass);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 20px 40px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .nav-grid {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 40px;
            align-items: center;
        }
        .nav-brand h1 {
            font-size: 2.2em;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }
        .nav-stats {
            display: flex;
            gap: 30px;
            font-size: 1.1em;
            color: #64748b;
        }
        .nav-stats strong { color: var(--info); }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 40px;
        }
        .btn {
            padding: 18px 35px;
            border: none;
            border-radius: 20px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 2px solid transparent;
            color: white;
        }
        .btn-primary { background: rgba(16, 185, 129, 0.9); box-shadow: var(--shadow); }
        .btn-secondary { background: rgba(59, 130, 246, 0.9); box-shadow: var(--shadow); }
        .btn-warning { background: rgba(245, 158, 11, 0.9); box-shadow: var(--shadow); }
        .btn:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }
        .stat-card {
            background: white;
            padding: 35px;
            border-radius: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.4s ease;
        }
        .stat-card:hover { transform: translateY(-10px); }
        .stat-icon { font-size: 3.5em; margin-bottom: 15px; }
        .stat-number { font-size: 3.5em; font-weight: 800; line-height: 1; }
        .stat-label { font-size: 1.2em; color: #64748b; }
        
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        .section {
            background: var(--glass);
            border-radius: 25px;
            box-shadow: var(--shadow);
            overflow: hidden;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .section-header {
            background: var(--primary);
            color: white;
            padding: 25px 35px;
            font-size: 1.5em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 15px;
            justify-content: space-between;
        }
        .section-header span {
            background: rgba(255,255,255,0.2);
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .section-header a {
            color: white;
            text-decoration: none;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .table-container { padding: 30px; max-height: 500px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; }
        th {
            background: rgba(248,250,252,0.8);
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
        }
        td { padding: 18px 15px; border-bottom: 1px solid rgba(241,245,249,0.5); }
        tr:hover { background: rgba(102,126,234,0.08); }
        
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-scheduled { background: #fef3c7; color: #92400e; }
        
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: #64748b;
        }
        .empty-state i { font-size: 4em; margin-bottom: 20px; opacity: 0.5; display: block; }
        .empty-state h3 { font-size: 1.6em; margin-bottom: 15px; }
        
        @media (max-width: 1400px) { .main-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .nav-grid { grid-template-columns: 1fr; text-align: center; gap: 20px; }
            .action-buttons { flex-direction: column; align-items: center; }
            .btn { width: 100%; max-width: 300px; justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- TOP NAVBAR -->
        <div class="navbar">
            <div class="nav-grid">
                <div class="nav-brand">
                    <h1><i class="fas fa-hospital-user"></i> Hospital Dashboard</h1>
                    <p style="color: #64748b; margin: 0; font-size: 0.95em;">
                        <?= date('F j, Y g:i A') ?> IST | Total: <?= $totalPatients ?> Patients
                    </p>
                </div>
                
                <div class="nav-stats">
                    <div>Patients: <strong><?= $totalPatients ?></strong></div>
                    <div>Today: <strong><?= $totalToday ?></strong></div>
                    <div>All: <strong><?= $totalAppointments ?></strong></div>
                </div>
            </div>
        </div>

        <!-- BIG ACTION BUTTONS -->
        <div class="action-buttons">
            <a href="patients.php" class="btn btn-primary">
                <i class="fas fa-users"></i>
                Manage Patients (<?= $totalPatients ?>)
            </a>
            <a href="appointments.php" class="btn btn-secondary">
                <i class="fas fa-calendar-alt"></i>
                Manage Appointments (<?= $totalAppointments ?>)
            </a>
            <a href="patients.php" class="btn btn-warning">
                <i class="fas fa-user-plus"></i>
                Add New Patient
            </a>
            <a href="appointments.php" class="btn btn-warning">
                <i class="fas fa-calendar-plus"></i>
                New Appointment
            </a>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users" style="color: var(--success);"></i>
                <div class="stat-number" style="color: var(--success);"><?= $totalPatients ?></div>
                <div class="stat-label">Total Patients</div>
                <a href="patients.php" style="color: var(--success);">View All →</a>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar-day" style="color: var(--info);"></i>
                <div class="stat-number" style="color: var(--info);"><?= $totalToday ?></div>
                <div class="stat-label">Today Appointments</div>
                <a href="appointments.php" style="color: var(--info);">View All →</a>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar-alt" style="color: var(--warning);"></i>
                <div class="stat-number" style="color: var(--warning);"><?= $totalAppointments ?></div>
                <div class="stat-label">Total Appointments</div>
                <a href="appointments.php" style="color: var(--warning);">View All →</a>
            </div>
        </div>

        <!-- MAIN TABLES -->
        <div class="main-grid">
            <!-- PATIENTS -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-user-injured"></i> Recent Patients (<?= count($recentPatients) ?>)
                    <a href="patients.php">View All →</a>
                </div>
                <div class="table-container">
                    <?php if(empty($recentPatients)): ?>
                        <div class="empty-state">
                            <i class="fas fa-user-slash"></i>
                            <h3>No Patients Yet</h3>
                            <a href="patients.php" class="btn btn-primary">Add First Patient</a>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Age</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentPatients as $patient): ?>
                            <tr>
                                <td><strong><?= safe_html($patient->name ?? 'N/A') ?></strong></td>
                                <td><?= safe_html($patient->phone ?? 'N/A') ?></td>
                                <td><?= safe_html($patient->age ?? 'N/A') ?></td>
                                <td><span class="status-badge status-active"><?= safe_html($patient->status ?? 'Active') ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- APPOINTMENTS -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-calendar-day"></i> Today Appointments (<?= $totalToday ?>)
                    <a href="appointments.php">View All →</a>
                </div>
                <div class="table-container">
                    <?php if(empty($todayAppointments)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No Appointments Today</h3>
                            <a href="appointments.php" class="btn btn-secondary">Schedule First</a>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($todayAppointments as $apt): ?>
                            <tr>
                                <td><strong><?= safe_html($apt->patient_name ?? 'N/A') ?></strong></td>
                                <td><?= safe_html(substr($apt->doctor ?? 'N/A', 0, 15)) ?></td>
                                <td>
                                    <?php if(isset($apt->appointment_date) && $apt->appointment_date instanceof UTCDateTime): ?>
                                        <?= $apt->appointment_date->toDateTime()->format('H:i') ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-badge status-scheduled"><?= safe_html($apt->status ?? 'Scheduled') ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- BOTTOM QUICK ACTIONS -->
        <div style="background: var(--glass); padding: 30px; border-radius: 25px; text-align: center; box-shadow: var(--shadow); margin-top: 30px;">
            <h3 style="color: #64748b; margin-bottom: 25px;">
                <i class="fas fa-bolt"></i> Quick Actions
            </h3>
            <div class="action-buttons">
                <a href="patients.php" class="btn btn-primary">👥 Patients</a>
                <a href="appointments.php" class="btn btn-secondary">📅 Appointments</a>
                <a href="patients.php" class="btn btn-warning">➕ Add Patient</a>
                <a href="appointments.php" class="btn btn-warning">📝 New Appt</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>
