<?php
ob_start(); 
session_start();
include 'db.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ro') {
    header("Location: login.php"); 
    exit();
}

/** * 1. Fetch Statistics 
 * Statistics should reflect the current state of the database
 */
$statsQuery = "SELECT 
    COUNT(CASE WHEN Status = 'RO Evaluation' THEN 1 END) as pending_count,
    COUNT(CASE WHEN Status = 'Approved' OR Status = 'Endorsed' THEN 1 END) as finished_count,
    COUNT(*) as total_count 
    FROM travelrequest";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

/**
 * 2. Fetch Application List
 * CRITICAL CHANGE: The WHERE clause now strictly only pulls 'For RO Evaluation'.
 * Once you approve/return a request in process.php, the status changes, 
 * and it will automatically vanish from this list.
 */
$listQuery = "SELECT 
                tr.RequestID, 
                tr.Requestdate, 
                tr.startdate, 
                tr.enddate, 
                tr.Status,
                d.departmentname, 
                CONCAT(e.firstname, ' ', e.lastname) AS FullName
              FROM travelrequest tr
              LEFT JOIN employee e ON tr.EmployeeID = e.EmployeeID
              LEFT JOIN department d ON e.EmployeeID = d.EmployeeID
              WHERE tr.Status = 'RO Evaluation'
              ORDER BY tr.Requestdate DESC";

$listResult = $conn->query($listQuery);

if (!$listResult) {
    die("Query Failed: " . $conn->error);
}
?>

<style>
    .dash-container { padding: 30px; font-family: 'Segoe UI', Arial, sans-serif; background-color: #fff; }
    .stat-cards { display: flex; gap: 25px; margin-bottom: 30px; }
    .card { 
        flex: 1; background: white; padding: 20px; border-radius: 4px; 
        border: 1px solid #ddd; text-align: center;
    }
    .card h4 { margin: 0; color: #a01a1a; font-size: 0.9rem; text-transform: uppercase; }
    .card .count { font-size: 2.5rem; font-weight: bold; color: #333; margin-top: 10px; }

    .table-header { color: #a01a1a; border-bottom: 3px solid #a01a1a; margin-bottom: 20px; display: inline-block; font-size: 1.8rem; }
    
    .filter-bar { display: flex; gap: 10px; margin-bottom: 15px; align-items: center; }
    
    .data-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    .data-table thead tr { background-color: #a01a1a; color: white; text-align: left; }
    .data-table th, .data-table td { padding: 12px 15px; border: 1px solid #eee; }
    
    .status-eval { color: #a01a1a; font-weight: bold; }
    
    .btn-action { padding: 5px 10px; border-radius: 3px; text-decoration: none; color: white; font-size: 0.8rem; margin-right: 2px; border: none; cursor: pointer; display: inline-block; }
    .bg-view { background-color: #00bcd4; }
    .bg-approve { background-color: #5cb85c; }
    .bg-return { background-color: #d9534f; }
    
    .empty-msg { text-align: center; padding: 40px; color: #777; font-style: italic; background: #f9f9f9; }
</style>

<div class="dash-container">
    
    <div class="stat-cards">
        <div class="card">
            <h4>Needs Your Action</h4>
            <div class="count"><?php echo (int)$stats['pending_count']; ?></div>
        </div>
        <div class="card">
            <h4>Processed (Approved)</h4>
            <div class="count"><?php echo (int)$stats['finished_count']; ?></div>
        </div>
        <div class="card">
            <h4>Total Records</h4>
            <div class="count"><?php echo (int)$stats['total_count']; ?></div>
        </div>
    </div>

    <h2 class="table-header">Pending RO Evaluation</h2>

    <div style="background-color: #a01a1a; color: white; padding: 10px 15px; border-radius: 4px 4px 0 0; margin-bottom: 15px; width: fit-content;">
        Waiting for RO Decision
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>App No.</th>
                <th>Date Applied</th>
                <th>Name</th>
                <th>Division</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($listResult && $listResult->num_rows > 0): ?>
                <?php while($row = $listResult->fetch_assoc()): ?>
                <tr>
                    <td>PM-ADP <?php echo str_pad($row['RequestID'], 2, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo date('m/d/Y', strtotime($row['Requestdate'])); ?></td>
                    <td style="font-weight: 500;"><?php echo htmlspecialchars($row['FullName'] ?? 'Guest'); ?></td>
                    <td><?php echo htmlspecialchars($row['departmentname'] ?? 'SDO Ligao City'); ?></td>
                    <td class="status-eval"><?php echo htmlspecialchars($row['Status']); ?></td>
                    <td>
                        <a href="roview.php?id=<?php echo $row['RequestID']; ?>" class="btn-action bg-view">View</a>
                        <a href="process.php?action=approve&id=<?php echo $row['RequestID']; ?>" class="btn-action bg-approve">Approve</a>
                        <a href="process.php?action=return&id=<?php echo $row['RequestID']; ?>" class="btn-action bg-return">Return</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="empty-msg">
                        Great job! There are no pending applications for evaluation.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'navro.php'; 
?>