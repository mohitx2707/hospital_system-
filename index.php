<?php
// 🔥 YOUR FIREBASE CONFIG - WORKING PERFECTLY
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Order System - Login & Register</title>
    
    <!-- Firebase SDK -->
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
    
    <style>
        :root {
            --primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --glass: rgba(255, 255, 255, 0.95);
            --shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 420px;
            background: var(--glass);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header {
            background: var(--primary);
            color: white;
            padding: 40px 32px 24px;
            text-align: center;
        }
        .header h1 { font-size: 32px; font-weight: 800; margin-bottom: 8px; letter-spacing: -0.5px; }
        .header p { opacity: 0.9; font-size: 16px; line-height: 1.5; }

        .form-container { padding: 40px 32px 40px; }

        .tabs {
            display: flex;
            margin-bottom: 28px;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.05);
        }
        .tab {
            flex: 1;
            padding: 14px 20px;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            background: none;
        }
        .tab.active { background: var(--primary); color: white; }

        .message {
            margin-bottom: 24px;
            padding: 14px 18px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            display: none;
            animation: slideDown 0.3s ease;
        }
        .message.show { display: block; }
        .message.success { 
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .message.error { 
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .message.warning { 
            background: rgba(245, 158, 11, 0.15);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .input-group {
            margin-bottom: 20px;
            position: relative;
        }
        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .password-group { position: relative; }
        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 4px 8px;
            font-size: 14px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .toggle-password:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .password-meter {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 8px;
        }
        .password-meter-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #ef4444, #f59e0b, #10b981);
            transition: width 0.3s ease;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }
        .btn {
            flex: 1;
            padding: 16px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: rgba(0, 0, 0, 0.05);
            color: #374151;
        }
        .btn-secondary:hover { background: rgba(0, 0, 0, 0.1); }

        .verification-info {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .switch-link {
            text-align: center;
            margin-top: 24px;
            font-size: 15px;
        }
        .switch-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .switch-link a:hover { text-decoration: underline; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 480px) {
            .container { margin: 10px; border-radius: 20px; }
            .header { padding: 32px 24px 20px; }
            .form-container { padding: 32px 24px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>Order System</h1>
            <p>Secure login with email verification</p>
        </div>

        <!-- Form Content -->
        <div class="form-container">
            <!-- Messages -->
            <div id="message" class="message"></div>

            <!-- Login Form -->
            <div id="login-form" style="display: block;">
                <div class="input-group">
                    <label for="login-email">Email Address</label>
                    <input type="email" id="login-email" placeholder="Enter your email" required />
                </div>

                <div class="input-group password-group">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" placeholder="Enter your password" required />
                    <button type="button" class="toggle-password" onclick="togglePassword('login-password', this)">
                        Show
                    </button>
                </div>

                <div class="verification-info" id="verification-info" style="display: none;">
                    <strong>⚠️ Email not verified?</strong><br>
                    Check your inbox (and spam folder) for verification link, or <a href="#" onclick="resendVerification()" style="color: var(--primary);">resend verification</a>.
                </div>

                <div class="buttons">
                    <button class="btn btn-primary" onclick="loginUser()">Sign In</button>
                    <button class="btn btn-secondary" onclick="showResetPassword()">Forgot Password?</button>
                </div>

                <div class="switch-link">
                    Don't have an account? <a onclick="showRegister()">Create one</a>
                </div>
            </div>

            <!-- Register Form -->
            <div id="register-form" style="display: none;">
                <div class="input-group">
                    <label for="register-name">Full Name</label>
                    <input type="text" id="register-name" placeholder="Enter your full name" required />
                </div>

                <div class="input-group">
                    <label for="register-email">Email Address</label>
                    <input type="email" id="register-email" placeholder="Enter your email" required />
                </div>

                <div class="input-group password-group">
                    <label for="register-password">Password</label>
                    <input type="password" id="register-password" placeholder="Create a password" required />
                    <button type="button" class="toggle-password" onclick="togglePassword('register-password', this)">
                        Show
                    </button>
                    <div class="password-meter">
                        <div class="password-meter-fill" id="password-meter"></div>
                    </div>
                </div>

                <div class="input-group password-group">
                    <label for="register-confirm">Confirm Password</label>
                    <input type="password" id="register-confirm" placeholder="Confirm your password" required />
                    <button type="button" class="toggle-password" onclick="togglePassword('register-confirm', this)">
                        Show
                    </button>
                </div>

                <div class="buttons">
                    <button class="btn btn-primary" id="register-btn" onclick="registerUser()">Create Account</button>
                    <button class="btn btn-secondary" onclick="clearRegister()">Clear Form</button>
                </div>

                <div class="switch-link">
                    Already have an account? <a onclick="showLogin()">Sign in</a>
                </div>
            </div>

            <!-- Reset Password Form -->
            <div id="reset-form" style="display: none;">
                <div class="input-group">
                    <label for="reset-email">Email Address</label>
                    <input type="email" id="reset-email" placeholder="Enter your email" required />
                </div>

                <div class="buttons">
                    <button class="btn btn-primary" onclick="resetPassword()">Send Reset Link</button>
                    <button class="btn btn-secondary" onclick="showLogin()">Back to Login</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Firebase
        firebase.initializeApp(<?= json_encode($firebaseConfig) ?>);
        const auth = firebase.auth();

        let verificationEmailSent = null;

        // Show message helper
        function showMessage(text, type = 'success') {
            const msg = document.getElementById('message');
            msg.textContent = text;
            msg.className = `message show ${type}`;
            setTimeout(() => msg.className = 'message', 5000);
        }

        // Tab switching
        function showLogin() {
            document.getElementById('login-form').style.display = 'block';
            document.getElementById('register-form').style.display = 'none';
            document.getElementById('reset-form').style.display = 'none';
        }

        function showRegister() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('register-form').style.display = 'block';
            document.getElementById('reset-form').style.display = 'none';
        }

        function showResetPassword() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('register-form').style.display = 'none';
            document.getElementById('reset-form').style.display = 'block';
        }

        // Password toggle
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = 'Hide';
            } else {
                input.type = 'password';
                button.textContent = 'Show';
            }
        }

        // Password strength meter
        document.getElementById('register-password').addEventListener('input', function() {
            const value = this.value;
            let score = 0;
            if (value.length >= 8) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            
            const meter = document.getElementById('password-meter');
            meter.style.width = `${Math.min(100, score * 25)}%`;
        });

        // Clear register form
        function clearRegister() {
            document.getElementById('register-name').value = '';
            document.getElementById('register-email').value = '';
            document.getElementById('register-password').value = '';
            document.getElementById('register-confirm').value = '';
            document.getElementById('password-meter').style.width = '0%';
        }

        // Resend verification
        async function resendVerification() {
            if (verificationEmailSent) {
                try {
                    await auth.currentUser.sendEmailVerification();
                    showMessage('✅ Verification email resent! Check your inbox.', 'success');
                } catch (error) {
                    showMessage('Failed to resend email', 'error');
                }
            } else {
                const email = document.getElementById('login-email').value.trim();
                if (email) {
                    try {
                        await auth.signInWithEmailAndPassword(email, 'temp');
                        await auth.currentUser.sendEmailVerification();
                        await auth.signOut();
                        showMessage('✅ Verification email sent!', 'success');
                    } catch (error) {
                        showMessage('Please enter registered email first', 'error');
                    }
                }
            }
        }

        // FIXED Register user
        async function registerUser() {
            const registerBtn = document.getElementById('register-btn');
            registerBtn.disabled = true;
            registerBtn.textContent = 'Creating...';

            const name = document.getElementById('register-name').value.trim();
            const email = document.getElementById('register-email').value.trim();
            const password = document.getElementById('register-password').value;
            const confirm = document.getElementById('register-confirm').value;

            if (!name || !email || !password) {
                registerBtn.disabled = false;
                registerBtn.textContent = 'Create Account';
                return showMessage('Please fill all fields', 'error');
            }
            if (password.length < 8) {
                registerBtn.disabled = false;
                registerBtn.textContent = 'Create Account';
                return showMessage('Password must be 8+ characters', 'error');
            }
            if (password !== confirm) {
                registerBtn.disabled = false;
                registerBtn.textContent = 'Create Account';
                return showMessage('Passwords do not match', 'error');
            }

            try {
                // Create user
                const userCredential = await auth.createUserWithEmailAndPassword(email, password);
                await userCredential.user.updateProfile({ displayName: name });
                
                // Send verification WITHOUT signing out immediately
                await userCredential.user.sendEmailVerification();
                verificationEmailSent = email;
                
                showMessage('✅ Account created! Please check your email to verify and login.', 'success');
                showLogin();
                
                // Pre-fill login email for convenience
                document.getElementById('login-email').value = email;
                clearRegister();
                
            } catch (error) {
                showMessage(error.message || 'Registration failed', 'error');
            } finally {
                registerBtn.disabled = false;
                registerBtn.textContent = 'Create Account';
            }
        }

        // FIXED Login user - Better error handling
        async function loginUser() {
            const email = document.getElementById('login-email').value.trim();
            const password = document.getElementById('login-password').value;

            if (!email || !password) {
                return showMessage('Please enter email and password', 'error');
            }

            try {
                const userCredential = await auth.signInWithEmailAndPassword(email, password);
                const user = userCredential.user;

                // Reload user to get latest verification status
                await user.reload();
                
                if (!user.emailVerified) {
                    document.getElementById('verification-info').style.display = 'block';
                    await auth.signOut();
                    return showMessage('⚠️ Please verify your email first (check inbox/spam)', 'warning');
                }

                showMessage('✅ Login successful! Redirecting...', 'success');
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 1200);
                
            } catch (error) {
                if (error.code === 'auth/user-not-found') {
                    showMessage('No account found with this email', 'error');
                } else if (error.code === 'auth/wrong-password') {
                    showMessage('Incorrect password', 'error');
                } else {
                    showMessage(error.message || 'Login failed', 'error');
                }
            }
        }

        // Reset password
        async function resetPassword() {
            const email = document.getElementById('reset-email').value.trim();
            if (!email) {
                return showMessage('Please enter your email', 'error');
            }

            try {
                await auth.sendPasswordResetEmail(email);
                showMessage('✅ Reset link sent! Check your inbox.', 'success');
                showLogin();
            } catch (error) {
                showMessage(error.message || 'Reset failed', 'error');
            }
        }

        // Auto redirect if already logged in and verified
        auth.onAuthStateChanged(async (user) => {
            if (user) {
                try {
                    await user.reload();
                    if (user.emailVerified) {
                        window.location.href = 'dashboard.php';
                    }
                } catch (error) {
                    // User might be signed out
                }
            }
        });
    </script>
</body>
</html>
