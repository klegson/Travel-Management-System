<?php
ob_start(); 
session_start();
include 'db.php';

$sessionID = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
$empID = 0;

if ($sessionID > 0) {
    $userSql = "SELECT EmployeeID FROM Users WHERE UserID = ? LIMIT 1";
    $uStmt = $conn->prepare($userSql);
    if($uStmt) {
        $uStmt->bind_param("i", $sessionID);
        $uStmt->execute();
        $uStmt->bind_result($foundEmpID);
        if($uStmt->fetch()) { 
            $empID = $foundEmpID; 
        }
        $uStmt->close();
    }
}

$appCount = 0;
$latestApp = null;
$currentStep = 0;

if ($empID > 0) {
    $countSql = "SELECT COUNT(*) FROM TravelRequest WHERE EmployeeID = ?";
    $cStmt = $conn->prepare($countSql);
    if($cStmt) {
        $cStmt->bind_param("i", $empID);
        $cStmt->execute();
        $cStmt->bind_result($appCount);
        $cStmt->fetch();
        $cStmt->close();
    }

    $latestSql = "SELECT RequestID, Status, Remarks FROM TravelRequest WHERE EmployeeID = ? ORDER BY RequestID DESC LIMIT 1";
    $lStmt = $conn->prepare($latestSql);
    if($lStmt) {
        $lStmt->bind_param("i", $empID);
        $lStmt->execute();
        $result = $lStmt->get_result();
        if ($result->num_rows > 0) { 
            $latestApp = $result->fetch_assoc(); 
        }
        $lStmt->close();
    }
}

if ($latestApp) {
    $status = trim($latestApp['Status']); 
    if ($status == 'Approved' || $status == 'Complete') { 
        $currentStep = 5; 
    } elseif ($status == 'For Approval') { 
        $currentStep = 4; 
    } elseif ($status == 'RO Evaluation') { 
        $currentStep = 3; 
    } elseif ($status == 'SDO Review') { 
        $currentStep = 2; 
    } elseif ($status == 'Pending') { 
        $currentStep = 1; 
    } else { 
        $currentStep = 0; 
    }
}

function getStepColor($stepNum) {
    $colors = [1 => '#8B0000', 2 => '#C40000', 3 => '#E64A19', 4 => '#FF9800', 5 => '#FFB300'];
    return $colors[$stepNum] ?? '#e2e8f0';
}

