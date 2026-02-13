<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\Command;
use Kreait\Firebase\Factory;

class Database {
    private static $manager;
    private static $firebase;
    private static $dbName = 'hospital_management';
    
    public static function getManager(): Manager {
        if (!self::$manager) {
            self::$manager = new Manager("mongodb://127.0.0.1:27017");
            self::createIndexes();
        }
        return self::$manager;
    }
    
    /**
     * 🔥 PERFECT FIREBASE CONNECTION
     */
    public static function getFirebase() {
        if (!self::$firebase) {
            try {
                $factory = (new Factory)
                    ->withServiceAccount(__DIR__ . '/firebase-credentials.json')
                    ->withDatabaseUri('https://mohit-50e70-default-rtdb.firebaseio.com/');
                self::$firebase = $factory->createRealtimeDatabase();
            } catch (Exception $e) {
                error_log("Firebase init failed: " . $e->getMessage());
                self::$firebase = null;
            }
        }
        return self::$firebase;
    }
    
    /**
     * 🔥 SYNC MongoDB → Firebase (Call after MongoDB insert/update)
     */
    public static function syncPatient($patientId): bool {
        try {
            $firebase = self::getFirebase();
            if (!$firebase) return false;
            
            $manager = self::getManager();
            $query = new MongoDB\Driver\Query(['_id' => new MongoDB\BSON\ObjectId($patientId)]);
            $cursor = $manager->executeQuery(self::$dbName . '.patients', $query);
            $patient = $cursor->toArray()[0] ?? null;
            
            if ($patient) {
                $firebase->getReference("patients/" . (string)$patient->_id)->set([
                    'name' => (string)($patient->name ?? ''),
                    'phone' => (string)($patient->phone ?? ''),
                    'email' => (string)($patient->email ?? ''),
                    'updated_at' => time(),
                    'is_live' => true
                ]);
                return true;
            }
        } catch (Exception $e) {
            error_log("Sync Patient Error: " . $e->getMessage());
        }
        return false;
    }
    
    /**
     * 🔥 SYNC MongoDB → Firebase (Appointments)
     */
    public static function syncAppointment($appointmentId): bool {
        try {
            $firebase = self::getFirebase();
            if (!$firebase) return false;
            
            $manager = self::getManager();
            $query = new MongoDB\Driver\Query(['_id' => new MongoDB\BSON\ObjectId($appointmentId)]);
            $cursor = $manager->executeQuery(self::$dbName . '.appointments', $query);
            $appointment = $cursor->toArray()[0] ?? null;
            
            if ($appointment) {
                $firebase->getReference("appointments/" . (string)$appointment->_id)->set([
                    'patient_id' => (string)($appointment->patient_id ?? ''),
                    'appointment_date' => (string)($appointment->appointment_date ?? ''),
                    'status' => (string)($appointment->status ?? 'pending'),
                    'updated_at' => time(),
                    'is_live' => true
                ]);
                return true;
            }
        } catch (Exception $e) {
            error_log("Sync Appointment Error: " . $e->getMessage());
        }
        return false;
    }
    
    /**
     * 🔥 LIVE DATA: FETCH FROM FIREBASE FIRST (Real-time website data)
     */
    public static function getLivePatients(): array {
        $firebasePatients = self::getFirebasePatients();
        $mongoPatients = self::getMongoPatients();
        
        $liveData = [];
        
        // 🔥 PRIORITY: Firebase data (real-time from website)
        foreach ($firebasePatients as $id => $patient) {
            $liveData[] = [
                '_id' => $id,
                'name' => $patient['name'] ?? '',
                'phone' => $patient['phone'] ?? '',
                'email' => $patient['email'] ?? '',
                'updated_at' => $patient['updated_at'] ?? 0,
                'is_live' => true,
                'source' => 'firebase'
            ];
        }
        
        // 🔥 MERGE MongoDB data (if not in Firebase)
        foreach ($mongoPatients as $patient) {
            $id = (string)$patient->_id;
            if (!isset($firebasePatients[$id])) {
                $liveData[] = [
                    '_id' => $id,
                    'name' => $patient->name ?? '',
                    'phone' => $patient->phone ?? '',
                    'email' => $patient->email ?? '',
                    'updated_at' => time(),
                    'is_live' => false,
                    'source' => 'mongodb'
                ];
            }
        }
        
        return $liveData;
    }
    
