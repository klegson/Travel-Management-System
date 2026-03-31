<?php
$email = $_SESSION['email'];

// Joining Users to Employee to get personal details
$sql = "SELECT e.FirstName, e.LastName, e.MiddleName, p.PositionName, d.DepartmentName, u.EmployeeID
        FROM Users u
        JOIN Employee e ON u.EmployeeID = e.EmployeeID
        JOIN Department d ON e.EmployeeID = d.EmployeeID
        JOIN Positions p ON d.DepartID = p.DepartID
        WHERE u.Email = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($fname, $lname, $mname, $position, $division, $empID);
$stmt->fetch();
$stmt->close();


// Formatting name for sidebar/header
$fullName = ucwords(strtolower(trim($fname . " " . $lname)));
$words = explode(" ", $fullName);
$initials = "";
foreach ($words as $w) {
    if (!empty($w)) $initials .= strtoupper($w[0]);
}
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TAMS Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --deped-red: #8b0000;
            --sidebar-width: 260px;
            --topbar-height: 70px;
        }

        body {
            margin: 0;
            background-color: #f4f7f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
        }

        /* --- FIXED SIDEBAR --- */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: #ffffff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1100; /* Higher than topbar to allow logo overlap */
            display: flex;
            flex-direction: column;
        }

        /* Red block at the very top of sidebar to match topbar */
        .sidebar-top-fill {
            height: var(--topbar-height);
            background: var(--deped-red);
            width: 100%;
        }

        .sidebar-header {
            margin-top: -50px; /* Pulls logo up to overlap the red bar */
            text-align: center;
            padding: 0 15px 20px 15px;
        }

        .logo-circle {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            border: 3px solid #fff;
            overflow: hidden;
        }

        .logo-circle img {
            width: 85%;
            object-fit: contain;
        }

        /* Name section with red lines [Ref: image_ce2b9f.png, image_cda7a0.png] */
        .name-container {
            margin: 10px 0;
        }

        .red-line {
            border: 0;
            border-top: 2px solid var(--deped-red);
            width: 90%;
            margin: 0 auto;
        }

        .user-name {
            font-weight: 700;
            color: #333;
            padding: 8px 0;
            font-size: 1.1rem;
        }

        /* --- MENU NAVIGATION --- */
        .menu {
            margin-top: 20px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            text-decoration: none;
            color: #555;
            font-weight: 500;
            transition: 0.3s;
            border-left: 5px solid transparent;
            gap: 15px;
        }

        .menu-item i {
            font-size: 1.2rem;
            width: 25px;
            text-align: center;
        }

        .menu-item:hover {
            background: #fffcf0;
            color: var(--deped-red);
            border-left: 5px solid var(--deped-red);
        }

        /* --- FIXED TOP BAR --- */
        .top-bar {
            position: fixed;
            top: 0;
            right: 0;
            left: 0; /* Starts from left to go behind sidebar */
            height: var(--topbar-height);
            background: var(--deped-red);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-left: calc(var(--sidebar-width) + 30px);
            padding-right: 30px;
            color: white;
            z-index: 1000;
        }

        .top-bar h1 {
            font-size: 1.1rem;
            margin: 0;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        .initials-pill {
            background: white;
            color: var(--deped-red);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
        }

        /* --- CONTENT AREA --- */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topbar-height);
            padding: 40px;
            width: calc(100% - var(--sidebar-width));
            box-sizing: border-box;
        }
        /* --- DROPDOWN STYLES --- */
.user-profile-wrapper {
    position: relative;
    cursor: pointer;
}

.dropdown-menu {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    background: white;
    min-width: 200px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    display: none; /* Hidden by default */
    flex-direction: column;
    overflow: hidden;
    z-index: 2000;
}

/* Arrow pointer */
.dropdown-menu::before {
    content: '';
    position: absolute;
    top: -6px;
    right: 15px;
    width: 12px;
    height: 12px;
    background: white;
    transform: rotate(45deg);
}

.dropdown-item {
    padding: 12px 20px;
    color: #333;
    text-decoration: none;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: background 0.2s;
    border-bottom: 1px solid #f1f5f9;
}

.dropdown-item:last-child {
    border-bottom: none;
    color: #dc2626; /* Red for Logout */
}

/* Remove the :hover block and use this instead */
.dropdown-menu.show {
    display: flex; /* This class will be toggled by JS */
    animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-top-fill"></div>
    <div class="sidebar-header">
        <div class="logo-circle">
            <img src="image/logo.jpg" alt="DepEd Logo">
        </div>
        <div class="name-container">
            <hr class="red-line">
            <div class="user-name"><?php echo $fullName; ?></div>
            <div style="margin: 0 0 8px 0; font-size: 14px; line-height: 1;"><?php echo $position; ?></div>
            <hr class="red-line">
        </div>
    </div>
    
    <nav class="menu">
        <a href="admin.php" class="menu-item">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>
        <a href="adminview.php" class="menu-item">
            <i class="fa-solid fa-user"></i> Applicant Management
        </a>
        <a href="" class="menu-item">
            <i class="fa-solid fa-file"></i> Reports
        </a>
        <a href="adminuser.php" class="menu-item">
            <i class="fa-solid fa-users"></i> User Management
        </a>
    </nav>
</div>

<header class="top-bar">
    <h1>TAMS-REGIONAL OFFICE - Admin Dashboard</h1>
    
    <div class="user-profile-wrapper" id="profileToggle">
        <div class="initials-pill">
            <?php echo $initials; ?>
        </div>

        <div class="dropdown-menu" id="dropdownMenu">     
            <a href="profile.php" class="dropdown-item">
                <i class="fa-regular fa-user"></i> My Profile
            </a>
            <a href="logout.php" class="dropdown-item">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </a>
        </div>
    </div>
</header>

<script>
    const profileToggle = document.getElementById('profileToggle');
    const dropdownMenu = document.getElementById('dropdownMenu');

    // Toggle dropdown on click
    profileToggle.addEventListener('click', function (e) {
        e.stopPropagation(); // Prevents click from bubbling to the window
        dropdownMenu.classList.toggle('show');
    });

    // Close dropdown if user clicks anywhere else on the screen
    window.addEventListener('click', function () {
        if (dropdownMenu.classList.contains('show')) {
            dropdownMenu.classList.remove('show');
        }
    });
</script>

<main class="main-content">
    <?php echo $page_content; ?>
</main>

</body>
</html>