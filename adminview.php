<?php
ob_start(); 
session_start();
include 'db.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_request'])) {
    $requestID = intval($_POST['request_id']);
    $remarks = $_POST['admin_remarks'];
    $updateSql = "UPDATE TravelRequest SET Status = 'Approved', Remarks = ? WHERE RequestID = ?";
    $stmt = $conn->prepare($updateSql);
    
    if ($stmt) {
        $stmt->bind_param("si", $remarks, $requestID);
        if ($stmt->execute()) {
            $message = "Application #$requestID has been approved and moved to Step 5.";
        } else {
            $message = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}

$sql = "SELECT tr.RequestID, e.FirstName, e.LastName, tr.Destination, tr.Status 
        FROM TravelRequest tr 
        JOIN Employee e ON tr.EmployeeID = e.EmployeeID 
        WHERE tr.Status = 'For Approval' 
        ORDER BY tr.RequestID DESC";
$requests = $conn->query($sql);
?>

<div style="padding: 20px; font-family: 'Segoe UI', sans-serif; background-color: #fff; min-height: 80vh;">
    <h1 style="color: #8B0000; border-bottom: 3px solid #8B0000; display: inline-block; padding-bottom: 5px;">Admin Approval Portal</h1>
    <p style="color: #666; margin-bottom: 30px;">Review and provide final approval for forwarded applications.</p>
    
    <?php if (isset($message)): ?>
        <div style="padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div style="box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; background: white;">
            <thead>
                <tr style="background: #8B0000; color: white;">
                    <th style="padding: 15px; text-align: left;">ID</th>
                    <th style="padding: 15px; text-align: left;">Applicant</th>
                    <th style="padding: 15px; text-align: left;">Destination</th>
                    <th style="padding: 15px; text-align: center;">Current Status</th>
                    <th style="padding: 15px; text-align: left;">Final Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($requests && $requests->num_rows > 0): ?>
                    <?php while($row = $requests->fetch_assoc()): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 15px; font-weight: bold;">
                            PM-ADP <?php echo str_pad($row['RequestID'], 2, '0', STR_PAD_LEFT); ?>
                        </td>
                        <td style="padding: 15px;">
                            <?php echo htmlspecialchars($row['FirstName'] . " " . $row['LastName']); ?>
                        </td>
                        <td style="padding: 15px;">
                            <?php echo htmlspecialchars($row['Destination']); ?>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <span style="padding: 5px 12px; background: #fff3cd; color: #856404; border: 1px solid #ffeeba; border-radius: 20px; font-size: 12px; font-weight: bold;">
                                <?php echo htmlspecialchars($row['Status']); ?>
                            </span>
                        </td>
                        <td style="padding: 15px;">
                            <form method="POST" style="display: flex; gap: 10px; align-items: center;" onsubmit="return confirm('Are you sure you want to finalize this approval?');">
                                <input type="hidden" name="request_id" value="<?php echo $row['RequestID']; ?>">
                                <input type="text" name="admin_remarks" placeholder="Add final remarks..." required 
                                       style="flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px; outline: none;">
                                <button type="submit" name="approve_request" 
                                        style="background: #28a745; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">
                                    Final Approve
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="padding: 40px; text-align: center; color: #999; font-style: italic;">
                            No applications with status "For RO Evaluation" are currently waiting.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'adminnav.php'; 
?>