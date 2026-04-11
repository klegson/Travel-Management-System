<?php
ob_start(); 
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ro') {
    header("Location: login.php"); 
    exit();
}

$statsQuery = "SELECT 
    COUNT(CASE WHEN Status = 'RO Evaluation' THEN 1 END) as pending_count,
    COUNT(CASE WHEN Status = 'Approved' OR Status = 'Endorsed' THEN 1 END) as finished_count,
    COUNT(*) as total_count 
    FROM travelrequest";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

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
</div>

<?php 
$page_content = ob_get_clean(); 
include 'navro.php'; 
?>