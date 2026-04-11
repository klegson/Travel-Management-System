<?php
ob_start(); 
session_start();
include 'db.php';

$sessionID = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
$empID = 0;
$userName = $_SESSION['full_name'] ?? 'User';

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
$applications = [];

if ($empID > 0) {
    // 1. Count total applications
    $countSql = "SELECT COUNT(*) FROM TravelRequest WHERE EmployeeID = ?";
    $cStmt = $conn->prepare($countSql);
    if($cStmt) {
        $cStmt->bind_param("i", $empID);
        $cStmt->execute();
        $cStmt->bind_result($appCount);
        $cStmt->fetch();
        $cStmt->close();
    }

    // 2. Keep the tracker showing the MOST RECENT request (DESC)
    $latestSql = "SELECT RequestID, Status, Remarks, Destination, Purpose FROM TravelRequest WHERE EmployeeID = ? ORDER BY RequestID DESC LIMIT 1";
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

    // 3. Change list to ASC (First input is first in list)
    $listSql = "SELECT 
                    RequestID, 
                    RequestDate as date_applied, 
                    Destination, 
                    Purpose,
                    StartDate,
                    EndDate,
                    Status 
                FROM TravelRequest 
                WHERE EmployeeID = ? 
                ORDER BY RequestID ASC";
    
    $listStmt = $conn->prepare($listSql);
    if($listStmt) {
        $listStmt->bind_param("i", $empID);
        $listStmt->execute();
        $res = $listStmt->get_result();
        while($row = $res->fetch_assoc()) {
            $row['name'] = $userName;
            $applications[] = $row;
        }
        $listStmt->close();
    }
}

// Determine tracker progress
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
    .tracker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; }
    .tracker-header h2 { color: #8B0000; font-size: 22px; font-weight: 700; margin: 0; }
    .latest-info-summary { background: #f8fafc; padding: 10px 15px; border-radius: 6px; margin-bottom: 25px; font-size: 13px; color: #555; display: flex; gap: 20px; }
    .steps-wrapper { display: flex; justify-content: space-between; align-items: flex-start; position: relative; gap: 10px; }
    .step-item { flex: 1; text-align: center; }
    .step-circle { width: 58px; height: 58px; border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 700; }
    .step-title { color: #8B0000; font-weight: 700; font-size: 15px; margin-bottom: 6px; }
    .step-desc { color: #777; font-size: 11.5px; line-height: 1.3; padding: 0 5px; }
    .remarks-box { margin-top: 30px; padding: 15px; background: #fffdf0; border-left: 4px solid #FFB300; border-radius: 4px; display: flex; align-items: flex-start; gap: 12px; }
    .table-wrapper { width: 100%; padding: 20px; font-family: 'Segoe UI', sans-serif; }
    .recent-header { color: #8B0000; font-size: 24px; font-weight: bold; border-bottom: 3px solid #8B0000; display: inline-block; margin-bottom: 20px; }
    .display-table { width: 100%; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .display-table th { background-color: #A31D1D; color: white; text-align: left; padding: 12px 15px; font-size: 13px; text-transform: uppercase; }
    .display-table td { padding: 12px 15px; border-bottom: 1px solid #eee; font-size: 14px; color: #444; }
    .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; display: inline-block; }
    .status-complete, .status-approved { background: #E8F5E9; color: #2E7D32; } 
    .status-pending { background: #FFF8E1; color: #F57F17; } 
    .status-rejected { background: #FFEBEE; color: #C62828; }
    .status-for-approval { background: #E3F2FD; color: #1565C0; }
    .btn-view { padding: 6px 12px; background: #8B0000; color: white; border-radius: 4px; text-decoration: none; font-size: 12px; }
</style>

<div class="tracker-container">
    <div class="all-apps-card">
        <i class="fa-regular fa-folder-open" style="font-size: 28px; color: #444;"></i>
        <div>
            <p style="color: #8B0000; font-weight: 800; font-size: 14px; margin: 0; text-transform: uppercase;">Total Requests</p>
            <div style="display: flex; align-items: baseline; gap: 6px;">
                <span class="count"><?php echo (int)$appCount; ?></span>
                <span style="color: #8B0000; font-size: 12px; font-weight: 600;">Submissions</span>
            </div>
        </div>
    </div>

    <div class="tracker-section">
        <div class="tracker-header">
            <h2>Track Latest Request</h2>
            <div style="color: #8B0000; font-size: 14px; font-weight: 700;">
                <span style="opacity: 0.6;">STATUS:</span> 
                <span><?php echo $latestApp ? strtoupper($latestApp['Status']) : 'NONE'; ?></span>
            </div>
        </div>

        <?php if ($latestApp): ?>
            <div class="steps-wrapper">
                <?php 
                $steps = [
                    ['Pending', 'Initial submission received.'],
                    ['SDO Review', 'Division office checking files.'],
                    ['RO Evaluation', 'Regional Office assessment.'],
                    ['For Approval', 'Finalizing signature.'],
                    ['Complete', 'Travel Order issued.']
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
            <?php endif; ?>
    </div>
</div>

<div class="table-wrapper">
    <h2 class="recent-header">Application History</h2>
    
    <table class="display-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Date Applied</th>
                <th>Destination</th>
                <th>Travel Dates</th>
                <th>Purpose</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($applications)): ?>
                <?php 
                    $rowNo = 1; // Starts at 1 and counts UP because list is ASC
                    foreach ($applications as $app): 
                        $statusClass = str_replace(' ', '-', strtolower($app['Status']));
                        $travelRange = date("M d", strtotime($app['StartDate'])) . " - " . date("M d, Y", strtotime($app['EndDate']));
                ?>
                <tr>
                    <td style="font-weight: bold; color: #8B0000;"><?= $rowNo++ ?></td>
                    <td><?= date("M d, Y", strtotime($app['date_applied'])) ?></td>
                    <td><strong><?= htmlspecialchars($app['Destination']) ?></strong></td>
                    <td style="font-size: 12px;"><?= $travelRange ?></td>
                    <td style="font-size: 12px; color: #666;"><?= htmlspecialchars($app['Purpose']) ?></td>
                    <td>
                        <span class="status-pill status-<?= $statusClass ?>">
                            <?= htmlspecialchars($app['Status']) ?>
                        </span>
                    </td>
                    <td><a href="view_request.php?id=<?= $app['RequestID'] ?>" class="btn-view">View</a></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center; padding: 40px; color: #999;">No travel applications found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'nav.php'; 
?>