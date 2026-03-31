<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $sql = "SELECT UserID, Password, Role FROM Users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $user['Role'];

            switch ($user['Role']) {
                case 'sdo':
                    header("Location: sdodashboard.php");
                    break;
                case 'ro':
                    header("Location: rodashboard.php"); 
                    break;
                case 'admin':
                    header("Location: admin.php");
                    break;
                default:
                    header("Location: dashboard.php");
                    break;
            }
            exit();
        } else {
            $error_msg = "Invalid password. Please try again.";
        }
    } else {
        $error_msg = "Email address not found. Please register first.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Authority System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        body {
            background-color: #ffffff;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-card {
            max-width: 820px;
            background-color: white;
            box-shadow: 0px 4px 25px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .left-panel {
            background-color: #990F0F;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 200px;
        }

        .tas-brand-wrapper img {
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }

        h2 {
            color: #8b0000;
            font-size: 28px;
            font-weight: 800;
        }

        .sub-instruction {
            color: #a31d1d;
            font-size: 11px;
            font-weight: bold;
        }

        label {
            font-size: 11px;
            font-weight: 800;
            color: #333;
        }

        .field-container {
            position: relative;
        }

        .field-container input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background-color: #f2f2e1;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
        }

        .field-container i.left-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-size: 14px;
        }

        .eye-btn {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            cursor: pointer;
        }

        .eye-btn:hover { color: #990F0F; }

        .action-btn {
            padding: 14px;
            background-color: #f2f2e1;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-weight: 800;
            font-size: 14px;
            color: #000;
            transition: all 0.3s;
            text-transform: uppercase;
        }

        .action-btn:hover {
            background-color: #e8e8d5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .footer-copyright {
            font-size: 11px;
            color: #a31d1d;
            font-weight: bold;
        }

        .error-msg {
            color: white;
            background: #d9534f;
            padding: 10px;
            border-radius: 4px;
            font-size: 13px;
        }

        /* Mobile Adjustments */
        @media (max-width: 768px) {
            h2 { font-size: 22px; }
            .login-card { margin-top: 20px; }
            .left-panel { padding: 30px !important; }
        }
    </style>
</head>
<body class="d-flex flex-column justify-content-center align-items-center p-3">

<div class="login-card container-fluid p-0" id="loginCard">
    <div class="row g-0">
        <div class="col-md-6 left-panel p-5" id="brandPanel">
            <div class="tas-brand-wrapper">
                <img src="image/loginlogo.jpg" alt="DepEd TAS Logo">
            </div>
        </div>

        <div class="col-md-6 p-4 p-lg-5 d-flex flex-column justify-content-center">
            <h2 class="text-center mb-1">Account Login</h2>
            <p class="sub-instruction text-center mb-4">Please enter your credentials to access the system.</p>

            <?php if(isset($error_msg)): ?>
                <p class="error-msg text-center mb-3"><?php echo $error_msg; ?></p>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="mb-1 d-block">Email Address</label>
                    <div class="field-container">
                        <i class="fa-solid fa-envelope left-icon"></i>
                        <input type="email" name="email" id="emailField" placeholder="Enter your Email" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="mb-1 d-block">Password</label>
                    <div class="field-container">
                        <i class="fa-solid fa-lock left-icon"></i>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                        <i class="fa-solid fa-eye eye-btn" onclick="togglePass(this)"></i>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe">
                        <label class="form-check-label fw-bold" for="rememberMe" style="font-size: 11px; cursor: pointer;">
                            Remember Me
                        </label>
                    </div>
                    <a href="#" class="text-decoration-none fw-bold" style="color: #990F0F; font-size: 11px;">Forgot Password?</a>
                </div>

                <button type="submit" class="action-btn border-0 w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i> LOGIN
                </button>
            </form>

            <p class="text-center mt-4" style="font-size: 11px;">
                Don't have an account? 
                <span class="fw-bold" style="color: #990F0F; cursor: pointer;" onclick="goToRegister()"> Register here</span>
            </p>
        </div>
    </div>
</div>

<div class="footer-copyright mt-4 text-center">
    Copyright @ 2026. Deped RO V - Travel Authority Management System. All rights reserved.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // 1. Basic Navigation & Toggle
    function goToRegister() { window.location.href = "register.php"; }

    function togglePass(icon) {
        const field = document.getElementById('password');
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    // 2. Mobile Detection and Logic
    document.addEventListener("DOMContentLoaded", function() {
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        
        if (isMobile) {
            console.log("Mobile device detected.");
            // Optional: Reduce padding or font sizes further for small screens
            document.querySelector('.footer-copyright').style.fontSize = "10px";
        } else {
            // Focus email field only on Desktop to prevent keyboard popup on mobile load
            document.getElementById('emailField').focus();
        }
    });
</script>
</body>
</html>