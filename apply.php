<?php
ob_start(); 
session_start();
include 'db.php';

// --- NEW: Fetch Country List Logic ---
if (!isset($_SESSION['countries'])) {
    $apiUrl = "https://restcountries.com/v3.1/all?fields=name";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $data = json_decode($response, true);
        $countryList = array_map(fn($c) => $c['name']['common'], $data);
        sort($countryList);
        $_SESSION['countries'] = $countryList;
    } else {
        $_SESSION['countries'] = ["Philippines", "Singapore", "Japan", "USA"]; // Fallback
    }
}
$countries = $_SESSION['countries'];
// -------------------------------------

// 1. Fetch User and Employee Data
$email = $_SESSION['email'] ?? ''; 
$sql = "SELECT e.EmployeeID, e.FirstName, e.LastName, e.MiddleName 
        FROM Users u
        JOIN Employee e ON u.EmployeeID = e.EmployeeID
        WHERE u.Email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($empID, $fname, $lname, $mname);
$stmt->fetch();
$stmt->close();

$fullName = trim($fname . " " . ($mname ? $mname . " " : "") . $lname);
$is_success = false; 
$app_no = "";
$purpose_summary = "";

$currentDate = date('Y-m-d');
$check_sql = "SELECT RequestID, EndDate, Status 
              FROM TravelRequest 
              WHERE EmployeeID = ? 
              AND Status != 'Rejected' 
              AND (Status = 'Pending' OR EndDate >= ?) 
              ORDER BY EndDate DESC LIMIT 1";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("is", $empID, $currentDate);
