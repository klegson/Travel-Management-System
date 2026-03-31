<?php
ob_start();
session_start();
include 'db.php';

$requestID = isset($_GET['id']) ? intval($_GET['id']) : 0;

// --- STEP 3 AUTO-UPDATE: When RO opens this, move tracker to "RO Evaluation" ---
if ($requestID > 0) {
    $checkStatus = "SELECT Status FROM TravelRequest WHERE RequestID = ? LIMIT 1";
    $cStmt = $conn->prepare($checkStatus);
    $cStmt->bind_param("i", $requestID);
    $cStmt->execute();
    $statusRes = $cStmt->get_result()->fetch_assoc();
    $cStmt->close();
    
    // Move to Step 3 if it's currently at SDO Review/Evaluation
    if ($statusRes && ($statusRes['Status'] == 'SDO Review' || $statusRes['Status'] == 'RO Evaluation')) {
        $updateStep3 = "UPDATE TravelRequest SET Status = 'RO Evaluation' WHERE RequestID = ?";
        $u3 = $conn->prepare($updateStep3);
        $u3->bind_param("i", $requestID);
        $u3->execute();
        $u3->close();
    }
}

// Fetch Application & Employee Details
$sql = "SELECT tr.*, e.FirstName, e.LastName, e.MiddleName, p.PositionName, d.DepartmentName, u.Email 
        FROM travelrequest tr
        JOIN Employee e ON tr.EmployeeID = e.EmployeeID
        LEFT JOIN users u ON e.EmployeeID = u.EmployeeID
        LEFT JOIN Department d ON e.EmployeeID = d.EmployeeID
        LEFT JOIN Positions p ON d.DepartID = p.DepartID
        WHERE tr.RequestID = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $requestID);
$stmt->execute();
$result = $stmt->get_result();
$app = $result->fetch_assoc();
$stmt->close();

$fullName = $app ? trim($app['FirstName'] . " " . ($app['MiddleName'] ? $app['MiddleName'] . " " : "") . $app['LastName']) : "N/A";
?>

<style>
    :root {
        --ro-primary: #00bcd4;
        --ro-success: #689f38;
        --ro-danger: #ef5350;
        --ro-bg: #f8f9fa;
    }

    .review-body { font-family: 'Segoe UI', sans-serif; padding: 20px; background-color: var(--ro-bg); }
    
    .card {
        background: white;
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        border: 1px solid #e0e0e0;
    }

    .info-title { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px; color: #333; }
    
    .info-grid { display: grid; grid-template-columns: 150px 1fr; gap: 10px; }
    .label { font-weight: 600; color: #666; }
    .value { color: #333; }

    .footer-actions { display: flex; gap: 15px; margin-top: 30px; }
    .btn-footer { flex: 1; padding: 15px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; color: white; transition: opacity 0.2s; }
    
    .btn-approve { background-color: var(--ro-success); }
    .btn-return { background-color: var(--ro-primary); }
    .btn-reject { background-color: var(--ro-danger); }

    /* Modal Styling */
    .modal-overlay {
        display: none; 
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.6);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 12px;
        width: 420px;
        text-align: center;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        animation: modalFadeIn 0.3s ease;
    }

    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .modal-footer { display: flex; gap: 10px; justify-content: center; margin-top: 25px; }
    .btn-modal-confirm { padding: 10px 20px; border: none; border-radius: 4px; color: white; cursor: pointer; font-weight: bold; }
    .btn-modal-cancel { padding: 10px 20px; border: 1px solid #ccc; background: #fff; border-radius: 4px; cursor: pointer; }
</style>

<div class="review-body">
    <div class="card">
        <h3 class="info-title">Personal Information</h3>
        <div class="info-grid">
            <span class="label">Application No:</span> <span class="value"><?php echo $requestID; ?></span>
            <span class="label">Applicant Name:</span> <span class="value"><?php echo htmlspecialchars($fullName); ?></span>
            <span class="label">Email:</span> <span class="value"><?php echo htmlspecialchars($app['Email'] ?? 'N/A'); ?></span>
        </div>
    </div>

    <div class="card">
        <h3 class="info-title">Attached Documents</h3>
        <p style="color: #888; font-style: italic;">Document viewer placeholder...</p>
        </div>

    <div class="footer-actions">
        <button class="btn-footer btn-approve" onclick="openROModal('For Approval')">Forward for Approval</button>
        <button class="btn-footer btn-return" onclick="openROModal('Returned')">Return to Applicant</button>
        <button class="btn-footer btn-reject" onclick="openROModal('Rejected')">Reject</button>
    </div>
</div>

<div id="roModal" class="modal-overlay">
    <div class="modal-content">
        <h2 id="modalTitle">Confirm Action</h2>
        <p id="modalMessage">Please confirm your decision for this application.</p>
        <div class="modal-footer">
            <button class="btn-modal-cancel" onclick="closeROModal()">Cancel</button>
            <button id="modalConfirmBtn" class="btn-modal-confirm">Confirm</button>
        </div>
    </div>
</div>

<script>
let pendingStatus = '';

function openROModal(status) {
    pendingStatus = status;
    const modal = document.getElementById('roModal');
    const title = document.getElementById('modalTitle');
    const msg = document.getElementById('modalMessage');
    const confirmBtn = document.getElementById('modalConfirmBtn');

    if (status === 'For Approval') {
        title.innerText = "Forward for Final Approval";
        msg.innerText = "This will move the application to the Regional Director/Office for final sign-off.";
        confirmBtn.innerText = "Forward Now";
        confirmBtn.style.backgroundColor = "var(--ro-success)";
    } else if (status === 'Rejected') {
        title.innerText = "Reject Application";
        msg.innerText = "Are you sure? This will terminate the request entirely and notify the teacher.";
        confirmBtn.innerText = "Confirm Reject";
        confirmBtn.style.backgroundColor = "var(--ro-danger)";
    } else {
        title.innerText = "Return to Applicant";
        msg.innerText = "Send this back to the teacher to address discrepancies in their documentation.";
        confirmBtn.innerText = "Return to Teacher";
        confirmBtn.style.backgroundColor = "var(--ro-primary)";
    }

    modal.style.display = 'flex';

    confirmBtn.onclick = function() {
        executeROStatusUpdate();
    };
}

function closeROModal() {
    document.getElementById('roModal').style.display = 'none';
}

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
    .then(response => response.text())
    .then(data => {
        if(data.trim() === "Success") {
            closeROModal();
            alert("Application updated to: " + pendingStatus);
            window.location.href = "rodashboard.php";
        } else {
            alert("Update Failed: " + data);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Close if background clicked
window.onclick = function(event) {
    const modal = document.getElementById('roModal');
    if (event.target == modal) {
        closeROModal();
    }
}
</script>

<?php
$page_content = ob_get_clean();
include 'navro.php';
?>