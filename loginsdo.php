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
            $_SESSION['user_id'] = $user['sdo'];
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $user['Role'];

            header("Location: sdodashboard.php");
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
    <link rel="stylesheet" href="css/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        body {
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 820px;
            background-color: white;
            box-shadow: 0px 4px 25px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border-radius: 8px;
            display: flex;
        }

        .left-panel {
            background-color: #990F0F;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .tas-brand-wrapper img {
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }

        .right-panel {
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        h2 {
            color: #8b0000;
            font-size: 28px;
            text-align: center;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .sub-instruction {
            color: #a31d1d;
            font-size: 11px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 4px;
            color: #333;
        }

        .field-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .field-container input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background-color: #f2f2e1;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            transition: border-color 0.3s;
        }

        .field-container i.left-icon {
            position: absolute;
            left: 15px;
            color: #666;
            font-size: 14px;
        }

        .eye-btn {
            position: absolute;
            right: 15px;
            color: #aaa;
            cursor: pointer;
        }

        .eye-btn:hover {
            color: #990F0F;
        }

        .action-btn {
            width: 100%;
            padding: 14px;
            background-color: #f2f2e1;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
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
            margin-top: 20px;
            font-size: 11px;
            color: #a31d1d;
            text-align: center;
            font-weight: bold;
        }

        .error-msg {
            color: white;
            background: #d9534f;
            padding: 10px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 15px;
            text-align: center;
        }

        /* Responsive Fix for Mobile */
        @media (max-width: 768px) {
            .login-card {
                flex-direction: column;
            }
            .left-panel {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="login-card row g-0">
        <div class="col-md-6 left-panel">
            <div class="tas-brand-wrapper">
                <img src="image/loginlogo.jpg" alt="">
            </div>
        </div>

        <div class="col-md-6 right-panel">
            <h2>SDO Login</h2>
            <p class="sub-instruction">Please enter your credentials to access the system.</p>

            <?php if(isset($error_msg)) echo "<p class='error-msg'>$error_msg</p>"; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label>Email Address</label>
                    <div class="field-container">
                        <i class="fa-solid fa-envelope left-icon"></i>
                        <input type="email" name="email" placeholder="name@example.com" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label>Password</label>
                    <div class="field-container">
                        <i class="fa-solid fa-lock left-icon"></i>
                        <input type="password" name="password" class="passInput" id="password" placeholder="Enter your password" required>
                        <i class="fa-solid fa-eye eye-btn" onclick="togglePass(this)"></i>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4" style="font-size: 11px;">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe">
                        <label class="form-check-label fw-bold" for="rememberMe" style="font-size: 11px;">
                            Remember Me
                        </label>
                    </div>
                    <a href="#" class="text-decoration-none fw-bold" style="color: #990F0F;">Forgot Password?</a>
                </div>

                <button type="submit" class="action-btn border-0">
                    <i class="fa-solid fa-right-to-bracket"></i> LOGIN
                </button>
            </form>
        </div>
    </div>
</div>

<div class="footer-copyright">
    Copyright @ 2026. Deped RO V - Travel Authority Management System. All rights reserved.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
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
</script>
</body>
</html>