<?php
ob_start(); 
session_start();
include 'db.php';

// Get user ID and current application ID
$empID = $_SESSION['user_id'] ?? 0; 
$requestID = $_GET['id'] ?? 0; 

// --- AUTO-PROGRESS LOGIC ---
if ($requestID > 0) {
    $checkSql = "SELECT Status FROM travelrequest WHERE RequestID = ? LIMIT 1";
    $cStmt = $conn->prepare($checkSql);
    $cStmt->bind_param("i", $requestID);
    $cStmt->execute();
    $res = $cStmt->get_result();
    $currentApp = $res->fetch_assoc();
    $cStmt->close();

    if ($currentApp && $currentApp['Status'] == 'Pending') {
        $updateSql = "UPDATE travelrequest SET Status = 'SDO Review' WHERE RequestID = ?";
        $uStmt = $conn->prepare($updateSql);
        $uStmt->bind_param("i", $requestID);
        $uStmt->execute();
        $uStmt->close();
    }
}

// Fetch Details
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
$startDate = (!empty($app['StartDate'])) ? date("M d, Y", strtotime($app['StartDate'])) : "";
$endDate = (!empty($app['EndDate'])) ? date("M d, Y", strtotime($app['EndDate'])) : "";
$inclusiveDates = ($startDate && $endDate) ? "$startDate — $endDate" : "N/A";
?>

