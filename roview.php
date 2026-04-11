<?php
ob_start();
session_start();
include 'db.php';

$requestID = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($requestID > 0) {
    $checkStatus = "SELECT Status FROM TravelRequest WHERE RequestID = ? LIMIT 1";
    $cStmt = $conn->prepare($checkStatus);
    $cStmt->bind_param("i", $requestID);
    $cStmt->execute();
    $statusRes = $cStmt->get_result()->fetch_assoc();
    $cStmt->close();
    
    if ($statusRes && ($statusRes['Status'] == 'SDO Review' || $statusRes['Status'] == 'RO Evaluation')) {
        $updateStep3 = "UPDATE TravelRequest SET Status = 'RO Evaluation' WHERE RequestID = ?";
        $u3 = $conn->prepare($updateStep3);
        $u3->bind_param("i", $requestID);
        $u3->execute();
        $u3->close();
    }
}
$sql = "SELECT tr.*, tr.startdate, tr.enddate, e.FirstName, e.LastName, e.MiddleName, p.PositionName, d.DepartmentName, u.Email 
        FROM travelrequest tr
        JOIN Employee e ON tr.EmployeeID = e.EmployeeID
        LEFT JOIN users u ON e.EmployeeID = u.EmployeeID
        LEFT JOIN Department d ON e.EmployeeID = d.EmployeeID
        LEFT JOIN Positions p ON d.DepartID = p.DepartID
        WHERE tr.RequestID = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $requestID);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

$fullName = $app ? trim($app['FirstName'] . " " . ($app['MiddleName'] ? $app['MiddleName'] . " " : "") . $app['LastName']) : "N/A";

$inclusiveDate = "N/A";
if ($app && $app['startdate'] && $app['enddate']) {
    $start = date("M d, Y", strtotime($app['startdate']));
    $end = date("M d, Y", strtotime($app['enddate']));
    $inclusiveDate = $start . " - " . $end;
}
?>