function getStepStyle($stepNum, $currentStep) {
    $isActive = ($currentStep >= $stepNum);
    $isCurrent = ($currentStep == $stepNum);
    $color = getStepColor($stepNum);
    
    $style = $isActive 
        ? "background: $color; color: white; border: none; box-shadow: 0 4px 10px rgba(0,0,0,0.15);" 
        : "background: #f1f5f9; color: #cbd5e1; border: none;";
    
    if ($isCurrent) {
        $style .= " outline: 3px solid rgba(0,0,0,0.1); outline-offset: 2px; animation: stepPulse 2s infinite;";
    }
    return $style;
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    @keyframes stepPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.08); }
        100% { transform: scale(1); }
    }
    .tracker-container { font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; background-color: #fff; }
    .all-apps-card { border: 1px solid #eee; border-radius: 8px; padding: 12px 20px; display: flex; align-items: center; gap: 15px; width: fit-content; margin-bottom: 30px; }
    .all-apps-card .count { font-size: 26px; font-weight: 800; color: #8B0000; line-height: 1; }
    .tracker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; }
    .tracker-header h2 { color: #8B0000; font-size: 22px; font-weight: 700; margin: 0; }
    .steps-wrapper { display: flex; justify-content: space-between; align-items: flex-start; position: relative; gap: 10px; }
    .step-item { flex: 1; text-align: center; }
    .step-circle { width: 58px; height: 58px; border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 700; }
    .step-title { color: #8B0000; font-weight: 700; font-size: 15px; margin-bottom: 6px; }
    .step-desc { color: #777; font-size: 11.5px; line-height: 1.3; padding: 0 5px; }
    .remarks-box { margin-top: 30px; padding: 15px; background: #fffdf0; border-left: 4px solid #FFB300; border-radius: 4px; display: flex; align-items: flex-start; gap: 12px; }
    .table-wrapper { width: 100%; padding: 20px; font-family: 'Segoe UI', sans-serif; }

    .recent-header {
        color: #8B0000; 
        font-size: 26px;
        font-weight: bold;
        border-bottom: 3px solid #8B0000;
        display: inline-block;
        margin-bottom: 25px;
        padding-bottom: 2px;
    }

    .display-table { width: 100%; border-collapse: collapse; }

    .display-table th {
        background-color: #A31D1D; 
        color: white;
        text-align: left;
        padding: 12px 15px;
        font-size: 14px;
        font-weight: 500;
    }

    .display-table td {
        padding: 15px;
        border-bottom: 1px solid #ddd;
        font-size: 14px;
        font-weight: 600; 
        color: #333;
    }

    .status-completed, .status-approved { color: #2E7D32; } 
    .status-pending { color: #FFA000; } 
    .status-rejected { color: #D32F2F; }
</style>

<div class="tracker-container">
    <div class="all-apps-card">
        <i class="fa-regular fa-folder-open" style="font-size: 28px; color: #444;"></i>
        <div>
            <p style="color: #8B0000; font-weight: 800; font-size: 15px; margin: 0; text-transform: uppercase;">My Applications</p>
            <div style="display: flex; align-items: baseline; gap: 6px;">
                <span class="count"><?php echo (int)$appCount; ?></span>
                <span style="color: #8B0000; font-size: 12px; font-weight: 600;">Submitted</span>
            </div>
        </div>
    </div>

    <div class="tracker-section">
        <div class="tracker-header">
            <h2>My Progress Tracker</h2>
            <div style="color: #8B0000; font-size: 14px; font-weight: 600;">
                <span style="opacity: 0.7;">Current Status:</span> 
                <span>
                    <?php 
                        if ($currentStep == 5) {
                            echo "COMPLETE";
                        } elseif ($latestApp) {
                            echo strtoupper($latestApp['Status']);
                        } else {
                            echo "NONE";
                        }
                    ?>
                </span>
            </div>
        </div>

        <?php if ($latestApp): ?>
            <div class="steps-wrapper">
                <?php 
                $steps = [
                    ['Pending', 'Application submitted and under initial review.'],
                    ['SDO Review', 'SDO is currently reviewing your travel documents.'],
                    ['RO Evaluation', 'Application being evaluated by the Regional Office.'],
                    ['For Approval', 'Awaiting final signature/approval.'],
                    ['Complete', 'Travel request approved and finalized.']
                ];

                foreach($steps as $i => $data): 
                    $stepNum = $i + 1;
                ?>
                <div class="step-item">
                    <div class="step-circle" style="<?php echo getStepStyle($stepNum, $currentStep); ?>">
                        <?php 
                            if ($currentStep > $stepNum || ($stepNum == 5 && $currentStep == 5)) {
                                echo '<i class="fa-solid fa-check"></i>';
                            } else {
                                echo $stepNum;
                            }
                        ?>
                    </div>
                    <div class="step-title"><?php echo $data[0]; ?></div>
                    <div class="step-desc"><?php echo $data[1]; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($latestApp['Remarks'])): ?>
                <div class="remarks-box">
                    <i class="fa-solid fa-comment-dots" style="color: #FFB300; margin-top: 3px;"></i>
                    <div>
                        <strong style="color: #8B0000; font-size: 14px; display: block; margin-bottom: 4px;">Reviewer Remarks:</strong>
                        <p style="margin: 0; font-size: 13px; color: #444; font-style: italic;">
                            "<?php echo htmlspecialchars($latestApp['Remarks']); ?>"
                        </p>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div style="text-align: center; padding: 50px; background: #fafafa; border-radius: 12px;">
                <p style="color: #999; margin: 0; font-style: italic;">No active travel requests to display.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="table-wrapper">
    <h2 class="recent-header">Recent Application</h2>
    
    <table class="display-table">
        <thead>
            <tr>
                <th>Application No.</th>
                <th>Date Applied</th>
                <th>Applicant Name</th>
                <th>Destination</th>
                <th>Travel Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($applications)): ?>
                <?php foreach ($applications as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app['app_no']) ?></td>
                    <td><?= htmlspecialchars($app['date_applied']) ?></td>
                    <td><?= htmlspecialchars($app['name']) ?></td>
                    <td><?= htmlspecialchars($app['destination']) ?></td>
                    <td><?= htmlspecialchars($app['travel_date']) ?></td>
                    <td class="status-<?= strtolower($app['status']) ?>">
                        <?= htmlspecialchars($app['status']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding: 40px; color: #999;">
                        No travel applications found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'nav.php'; 
?>