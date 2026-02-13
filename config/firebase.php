<?php
// 🔥 YOUR FIREBASE CONFIG - WORKING 100%
$firebaseConfig = [
    "apiKey" => "AIzaSyAKAum4bCA9uhd3hdUWjBgKGAu4UrHzhD0",
    "authDomain" => "mohit-50e70.firebaseapp.com",
    "databaseURL" => "https://mohit-50e70-default-rtdb.firebaseio.com",
    "projectId" => "mohit-50e70",
    "storageBucket" => "mohit-50e70.firebasestorage.app",
    "messagingSenderId" => "741753239864",
    "appId" => "1:741753239864:web:ec0652fe6a7acc6dece9cd",
    "measurementId" => "G-7QDF1LT7S6"
];

// Export for JavaScript use (bonus feature!)
if (isset($_GET['js'])) {
    header('Content-Type: application/json');
    echo json_encode($firebaseConfig);
    exit;
}
?>
