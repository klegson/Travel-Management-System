<?php
ob_start(); 
session_start();
include 'db.php'; 

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); 
    exit();
}

/** * 1. FETCH ADMIN STATS
 */
// Total Applications
$sqlTotal = "SELECT COUNT(*) FROM travelrequest";
$resTotal = $conn->query($sqlTotal);
$totalApps = ($resTotal) ? $resTotal->fetch_row()[0] : 0;

// Pending (Assuming 'Pending' status)
$sqlPending = "SELECT COUNT(*) FROM travelrequest WHERE Status = 'Pending'";
$resPen = $conn->query($sqlPending);
$totalPending = ($resPen) ? $resPen->fetch_row()[0] : 0;

// Approved
$sqlApproved = "SELECT COUNT(*) FROM travelrequest WHERE Status = 'Approved' OR Status = 'Complete'";
$resApp = $conn->query($sqlApproved);
$totalApproved = ($resApp) ? $resApp->fetch_row()[0] : 0;


?>

<style>
    .admin-stats-grid {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        margin: 20px 0;
        font-family: 'Arial', sans-serif;
    }
    .admin-card {
        flex: 1;
        background: white;
        border: 1px solid #dcdcdc; /* Lighter border per image */
        padding: 30px 10px;
        border-radius: 4px; /* Slightly more square corners */
        text-align: center;
        /* Simple shadow or no shadow depending on your exact UI preference */
    }
    .admin-card h3 {
        color: #800000; /* Deep maroon color */
        font-size: 0.9rem;
        margin: 0 0 20px 0;
        font-weight: 600;
    }
    .admin-card .count {
        font-size: 3rem;
        font-weight: bold;
        color: #800000;
    }
</style>

<div style="padding: 20px; background-color: #fff;">
    <div class="admin-stats-grid">
        <div class="admin-card">
            <h3>Total Applications</h3>
            <div class="count"><?php echo $totalApps; ?></div>
        </div>

        <div class="admin-card">
            <h3>Pending</h3>
            <div class="count"><?php echo $totalPending; ?></div>
        </div>

        <div class="admin-card">
            <h3>Approved</h3>
            <div class="count"><?php echo $totalApproved; ?></div>
        </div>

        <div class="admin-card">
            <h3>Urgent</h3>
            <div class="count">0</div>
        </div>

        <div class="admin-card">
            <h3>Returned</h3>
            <div class="count">0</div>
        </div>
    </div>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'adminnav.php'; 
?>