<style>
    :root {
        --ro-primary: #00bcd4;
        --ro-success: #689f38;
        --ro-danger: #ef5350;
        --ro-bg: #f4f7f6;
    }

    body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f0f2f5; padding: 20px; }
    
    .container-card {
        max-width: 1000px;
        margin: auto;
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border: 1px solid #ddd;
    }

    .section-box {
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 25px;
    }

    h3 { margin-top: 0; color: #333; font-size: 1.2rem; margin-bottom: 15px; }

    .info-grid {
        display: grid;
        grid-template-columns: 180px 1fr;
        row-gap: 8px;
    }
    .label { font-weight: bold; color: #444; }
    .value { color: #555; }

    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align: center; color: #444; font-size: 0.9rem; padding: 10px; border-bottom: 2px solid #eee; }
    td { padding: 12px 8px; border-bottom: 1px solid #eee; vertical-align: middle; }
    .doc-name { font-weight: 500; color: #333; width: 45%; }
    .center { text-align: center; }

    input[type="checkbox"] { transform: scale(1.3); accent-color: var(--ro-success); cursor: pointer; }
    
    .remarks-input {
        width: 100%;
        padding: 6px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }

    .footer-actions { display: flex; gap: 15px; margin-top: 20px; }
    .btn-footer { 
        flex: 1; 
        padding: 12px; 
        border: none; 
        border-radius: 6px; 
        font-weight: bold; 
        cursor: pointer; 
        color: white; 
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .btn-footer:disabled {
        background-color: #ccc !important;
        cursor: not-allowed;
        opacity: 0.6;
    }

    .btn-approve { background-color: var(--ro-success); }
    .btn-return { background-color: var(--ro-primary); }
    .btn-reject { background-color: var(--ro-danger); }

    .modal-overlay {
        display: none; position: fixed; top: 0; left: 0;
        width: 100%; height: 100%; background: rgba(0,0,0,0.5);
        z-index: 1000; justify-content: center; align-items: center;
    }
    .modal-content {
        background: white; padding: 25px; border-radius: 10px;
        width: 400px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
</style>

<div class="container-card">
    <div class="section-box">
        <h3>Personal Information</h3>
        <div class="info-grid">
            <span class="info-label">Application No:</span> 
            <span class="info-value">PM-ADP <?php echo htmlspecialchars($requestID)?></span>
            
            <span class="info-label">Applicant Name:</span> 
            <span class="info-value"><?php echo htmlspecialchars($fullName); ?></span>
            
            <span class="info-label">Position:</span> 
            <span class="info-value"><?php echo htmlspecialchars($app['PositionName'] ?? 'Teacher I'); ?></span>
            
            <span class="info-label">School:</span> 
            <span class="info-value"><?php echo htmlspecialchars($app['School'] ?? ''); ?></span>
            
            <span class="info-label">Destination:</span> 
            <span class="info-value"><?php echo htmlspecialchars($app['Destination'] ?? ''); ?></span>
            
            <span class="info-label">Inclusive Dates:</span> 
            <span class="info-value"><?php echo $inclusiveDate; ?></span>
            
            <span class="info-label">Email Address:</span> 
            <span class="info-value"><?php echo htmlspecialchars($app['Email'] ?? 'N/A'); ?></span>
        </div>
    </div>

    <div class="section-box">
        <h3>Attached Documents Evaluation</h3>
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="text-align: left;">Document Description</th>
                    <th>Valid</th>
                    <th>Invalid</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody id="documentBody">
                <?php
                $documents = [
                    "Written Manifestation", 
                    "Certification of No Pending Case",
                    "For Division Chief and higher - (draft Special Order)",
                    "Approved Form No. 6 (Application Leave), Revised 2020",
                    "Clearance - leave of absence for 30 days or more", 
                    "Letter of Intent"
                ];

                foreach ($documents as $index => $doc): ?>
                <tr class="doc-row">
                    <td class="doc-name"><?php echo $doc; ?></td>
                    <td class="center">
                        <input type="checkbox" name="valid_<?php echo $index; ?>" class="valid-check" onclick="toggleCheck(this, 'invalid_<?php echo $index; ?>')">
                    </td>
                    <td class="center">
                        <input type="checkbox" name="invalid_<?php echo $index; ?>" class="invalid-check" onclick="toggleCheck(this, 'valid_<?php echo $index; ?>')">
                    </td>
                    <td><input type="text" class="remarks-input" placeholder="Add note..."></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="footer-actions">
        <button id="btnForward" class="btn-footer btn-approve" onclick="openROModal('For Approval')" disabled>Forward for Approval</button>
        <button id="btnReturn" class="btn-footer btn-return" onclick="openROModal('Returned')" disabled>Return to Applicant</button>
        <button id="btnReject" class="btn-footer btn-reject" onclick="openROModal('Rejected')">Reject</button>
    </div>
</div>

<div id="roModal" class="modal-overlay">
    <div class="modal-content">
        <h2 id="modalTitle">Confirm Action</h2>
        <p id="modalMessage"></p>
        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
            <button onclick="closeROModal()" style="padding: 10px 20px; cursor: pointer;">Cancel</button>
            <button id="modalConfirmBtn" style="padding: 10px 20px; font-weight: bold; color: white; border: none; border-radius: 4px; cursor: pointer;">Confirm</button>
        </div>
    </div>
</div>

<script>
let pendingStatus = '';

function toggleCheck(current, otherName) {
    if (current.checked) {
        const otherBox = document.getElementsByName(otherName)[0];
        if (otherBox) otherBox.checked = false;
    }
    validateButtons(); 
}

function validateButtons() {
    const rows = document.querySelectorAll('.doc-row');
    const forwardBtn = document.getElementById('btnForward');
    const returnBtn = document.getElementById('btnReturn');

    let allValid = true;
    let allRowsEvaluated = true; 

    rows.forEach(row => {
        const isValid = row.querySelector('.valid-check').checked;
        const isInvalid = row.querySelector('.invalid-check').checked;

        if (!isValid) allValid = false;
        if (!isValid && !isInvalid) allRowsEvaluated = false;
    });


    forwardBtn.disabled = !allValid;
    returnBtn.disabled = !allRowsEvaluated;
}

function openROModal(status) {
    pendingStatus = status;
    const modal = document.getElementById('roModal');
    const title = document.getElementById('modalTitle');
    const msg = document.getElementById('modalMessage');
    const confirmBtn = document.getElementById('modalConfirmBtn');

    if (status === 'For Approval') {
        title.innerText = "Forward for Approval";
        msg.innerText = "All documents are valid. Forward to next level?";
        confirmBtn.style.backgroundColor = "var(--ro-success)";
    } else if (status === 'Rejected') {
        title.innerText = "Reject Application";
        msg.innerText = "This will terminate the request permanently. Proceed?";
        confirmBtn.style.backgroundColor = "var(--ro-danger)";
    } else {
        title.innerText = "Return to Applicant";
        msg.innerText = "Send back for corrections? Note: Some documents were marked invalid.";
        confirmBtn.style.backgroundColor = "var(--ro-primary)";
    }
    modal.style.display = 'flex';
    confirmBtn.onclick = executeROStatusUpdate;
}

function closeROModal() { document.getElementById('roModal').style.display = 'none'; }

function executeROStatusUpdate() {
    const requestID = <?php echo $requestID; ?>;
    const formData = new URLSearchParams();
    formData.append('id', requestID);
    formData.append('status', pendingStatus);

    fetch('update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(r => r.text())
    .then(data => {
        if(data.trim() === "Success") {
            alert("Updated successfully!");
            window.location.href = "rodashboard.php";
        } else { alert("Error: " + data); }
    });
}
</script>

<?php
$page_content = ob_get_clean();
include 'navro.php';
?>