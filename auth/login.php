<?php
require_once __DIR__ . '/../app/AuthService.php';
session_start();

$auth = new AuthService($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Validate Input
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $result = $auth->login($email, $password);

        if ($result['success']) {
            // Redirect based on role
            if ($result['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../teacher/dashboard.php");
            }
            exit;
        } else {
            $error = $result['message'];
            // Check for redirect instruction (e.g. unverified user)
            if (isset($result['redirect'])) {
                header("Location: " . $result['redirect'] . "&msg=unverified");
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - QR Exit System</title>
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
            margin-bottom: 1rem;
            background: #fde8e8;
            padding: 0.5rem;
            border-radius: 4px;
            text-align: center;
        }

        .success {
            color: #28a745;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            background: #d4edda;
            padding: 0.5rem;
            border-radius: 4px;
            text-align: center;
        }

        .register-link {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        .register-link a {
            color: #007bff;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <h2>School Login</h2>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'verified'): ?>
            <div class="success">Account verified successfully! Please log in.</div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="Enter your email" autofocus>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>

            <button type="submit">Log In</button>
        </form>

        <div class="register-link">
            Don't have an account? <a href="register.php">Register Here</a>
        </div>
    </div>
</body>

</html>