    /**
     * 🔥 LIVE DATA: FETCH FROM FIREBASE FIRST (Appointments)
     */
    public static function getLiveAppointments(): array {
        $firebaseAppointments = self::getFirebaseAppointments();
        $mongoAppointments = self::getMongoAppointments();
        
        $liveData = [];
        
        // 🔥 PRIORITY: Firebase data (real-time from website)
        foreach ($firebaseAppointments as $id => $appointment) {
            $liveData[] = [
                '_id' => $id,
                'patient_id' => $appointment['patient_id'] ?? '',
                'appointment_date' => $appointment['appointment_date'] ?? '',
                'status' => $appointment['status'] ?? 'pending',
                'updated_at' => $appointment['updated_at'] ?? 0,
                'is_live' => true,
                'source' => 'firebase'
            ];
        }
        
        // 🔥 MERGE MongoDB data
        foreach ($mongoAppointments as $appointment) {
            $id = (string)$appointment->_id;
            if (!isset($firebaseAppointments[$id])) {
                $liveData[] = [
                    '_id' => $id,
                    'patient_id' => $appointment->patient_id ?? '',
                    'appointment_date' => $appointment->appointment_date ?? '',
                    'status' => $appointment->status ?? 'pending',
                    'updated_at' => time(),
                    'is_live' => false,
                    'source' => 'mongodb'
                ];
            }
        }
        
        return $liveData;
    }
    
    /**
     * 🔥 PRIVATE: Get Firebase patients only
     */
    private static function getFirebasePatients(): array {
        try {
            $firebase = self::getFirebase();
            if (!$firebase) return [];
            $snapshot = $firebase->getReference('patients')->getSnapshot();
            return $snapshot->getValue() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * 🔥 PRIVATE: Get Firebase appointments only
     */
    private static function getFirebaseAppointments(): array {
        try {
            $firebase = self::getFirebase();
            if (!$firebase) return [];
            $snapshot = $firebase->getReference('appointments')->getSnapshot();
            return $snapshot->getValue() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * 🔥 PRIVATE: Get MongoDB patients only
     */
    private static function getMongoPatients(): array {
        try {
            $manager = self::getManager();
            $query = new MongoDB\Driver\Query([]);
            $cursor = $manager->executeQuery(self::$dbName . '.patients', $query);
            return $cursor->toArray();
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * 🔥 PRIVATE: Get MongoDB appointments only
     */
    private static function getMongoAppointments(): array {
        try {
            $manager = self::getManager();
            $query = new MongoDB\Driver\Query([]);
            $cursor = $manager->executeQuery(self::$dbName . '.appointments', $query);
            return $cursor->toArray();
        } catch (Exception $e) {
            return [];
        }
    }
    
    private static function createIndexes(): void {
        $manager = self::getManager();
        $dbName = self::$dbName;
        
        // YOUR ORIGINAL INDEXES (UNCHANGED)
        try {
            $manager->executeCommand($dbName, new Command([
                'createIndexes' => 'patients',
                'indexes' => [
                    ['key' => ['phone' => 1], 'name' => 'phone_idx', 'unique' => true],
                    ['key' => ['email' => 1], 'name' => 'email_idx', 'unique' => true]
                ]
            ]));
        } catch (Exception $e) {}
        
        try {
            $manager->executeCommand($dbName, new Command([
                'createIndexes' => 'appointments',
                'indexes' => [
                    ['key' => ['patient_id' => 1, 'appointment_date' => 1], 'name' => 'patient_date_idx'],
                    ['key' => ['appointment_date' => 1, 'status' => 1], 'name' => 'date_status_idx']
                ]
            ]));
        } catch (Exception $e) {}
    }
    
    public static function getDbName(): string {
        return self::$dbName;
    }
}
?>
