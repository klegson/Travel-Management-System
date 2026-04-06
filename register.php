<?php
include 'db.php';

$message = "";
$messageColor = "green";

// 1. Fetch SDOs
$sdo_query = "SELECT SDOName, sdsname FROM tbl_sdos WHERE Type != 'Region' ORDER BY SDOName ASC";
$sdo_result = $conn->query($sdo_query);
$divisions_data = [];
if ($sdo_result && $sdo_result->num_rows > 0) {
    while($row = $sdo_result->fetch_assoc()) {
        $divisions_data[] = $row;
    }
}

// 2. Fetch School
$school_query = "SELECT beis_school_id, School_name, Division FROM list_of_schools ORDER BY School_name ASC";
$school_result = $conn->query($school_query);
$schools_list = [];
if ($school_result && $school_result->num_rows > 0) {
    while($row = $school_result->fetch_assoc()) {
        $schools_list[] = $row;
    }
}

// 3. Fetch Department
$dept_query = "SELECT officeName, section_unit FROM departments ORDER BY officeName ASC, section_unit ASC";
$dept_result = $conn->query($dept_query);
$departments_list = [];
if ($dept_result && $dept_result->num_rows > 0) {
    while($row = $dept_result->fetch_assoc()) {
        $departments_list[] = $row;
    }
}

