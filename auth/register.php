<?php
require_once __DIR__ . '/../app/AuthService.php';
session_start();

$auth = new AuthService($pdo);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security validation failed. Please refresh.";
    } else {
        $firstname = $_POST['firstname'] ?? '';
        $lastname = $_POST['lastname'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $role = 'teacher'; // Default registration role

        // Assuming AuthService handles stricter validation/sanitization
        $result = $auth->register($firstname, $lastname, $email, $password, $role);

        if ($result['success']) {
            // Redirect to verify
            header("Location: verify.php?email=" . urlencode($email) . "&msg=sent");
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration - QR Exit System</title>
    <!-- Use existing CSS if available, otherwise simple style -->
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f4f9;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }

        .auth-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }

        input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 0.75rem;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }

        button:hover {
            background: #0056b3;
        }

        .error {
            color: #dc3545;
            font-size: 0.9rem;
            text-align: center;
            margin-bottom: 1rem;
            background: #fde8e8;
            padding: 0.5rem;
            border-radius: 4px;
        }

        .login-link {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        .login-link a {
            color: #007bff;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <h2>Create Account</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="firstname" required value="<?php echo htmlspecialchars($firstname ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="lastname" required value="<?php echo htmlspecialchars($lastname ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>DepEd Email</label>
                <input type="email" name="email" required placeholder="@deped.gov.ph"
                    value="<?php echo htmlspecialchars($email ?? ''); ?>">
                <small style="color: #666; font-size: 0.8rem;">Must end in @deped.gov.ph</small>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="8">
            </div>

            <button type="submit">Register</button>
        </form>
        <div class="login-link">
            Already have an account? <a href="login.php">Log In</a>
        </div>
    </div>
</body>

</html>