$check_stmt->execute();
$check_stmt->store_result();
$has_active_travel = ($check_stmt->num_rows > 0);
$check_stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$has_active_travel) {
    $destination = $_POST['destination'];
    $purpose = $_POST['purpose'];
    $purpose_summary = $purpose; 
    
    $travel_dates = $_POST['travel_range']; 
    $date_parts = explode(" to ", $travel_dates);
    $startDate = $date_parts[0];
    $endDate = isset($date_parts[1]) ? $date_parts[1] : $date_parts[0];

    $insert_sql = "INSERT INTO TravelRequest (EmployeeID, Destination, Purpose, StartDate, EndDate, Status) VALUES (?, ?, ?, ?, ?, 'Pending')";
    $i_stmt = $conn->prepare($insert_sql);
    $i_stmt->bind_param("issss", $empID, $destination, $purpose, $startDate, $endDate);

    if ($i_stmt->execute()) {
        $lastRequestID = $conn->insert_id;
        $is_success = true; 
        $app_no = "TR-ADP-" . str_pad($lastRequestID, 4, "0", STR_PAD_LEFT);

        if (!empty($_FILES)) {
            $uploadDir = "uploads/"; 
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            foreach ($_FILES as $inputName => $fileData) {
                if (!empty($fileData['tmp_name'])) {
                    $originalName = $fileData['name'];
                    $fileType = $fileData['type'];
                    $cleanName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $fileName = time() . "_" . $cleanName;
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($fileData['tmp_name'], $targetPath)) {
                        $file_sql = "INSERT INTO Files (EmployeeID, FileName, FilePath, FileType) VALUES ( ?, ?, ?, ?)";
                        $f_stmt = $conn->prepare($file_sql);
                        $f_stmt->bind_param("isss", $empID, $originalName, $targetPath, $fileType);
                        $f_stmt->execute();
                        $f_stmt->close();
                    }
                }
            }
        }
    }
    $i_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Authority Request</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary-red: #8b0000;
            --dark-red: #660000;
            --border-gray: #ddd;
            --bg-gray: #f4f7f6;
            --success-green: #28a745;
            --text-muted: #6c757d;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-gray);
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
        }

        .custom-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-gray);
        }

        .form-header {
            background: var(--primary-red);
            color: white;
            padding: 25px;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section-title {
            background: #fdfdfd;
            padding: 15px 25px;
            border-bottom: 1px solid #eee;
            border-top: 1px solid #eee;
            font-weight: 700;
            font-size: 0.85rem;
            color: #555;
            text-transform: uppercase;
            display: flex;
            align-items: center;
        }

        .form-body {
            padding: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .full-col {
            grid-column: span 2;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .full-col {
                grid-column: span 1;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .input-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
            transition: 0.3s;
            box-sizing: border-box;
            background-color: white;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary-red);
            box-shadow: 0 0 0 4px rgba(139, 0, 0, 0.1);
        }

        .input-control:disabled {
            background: #f1f1f1;
            cursor: not-allowed;
        }

        .attachment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 25px;
            border-bottom: 1px solid #f0f0f0;
            transition: 0.2s;
        }

        .attachment-item:hover {
            background: #fafafa;
        }

        .status-box {
            width: 40px;
            height: 40px;
            background: #eee;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
            margin-right: 15px;
        }

        .status-box.uploaded {
            background: var(--success-green);
            color: white;
        }

        .btn {
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            justify-content: center;
        }

        .btn-upload {
            background: var(--primary-red);
            color: white;
            padding: 8px 18px;
            font-size: 0.85rem;
        }

        .btn-upload:hover {
            background: var(--dark-red);
        }

        .btn-submit {
            background: var(--primary-red);
            color: white;
            padding: 15px 40px;
            width: 100%;
            font-size: 1.1rem;
            text-transform: uppercase;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 0, 0, 0.3);
        }

        .btn-view {
            background: #007bff;
            color: white;
            padding: 6px 12px;
            font-size: 0.75rem;
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* MODAL & FULLSCREEN PREVIEW */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            display: none;
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content.modal-preview {
            width: 85vw;
            height: 85vh;
            max-width: none;
            padding: 0;
            overflow: hidden;
            background: #333;
        }

        .success-modal-content {
            background: white;
            border-radius: 12px;
            width: 100%;
            max-width: 600px;
            padding: 40px;
            text-align: center;
            position: relative;
        }

        .success-icon-circle {
            background: #00c851;
            color: white;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 20px;
        }

        .success-title {
            color: var(--primary-red);
            font-weight: 800;
            margin-bottom: 5px;
            font-size: 1.6rem;
        }

        .success-subtitle {
            color: #555;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            border: 1px solid #ccc;
        }

        .details-table th {
            background: #fff;
            padding: 12px;
            border: 1px solid #ccc;
            font-weight: 800;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .details-table td {
            padding: 12px;
            border: 1px solid #ccc;
            text-align: left;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .label-cell {
            width: 35%;
            color: #000;
            font-weight: 700;
        }

        .status-cell {
            color: #d32f2f;
            font-weight: 800;
        }

        .modal-footer-btns {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-red);
            border: 2px solid var(--primary-red);
            padding: 12px 25px;
            border-radius: 6px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-outline:hover {
            background: var(--primary-red);
            color: white;
        }

        .btn-gray {
            color: #666;
            border-color: #ccc;
        }

        .btn-gray:hover {
            background: #666;
            border-color: #666;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #aaa;
            z-index: 2001;
        }

        #pdfFrame {
            width: 100%;
            height: 100%;
            border: none;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            margin: 20px;
            border-radius: 8px;
            border: 1px solid #ffeeba;
            display: flex;
            gap: 12px;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="custom-card">
            <div class="form-header">Travel Authority Request Form</div>
            <?php if ($has_active_travel): ?>
            <div class="alert-warning">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><strong>Submission Locked:</strong> You currently have an active or pending travel request.</div>
            </div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="section-title"><i class="fa-solid fa-plane-departure me-2"></i> Travel Details</div>
                <div class="form-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>TRAVEL DATE RANGE</label>
                            <input type="text" name="travel_range" id="travelRange" class="input-control"
                                placeholder="Select Inclusive Dates" required <?php echo $has_active_travel ? 'disabled'
                                : '' ; ?>>
                        </div>
                        <div class="form-group">
                            <label>DESTINATION</label>
                            <select name="destination" class="input-control" required <?php echo $has_active_travel ? 'disabled' : '' ; ?>>
                                <option value="" disabled selected>Select Country/Destination</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?php echo htmlspecialchars($country); ?>">
                                        <?php echo htmlspecialchars($country); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group full-col">
                        <label>PURPOSE OF TRAVEL</label>
                        <textarea name="purpose" class="input-control" rows="3" placeholder="Enter travel purpose..."
                            required <?php echo $has_active_travel ? 'disabled' : '' ; ?>></textarea>
                    </div>
                </div>
                <div class="section-title"><i class="fa-solid fa-paperclip me-2"></i> Required Attachments (PDF)</div>
                <div class="attachment-list">
                    <?php
                $docs = ["Written Manifestation", "Certification of No Pending Case", "Draft Special Order", "Approved Form No. 6", "Clearance", "Letter of Intent"];
                foreach ($docs as $doc): 
                    $safeId = "file_" . md5($doc); 
                    $inputName = "file_" . str_replace(' ', '_', $doc);
                ?>
                    <div class="attachment-item">
                        <div style="display: flex; align-items: center;">
                            <div class="status-box" id="status_<?php echo $safeId; ?>">
                                <i class="fa-solid fa-file-pdf"></i>
                            </div>
                            <div>
                                <p style="margin: 0; font-weight: 600; font-size: 0.9rem;">
                                    <?php echo $doc; ?>
                                </p>
                                <span id="label_<?php echo $safeId; ?>"
                                    style="font-size: 0.75rem; color: var(--text-muted);">No file selected</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <button type="button" id="view_<?php echo $safeId; ?>" class="btn btn-view"
                                style="display:none" onclick="previewPDF('<?php echo $safeId; ?>')">VIEW</button>
                            <i id="cancel_<?php echo $safeId; ?>" class="fa-solid fa-circle-xmark"
                                style="color:#dc3545; cursor:pointer; font-size:1.2rem; display:none;"
                                onclick="cancelUpload('<?php echo $safeId; ?>')"></i>

                            <input type="file" name="<?php echo $inputName; ?>" accept="application/pdf"
                                style="display:none" id="<?php echo $safeId; ?>"
                                onchange="updateFileStatus('<?php echo $safeId; ?>')">

                            <button type="button" class="btn btn-upload" id="btn_up_<?php echo $safeId; ?>"
                                onclick="document.getElementById('<?php echo $safeId; ?>').click()" <?php echo
                                $has_active_travel ? 'disabled' : '' ; ?>>
                                <i class="fa-solid fa-upload"></i> Upload
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="padding: 30px;">
                    <button type="submit" class="btn btn-submit" <?php echo $has_active_travel ? 'disabled' : '' ; ?>>
                        Submit Travel Application
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php if ($is_success): ?>
    <div class="modal-overlay" style="display: flex;">
        <div class="success-modal-content">
            <div class="success-icon-circle">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2 class="success-title">Request Submitted Successfully!</h2>
            <p class="success-subtitle">Please keep track of the following information for your reference.</p>

            <table class="details-table">
                <thead>
                    <tr>
                        <th colspan="2">TRAVEL AUTHORITY REQUEST DETAILS</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="label-cell">APPLICATION NO:</td>
                        <td>
                            <?php echo $app_no; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell">SUBMISSION DATE:</td>
                        <td>
                            <?php echo date('m/d/Y'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell">STATUS:</td>
                        <td class="status-cell">PENDING</td>
                    </tr>
                    <tr>
                        <td class="label-cell">SUMMARY:</td>
                        <td>
                            <?php echo htmlspecialchars($purpose_summary); ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="modal-footer-btns">
                <a href="dashboard.php" class="btn-outline">Back to Dashboard</a>
                <a href="view_request.php" class="btn-outline btn-gray">View</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div id="previewOverlay" class="modal-overlay">
        <div class="modal-content modal-preview">
            <span class="close-modal" onclick="closePreview()">&times;</span>
            <iframe id="pdfFrame" src=""></iframe>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr("#travelRange", { mode: "range", dateFormat: "Y-m-d", altInput: true, altFormat: "M j, Y", minDate: "today" });

        function previewPDF(fileId) {
            const fileInput = document.getElementById(fileId);
            if (fileInput.files && fileInput.files[0]) {
                const fileURL = URL.createObjectURL(fileInput.files[0]);
                document.getElementById('pdfFrame').src = fileURL;
                document.getElementById('previewOverlay').style.display = 'flex';
            }
        }

        function closePreview() {
            document.getElementById('previewOverlay').style.display = 'none';
            document.getElementById('pdfFrame').src = "";
        }

        function updateFileStatus(fileId) {
            const input = document.getElementById(fileId);
            if (input.files && input.files[0]) {
                document.getElementById('status_' + fileId).classList.add('uploaded');
                document.getElementById('status_' + fileId).innerHTML = '<i class="fa-solid fa-check"></i>';
                document.getElementById('label_' + fileId).innerText = input.files[0].name.substring(0, 25) + "...";
                document.getElementById('label_' + fileId).style.color = "var(--success-green)";
                document.getElementById('label_' + fileId).style.fontWeight = "bold";

                document.getElementById('view_' + fileId).style.display = 'block';
                document.getElementById('cancel_' + fileId).style.display = 'block';
                document.getElementById('btn_up_' + fileId).style.display = 'none';
            }
        }

        function cancelUpload(fileId) {
            document.getElementById(fileId).value = "";
            document.getElementById('status_' + fileId).classList.remove('uploaded');
            document.getElementById('status_' + fileId).innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
            document.getElementById('label_' + fileId).innerText = "No file selected";
            document.getElementById('label_' + fileId).style.color = "var(--text-muted)";
            document.getElementById('label_' + fileId).style.fontWeight = "normal";

            document.getElementById('view_' + fileId).style.display = 'none';
            document.getElementById('cancel_' + fileId).style.display = 'none';
            document.getElementById('btn_up_' + fileId).style.display = 'inline-flex';
        }
    </script>

    <?php 
$page_content = ob_get_clean(); 
include 'nav.php'; 
?>
</body>
</html>