// 4. Fetch Position
$pos_query = "SELECT positionTitle FROM position ORDER BY positionTitle ASC";
$pos_result = $conn->query($pos_query);
$positions_list = [];
if ($pos_result && $pos_result->num_rows > 0) {
    while($row = $pos_result->fetch_assoc()) {
        $positions_list[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $lname    = $_POST['last_name'] ?? '';
    $fname    = $_POST['first_name'] ?? '';
    $mname    = $_POST['middle_name'] ?? '';
    $bday     = $_POST['birthday'] ?? '';
    $gender   = $_POST['gender'] ?? '';
    $pos      = $_POST['position'] ?? '';
    $div      = $_POST['division'] ?? '';
    $level    = $_POST['level'] ?? '';
    $school   = $_POST['School'] ?? '';
    $regDept  = $_POST['reg_department'] ?? '';

    if ($password !== $confirm) {
        $messageColor = "danger";
        $message = "Passwords do not match!";
    } else {
        $conn->begin_transaction();
        try {
            $sql1 = "INSERT INTO Employee (LastName, FirstName, MiddleName, Gender, BirthDate) VALUES (?, ?, ?, ?, ?)";
            $stmt1 = $conn->prepare($sql1);
            $stmt1->bind_param("sssss", $lname, $fname, $mname, $gender, $bday);
            $stmt1->execute();
            $employeeId = $conn->insert_id; 

            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $sql2 = "INSERT INTO Users (EmployeeID, Email, Password) VALUES (?, ?, ?)";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("iss", $employeeId, $email, $passHash);
            $stmt2->execute();

            if ($level === 'Schools') {
                $deptValue = $school;
            } elseif ($level === 'Region') {
                $deptValue = $regDept;
            } else {
                $deptValue = $div;
            }

            $sql3 = "INSERT INTO Department (EmployeeID, DepartmentName) VALUES (?, ?)";
            $stmt3 = $conn->prepare($sql3);
            $stmt3->bind_param("is", $employeeId, $deptValue);
            $stmt3->execute();
            $departId = $conn->insert_id;

            $sql4 = "INSERT INTO Positions (DepartID, PositionName) VALUES (?, ?)";
            $stmt4 = $conn->prepare($sql4);
            $stmt4->bind_param("is", $departId, $pos);
            $stmt4->execute();

            $conn->commit();
            $message = "Registration successful!";
            $messageColor = "success"; 
        } catch (Exception $e) {
            $conn->rollback();
            $messageColor = "danger";
            $message = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Authority System - Register</title>
    <link rel="stylesheet" href="css/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/signature_pad/1.3.5/signature_pad.min.js"></script>
    <style>
        body { background-color: #ffffff; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; padding: 40px 0; }
        .reg-card { background: white; border-radius: 8px; box-shadow: 0px 4px 25px rgba(0, 0, 0, 0.1); overflow: hidden; width: 100%; max-width: 950px; }
        .left-panel { background-color: #990F0F; display: flex; align-items: center; justify-content: center; padding: 40px; }
        .left-panel img { max-width: 100%; height: auto; }
        .right-panel { padding: 30px 40px; }
        h2 { color: #8b0000; font-weight: 800; text-align: center; font-size: 26px; }
        .sub-instruction { color: #a31d1d; font-size: 12px; text-align: center; font-weight: bold; margin-bottom: 20px; }
        .section-title { color: #8b0000; font-size: 16px; font-weight: 700; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; margin-bottom: 15px; }
        label { font-size: 11px; font-weight: 800; color: #333; margin-bottom: 4px; }
        .form-control, .form-select { background-color: #f2f2e1; border: 1px solid #ddd; font-size: 12px; border-radius: 6px; }
        .field-container { position: relative; }
        .eye-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888; font-size: 14px; }
        .sig-wrapper { border: 1px solid #9D1010; background: #fff; flex-grow: 1; height: 150px; }
        canvas#signature-pad { width: 100%; height: 100%; cursor: crosshair; }
        #clear-btn { background: #9D1010; color: white; border: none; width: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        #clear-btn span { transform: rotate(90deg); font-weight: bold; font-size: 12px; white-space: nowrap; }
        .register-btn { background-color: #f2f2e1; border: 1px solid #ddd; width: 100%; padding: 12px; font-weight: 800; font-size: 13px; border-radius: 8px; transition: 0.3s; }
        .register-btn:hover { background-color: #e8e8d5; cursor: pointer; }
        .footer-copyright { margin-top: 20px; font-size: 11px; color: #a31d1d; font-weight: bold; text-align: center; }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="reg-card row g-0">
        <div class="col-lg-4 left-panel d-none d-lg-flex">
            <img src="image/loginlogo.jpg" alt="TAS Logo">
        </div>

        <div class="col-lg-8 right-panel">
            <h2>New Account Registration</h2>
            <p class="sub-instruction">Please fill out required fields.</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageColor; ?> py-2 text-center" style="font-size: 13px; font-weight: bold;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form id="registrationForm" method="POST">
                <input type="hidden" name="signature_data" id="signature_data">

                <h3 class="section-title">Login Credentials</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label>Password *</label>
                        <div class="field-container">
                            <input type="password" name="password" class="form-control" required>
                            <i class="fa-solid fa-eye eye-btn" onclick="togglePass(this)"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label>Confirm Password *</label>
                        <div class="field-container">
                            <input type="password" name="confirm_password" class="form-control" required>
                            <i class="fa-solid fa-eye eye-btn" onclick="togglePass(this)"></i>
                        </div>
                    </div>
                </div>

                <h3 class="section-title">Personal Information</h3>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label>Employee ID *</label>
                        <input type="text" name="employee_id" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label>First Name *</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label>Birthday *</label>
                        <input type="date" name="birthday" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Gender *</label>
                        <select name="gender" class="form-select" required>
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                </div>

                <h3 class="section-title">Professional Information</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label>Level *</label>
                        <select name="level" id="levelSelect" class="form-select" required onchange="updateProfessionalInputs()">
                            <option value="">Select Level</option>
                            <option value="Schools">School</option>
                            <option value="School">School Division Office</option>
                            <option value="Region">Regional Office proper</option>
                        </select>
                    </div>

                    <div class="col-md-6" id="divBox" style="display: none;">
                        <label>Division Office *</label>
                        <select name="division" id="divInput" class="form-select" onchange="syncSdsAndSchools()">
                            <option value="">Select Division</option>
                            <?php foreach ($divisions_data as $sdo): ?>
                                <option value="<?php echo htmlspecialchars($sdo['SDOName']); ?>" data-sds="<?php echo htmlspecialchars($sdo['sdsname']); ?>">
                                    <?php echo htmlspecialchars($sdo['SDOName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-8" id="schoolBox" style="display: none;">
                        <label>School *</label>
                        <select name="School" id="schoolInput" class="form-select" onchange="displayBeisId()">
                            <option value="">-- Select a Division First --</option>
                        </select>
                    </div>

                    <div class="col-md-4" id="beisBox" style="display: none;">
                        <label>School ID</label>
                        <input type="text" id="beisInput" class="form-control" placeholder="ID" readonly>
                    </div>

                    <div class="col-12" id="divisionSdsBox" style="display: none;">
                        <label>School Division Superintendent</label>
                        <input type="text" name="sds_name" id="sdsInput" class="form-control" readonly>
                    </div>

                    <div class="col-md-6" id="regionalOfficeBox" style="display: none;">
                        <label>Regional Office</label>
                        <input type="text" name="regional_office" value="Region V - Bicol" class="form-control" readonly>
                    </div>

                    <div class="col-md-6" id="regionalDeptBox" style="display: none;">
                        <label>Department *</label>
                        <select name="reg_department" id="regDeptInput" class="form-select">
                            <option value="">Select Department</option>
                            <?php foreach ($departments_list as $dept): 
                                $label = $dept['officeName'] . ($dept['section_unit'] ? " - " . $dept['section_unit'] : "");
                            ?>
                                <option value="<?php echo htmlspecialchars($label); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6" id="positionBox" style="display: none;">
                        <label>Position *</label>
                        <select name="position" id="positionInput" class="form-select">
                            <option value="">Select Position</option>
                            <?php foreach ($positions_list as $p): ?>
                                <option value="<?php echo htmlspecialchars($p['positionTitle']); ?>"><?php echo htmlspecialchars($p['positionTitle']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <h3 class="section-title">Digital Signature</h3>
                <div class="d-flex mb-3">
                    <div class="sig-wrapper">
                        <canvas id="signature-pad"></canvas>
                    </div>
                    <button type="button" id="clear-btn"><span>CLEAR</span></button>
                </div>

                <div class="form-check mb-4" style="font-size: 11px;">
                    <input class="form-check-input" type="checkbox" id="terms" required>
                    <label class="form-check-label" for="terms">
                        I agree to the Terms and Conditions and Privacy Policy
                    </label>
                </div>

                <button type="submit" class="register-btn">REGISTER ACCOUNT</button>
            </form>

            <p class="text-center mt-3" style="font-size: 11px;">
                Already have an account? <a href="login.php" class="text-decoration-none fw-bold" style="color: #a31d1d;">Login</a>
            </p>
        </div>
    </div>
</div>

<div class="footer-copyright py-3">
    Copyright @ 2026. Deped RO V - Travel Authority Management System. All rights reserved.
</div>

<script>
    const allSchoolsData = [
        <?php foreach ($schools_list as $sch): ?>
            { 
                name: "<?php echo addslashes($sch['School_name']); ?>", 
                division: "<?php echo addslashes($sch['Division']); ?>",
                beis: "<?php echo addslashes($sch['beis_school_id']); ?>" 
            },
        <?php endforeach; ?>
    ];

    function syncSdsAndSchools() {
        const divSelect = document.getElementById('divInput');
        const sdsInput = document.getElementById('sdsInput');
        const schoolSelect = document.getElementById('schoolInput');
        const beisInput = document.getElementById('beisInput');
        
        const selectedOption = divSelect.options[divSelect.selectedIndex];
        const selectedDiv = divSelect.value;
        
        sdsInput.value = selectedOption ? (selectedOption.getAttribute('data-sds') || "") : "";
        schoolSelect.innerHTML = ""; 
        beisInput.value = "";

        if (selectedDiv !== "") {
            const defaultOpt = document.createElement('option');
            defaultOpt.value = "";
            defaultOpt.textContent = "Select a School";
            schoolSelect.appendChild(defaultOpt);

            const filtered = allSchoolsData.filter(sch => sch.division === selectedDiv);
            filtered.forEach(sch => {
                const opt = document.createElement('option');
                opt.value = sch.name;
                opt.textContent = sch.name;
                opt.setAttribute('data-beis', sch.beis);
                schoolSelect.appendChild(opt);
            });
        } else {
            const opt = document.createElement('option');
            opt.value = "";
            opt.textContent = "-- Select a Division First --";
            schoolSelect.appendChild(opt);
        }
    }

    function displayBeisId() {
        const schoolSelect = document.getElementById('schoolInput');
        const beisInput = document.getElementById('beisInput');
        const selectedOption = schoolSelect.options[schoolSelect.selectedIndex];
        beisInput.value = (selectedOption && selectedOption.getAttribute('data-beis')) ? selectedOption.getAttribute('data-beis') : "";
    }

    function updateProfessionalInputs() {
        const level = document.getElementById('levelSelect').value;
        const boxes = ['positionBox', 'divisionSdsBox', 'divBox', 'schoolBox', 'beisBox', 'regionalOfficeBox', 'regionalDeptBox'];
        const inputs = ['positionInput', 'divInput', 'schoolInput', 'regDeptInput'];

        boxes.forEach(id => document.getElementById(id).style.display = 'none');
        inputs.forEach(id => document.getElementById(id).removeAttribute('required'));

        if (level === 'Schools') {
            document.getElementById('divBox').style.display = 'block';
            document.getElementById('schoolBox').style.display = 'block';
            document.getElementById('beisBox').style.display = 'block';
            document.getElementById('divisionSdsBox').style.display = 'block';

            document.getElementById('divInput').setAttribute('required', '');
            document.getElementById('schoolInput').setAttribute('required', '');
        } 
        else if (level === 'Region') {
            document.getElementById('regionalOfficeBox').style.display = 'block';
            document.getElementById('regionalDeptBox').style.display = 'block';
            document.getElementById('positionBox').style.display = 'block';
            
            document.getElementById('regDeptInput').setAttribute('required', '');
            document.getElementById('positionInput').setAttribute('required', '');
        }
        else if (level === 'School') {
            document.getElementById('divBox').style.display = 'block';
            document.getElementById('divisionSdsBox').style.display = 'block';
            
            document.getElementById('divInput').setAttribute('required', '');
        }
    }

    function togglePass(icon) {
        const field = icon.parentElement.querySelector('input');
        field.type = (field.type === "password") ? "text" : "password";
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    }

    var canvas = document.getElementById("signature-pad");
    var signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgb(255, 255, 255)' });

    function resizeCanvas() {
        var ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear();
    }
    window.onresize = resizeCanvas;
    resizeCanvas();
    
    document.getElementById("clear-btn").onclick = function() { signaturePad.clear(); };

    document.getElementById('registrationForm').onsubmit = function(e) {
        if (signaturePad.isEmpty()) {
            alert("Please provide a signature.");
            e.preventDefault();
        } else {
            document.getElementById('signature_data').value = signaturePad.toDataURL();
        }
    };
</script>
</body>
</html>