<style>
    :root {
        --primary-blue: #00bcd4;
        --danger-red: #ef5350;
        --success-green: #689f38;
        --border-color: #e0e0e0;
        --disabled-grey: #bdbdbd;
    }

    .sdo-container {
        font-family: 'Segoe UI', sans-serif;
        padding: 30px;
        background-color: #fcfcfc;
    }

    .personal-info-card, .documents-card {
        background: white;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }

    .personal-info-card h3, .documents-card h3 { 
        margin-top: 0; 
        color: #333; 
        font-size: 1.1rem; 
        border-bottom: 1px solid #eee; 
        padding-bottom: 10px; 
    }

    .info-grid { 
        display: grid; 
        grid-template-columns: 180px 1fr; 
        row-gap: 10px; 
        margin-top: 15px; 
    }
    
    .info-label { font-weight: 600; color: #444; font-size: 0.9rem; }
    .info-value { color: #555; font-size: 0.9rem; }

    .doc-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .doc-table th { text-align: left; color: #333; padding: 10px; border-bottom: 2px solid #f0f0f0; }
    .doc-table td { padding: 15px 10px; border-bottom: 1px solid #f5f5f5; font-size: 0.9rem; }
    
    .center { text-align: center; }

    .radio-custom {
        appearance: none;
        width: 20px;
        height: 20px;
        border: 2px solid #ccc;
        border-radius: 4px;
        cursor: pointer;
        position: relative;
        background-color: #fff;
    }

    .radio-custom:checked { background-color: var(--primary-blue); border-color: var(--primary-blue); }
    .radio-custom:checked::after {
        content: '✓'; color: white; position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, -50%); font-size: 14px; font-weight: bold;
    }

    .remarks-input { width: 100%; border: none; border-bottom: 1px solid #eee; padding: 5px; }
    .remarks-input:focus { border-bottom-color: var(--primary-blue); outline: none; }

    .footer-actions { display: flex; gap: 20px; margin-top: 40px; }
    .btn-action { flex: 1; padding: 12px; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; transition: opacity 0.2s; }
    
    .btn-approve { background-color: var(--success-green); }
    .btn-approve:disabled { background-color: var(--disabled-grey); cursor: not-allowed; opacity: 0.7; }
    .btn-return { background-color: var(--primary-blue); }
    .btn-reject { background-color: var(--danger-red); }

    /* Modal Styles */
    .modal-overlay {
        display: none; 
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 12px;
        width: 450px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        animation: slideDown 0.3s ease-out;
    }

    @keyframes slideDown {
        from { transform: translateY(-30px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .modal-content h2 { margin-top: 0; color: #333; }
    .modal-content p { color: #666; line-height: 1.5; margin: 20px 0; }

    .modal-footer { display: flex; gap: 15px; justify-content: center; }
    .btn-cancel { background: #eee; color: #333; border: 1px solid #ddd; padding: 10px 20px; border-radius: 4px; cursor: pointer; }
    .btn-confirm { padding: 10px 25px; border-radius: 4px; color: white; border: none; font-weight: bold; cursor: pointer; }
</style>

<div class="sdo-container">
    <div class="personal-info-card">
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
            <span class="info-value"><?php echo $inclusiveDates; ?></span>
            
            <span class="info-label">Email Address:</span> 
            <span class="info-value"><?php echo htmlspecialchars($app['Email'] ?? 'N/A'); ?></span>
        </div>
    </div>

    <div class="documents-card">
        <h3>Attached Documents Evaluation</h3>
        <table class="doc-table">
            <thead>
                <tr>
                    <th>Document Description</th>
                    <th class="center">Valid</th>
                    <th class="center">Invalid</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $documents = [
                    "Written Manifestation", "Certification of No Pending Case",
                    "For Division Chief and higher - (draft Special Order)",
                    "Approved Form No. 6 (Application Leave), Revised 2020",
                    "Clearance - leave of absence for 30 days or more", "Letter of Intent"
                ];

                foreach ($documents as $index => $doc): ?>
                <tr class="doc-row">
                    <td class="doc-name"><?php echo $doc; ?></td>
                    <td class="center">
                        <input type="radio" name="status_<?php echo $index; ?>" value="valid" class="radio-custom valid-check" onchange="checkValidation()">
                    </td>
                    <td class="center">
                        <input type="radio" name="status_<?php echo $index; ?>" value="invalid" class="radio-custom" onchange="checkValidation()">
                    </td>
                    <td><input type="text" class="remarks-input" placeholder="Add note..."></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="footer-actions">
        <button id="btnApprove" class="btn-action btn-approve" onclick="openStatusModal('RO Evaluation')" disabled>
            Approve & Forward to RO
        </button>
        <button class="btn-action btn-return" onclick="openStatusModal('Returned')">Return to Applicant</button>
        <button class="btn-action btn-reject" onclick="openStatusModal('Rejected')">Reject</button>
    </div>
</div>

<div id="statusModal" class="modal-overlay">
    <div class="modal-content">
        <h2 id="modalTitle">Confirm Action</h2>
        <p id="modalMessage">Are you sure you want to proceed?</p>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button id="modalConfirmBtn" class="btn-confirm">Proceed</button>
        </div>
    </div>
</div>

<script>
    let pendingStatus = '';
    const requestID = <?php echo json_encode($requestID); ?>;

    function checkValidation() {
        const totalRows = document.querySelectorAll('.doc-row').length;
        const validSelections = document.querySelectorAll('.valid-check:checked').length;
        const approveBtn = document.getElementById('btnApprove');
        approveBtn.disabled = (validSelections !== totalRows);
    }

    function openStatusModal(status) {
        pendingStatus = status;
        const modal = document.getElementById('statusModal');
        const title = document.getElementById('modalTitle');
        const msg = document.getElementById('modalMessage');
        const confirmBtn = document.getElementById('modalConfirmBtn');

        // Reset and set specific styles based on status
        confirmBtn.style.backgroundColor = ""; 
        
        if (status === 'RO Evaluation') {
            title.innerText = "Forward to RO";
            msg.innerText = "All documents have been validated. Forward this application to the Regional Office for final approval?";
            confirmBtn.innerText = "Forward Application";
            confirmBtn.style.backgroundColor = "var(--success-green)";
        } else if (status === 'Rejected') {
            title.innerText = "Reject Application";
            msg.innerText = "Are you sure you want to reject this request? This will terminate the application process.";
            confirmBtn.innerText = "Confirm Rejection";
            confirmBtn.style.backgroundColor = "var(--danger-red)";
        } else {
            title.innerText = "Return to Applicant";
            msg.innerText = "Return this to the applicant for corrections?";
            confirmBtn.innerText = "Return Files";
            confirmBtn.style.backgroundColor = "var(--primary-blue)";
        }

        modal.style.display = 'flex';
        
        confirmBtn.onclick = function() {
            submitStatusChange();
        };
    }

    function closeModal() {
        document.getElementById('statusModal').style.display = 'none';
    }

    function submitStatusChange() {
        const formData = new FormData();
        formData.append('id', requestID);
        formData.append('status', pendingStatus);

        fetch('update_status.php', { method: 'POST', body: formData })
        .then(response => response.text())
        .then(data => {
            alert("Status successfully updated to: " + pendingStatus);
            window.location.href = "sdodashboard.php";
        })
        .catch(error => {
            console.error('Error:', error);
            alert("An error occurred while updating status.");
        });
    }

    // Close modal when clicking outside of it
    window.onclick = function(event) {
        const modal = document.getElementById('statusModal');
        if (event.target == modal) {
            closeModal();
        }
    }
</script>

<?php
$page_content = ob_get_clean();
include 'nacsdo.php'; 
?>