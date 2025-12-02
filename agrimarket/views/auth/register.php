<?php
// Load configuration and bootstrap (which already handles session)
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/bootstrap.php';

require_once dirname(__DIR__, 2) . '/src/Core/Auth.php';

use App\Core\Auth;

$auth = Auth::getInstance();
$error = '';
$success = '';

// Redirect if already logged in
if ($auth->check()) {
    header('Location: dashboard.php');
    exit;
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic validation
        $required_fields = ['email', 'password', 'confirm_password', 'full_name'];
        
        $missing_fields = array_filter($required_fields, function($field) {
            return empty($_POST[$field]);
        });

        if (!empty($missing_fields)) {
            throw new Exception('Please fill in all required fields');
        }

        if ($_POST['password'] !== $_POST['confirm_password']) {
            throw new Exception('Passwords do not match');
        }

        // Sanitize and validate email
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if ($email === false) {
            throw new Exception('Invalid email address');
        }

        // Sanitize full name using htmlspecialchars
        $fullName = htmlspecialchars(trim($_POST['full_name']), ENT_QUOTES, 'UTF-8');

        // Additional validation
        if (strlen($fullName) > 100) {
            throw new Exception('Full name is too long (maximum 100 characters)');
        }

        // Prepare user data
        $userData = [
            'email' => $email,
            'password' => $_POST['password'],
            'full_name' => $fullName,
            'role' => 'customer'
        ];

        // Register user
        if ($auth->register($userData)) {
            $success = 'Registration successful! You can now login.';
            header('refresh:2;url=login.php');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - AgriMarket Solutions</title>
    <style>
        :root {
            --primary-color: #2E7D32;
            --secondary-color: #4CAF50;
            --text-color: #333;
            --light-bg: #F5F5F5;
            --error-color: #D32F2F;
            --success-color: #388E3C;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--light-bg);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 500px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: #666;
            margin: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(46, 125, 50, 0.1);
        }

        .btn {
            display: block;
            width: 100%;
            padding: 1rem;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: var(--secondary-color);
        }

        .error-message {
            color: var(--error-color);
            padding: 1rem;
            background-color: #ffebee;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .success-message {
            color: var(--success-color);
            padding: 1rem;
            background-color: #E8F5E9;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .footer {
            margin-top: auto;
            text-align: center;
            padding: 1rem;
            background-color: white;
            color: var(--text-color);
            font-size: 0.9rem;
        }

        .login-link {
            text-align: center;
            margin-top: 1rem;
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .vendor-link {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .vendor-link p {
            margin: 0;
            color: #666;
        }

        .vendor-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .vendor-link a:hover {
            text-decoration: underline;
        }

        .password-requirements {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.5rem;
        }

        .password-requirements ul {
            margin: 0.5rem 0;
            padding-left: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h2>Create an Account</h2>
                <p>Join AgriMarket Solutions as a Customer</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form action="" method="POST" id="registrationForm">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-requirements">
                        Password must:
                        <ul>
                            <li>Be at least 8 characters long</li>
                            <li>Include at least one uppercase letter</li>
                            <li>Include at least one number</li>
                            <li>Include at least one special character</li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn">Create Account</button>

                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>

                <div class="vendor-link">
                    <p>Are you a vendor?</p>
                    <a href="vendor-register.php">Register as a Vendor</a>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        AgriMarket Solutions is a fictitious business created for a university course.
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registrationForm');

            form.addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;

                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return;
                }

                // Password strength validation
                const hasUpperCase = /[A-Z]/.test(password);
                const hasNumber = /[0-9]/.test(password);
                const hasSpecialChar = /[!@#$%^&*]/.test(password);
                const isLongEnough = password.length >= 8;

                if (!(hasUpperCase && hasNumber && hasSpecialChar && isLongEnough)) {
                    e.preventDefault();
                    alert('Password does not meet the requirements!');
                    return;
                }
            });
        });
    </script>
</body>
</html> 