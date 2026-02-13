<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\Command;
use MongoDB\Driver\BulkWrite;

try {

    // 1️⃣ Extension check
    if (!extension_loaded('mongodb')) {
        throw new Exception('MongoDB PHP extension NOT loaded');
    }

    // 2️⃣ Direct driver connection (MOST RELIABLE)
    $manager = new Manager("mongodb://127.0.0.1:27017");

    // 3️⃣ PING server (REAL connection test)
    $command = new Command(['ping' => 1]);
    $manager->executeCommand('admin', $command);

    // 4️⃣ WRITE test
    $bulk = new BulkWrite();
    $id = $bulk->insert([
        'status' => 'ok',
        'checked_at' => new MongoDB\BSON\UTCDateTime()
    ]);

    $manager->executeBulkWrite('test_db.health_check', $bulk);

    echo "✅ MongoDB DRIVER FULLY WORKING<br>";
    echo "Inserted ID: " . (string)$id;

} catch (Exception $e) {
    echo "❌ MongoDB FAILED<br>";
    echo $e->getMessage();
}
