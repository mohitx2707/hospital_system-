<?php
session_start();
session_destroy();

// Firebase logout (client-side)
echo '<!DOCTYPE html>
<html>
<head>
    <title>Logging out...</title>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
</head>
<body>
    <script>
    // Logout from Firebase
    const firebaseConfig = {
        // Your config will be loaded
    };
    firebase.initializeApp(firebaseConfig);
    firebase.auth().signOut().then(() => {
        window.location.href = "index.php";
    }).catch(() => {
        window.location.href = "index.php";
    });
    </script>
</body>
</html>';
?>
