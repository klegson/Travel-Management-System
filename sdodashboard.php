<?php
ob_start(); 
session_start();
include 'db.php';

// Role-based access control
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'sdo') {
    header("Location: login.php"); 
    exit();
}

/**
 * 1. Fetch Counts for Statistics
 */
$statsQuery = "SELECT 
    COUNT(CASE WHEN Status = 'Pending' THEN 1 END) as pending_count,
    COUNT(CASE WHEN Status = 'Endorsed' THEN 1 END) as endorsed_count,
    COUNT(CASE WHEN Status NOT IN ('Approved', 'Forwarded', 'RO', 'Rejected') THEN 1 END) as total_count 
    FROM travelrequest";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

/**
 * 2. Application List 
 * UPDATED: Changed DESC to ASC to show ID 1, 2, 3... in order.
 */
$listQuery = "SELECT 
                tr.RequestID, 
                tr.Requestdate, 
                tr.Destination, 
                tr.startdate, 
                tr.enddate, 
                tr.Status,
                CONCAT(e.firstname, ' ', e.lastname) AS FullName
              FROM travelrequest tr
              LEFT JOIN employee e ON tr.EmployeeID = e.EmployeeID
              WHERE tr.Status NOT IN ('Approved', 'Forwarded', 'RO', 'Rejected')
              ORDER BY tr.RequestID ASC"; 
$listResult = $conn->query($listQuery);
?>

<div style="padding: 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #fcfcfc;">
    
    <div style="display: flex; gap: 20px; margin-bottom: 40px;">
        <div style="flex: 1; background: white; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h4 style="margin: 0; color: #800000; font-size: 0.9rem;">Pending</h4>
            <div style="font-size: 2rem; font-weight: bold; color: #333;"><?php echo (int)$stats['pending_count']; ?></div>
        </div>
        <div style="flex: 1; background: white; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h4 style="margin: 0; color: #800000; font-size: 0.9rem;">Endorsed</h4>
            <div style="font-size: 2rem; font-weight: bold; color: #333;"><?php echo (int)$stats['endorsed_count']; ?></div>
        </div>
        <div style="flex: 1; background: white; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h4 style="margin: 0; color: #800000; font-size: 0.9rem;">Active Applications</h4>
            <div style="font-size: 2rem; font-weight: bold; color: #333;"><?php echo (int)$stats['total_count']; ?></div>
        </div>
    </div>

    <h2 style="color: #800000; border-bottom: 3px solid #800000; display: inline-block; padding-bottom: 5px; margin-bottom: 30px;">Active Application List</h2>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 15px; align-items: center; gap: 10px;">
        <div style="position: relative;">
            <input type="text" id="tableSearch" onkeyup="filterTable()" placeholder="Search names or destinations..." 
                   style="padding: 8px 12px 8px 35px; border: 1px solid #ccc; border-radius: 4px; width: 250px;">
            <i class="fa fa-search" style="position: absolute; left: 10px; top: 11px; color: #999;"></i>
        </div>
        <button style="background: none; border: 1px solid #ccc; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <table id="applicationTable" style="width: 100%; border-collapse: collapse; background: white; font-size: 0.85rem;">
        <thead>
            <tr style="background-color: #a01a1a; color: white; text-align: left;">
                <th style="padding: 12px; font-weight: 500;">Application No.</th>
                <th style="padding: 12px; font-weight: 500;">Employee Name</th>
                <th style="padding: 12px; font-weight: 500;">Destination</th>
                <th style="padding: 12px; font-weight: 500;">Travel Start</th>
                <th style="padding: 12px; font-weight: 500;">Travel End</th>
                <th style="padding: 12px; font-weight: 500;">Status</th>
                <th style="padding: 12px; font-weight: 500;">Days Pending</th>
                <th style="padding: 12px; font-weight: 500;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $listResult->fetch_assoc()): 
                $appliedDate = new DateTime($row['Requestdate']);
                $today = new DateTime();
                $interval = $appliedDate->diff($today);
                $daysPending = $interval->format('%a');
            ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px;">PM-ADP <?php echo str_pad($row['RequestID'], 2, '0', STR_PAD_LEFT); ?></td>
                <td style="padding: 12px; font-weight: 600;"><?php echo htmlspecialchars($row['FullName'] ?? 'Unknown Employee'); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($row['Destination']); ?></td>
                <td style="padding: 12px;"><?php echo date('m/d/Y', strtotime($row['startdate'])); ?></td>
                <td style="padding: 12px;"><?php echo date('m/d/Y', strtotime($row['enddate'])); ?></td>
                <td style="padding: 12px; color: #a01a1a; font-weight: bold;"><?php echo htmlspecialchars($row['Status']); ?></td>
                <td style="padding: 12px;"><?php echo $daysPending; ?> Days</td>
                <td style="padding: 12px;">
                    <a href="sdoview.php?id=<?php echo $row['RequestID']; ?>" 
                       style="background-color: #00bcd4; color: white; padding: 6px 15px; text-decoration: none; border-radius: 4px; font-size: 0.8rem; display: inline-block;">
                       View
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            
            <?php if ($listResult->num_rows == 0): ?>
            <tr id="noDataRow">
                <td colspan="8" style="padding: 20px; text-align: center; color: #999;">No active applications found.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function filterTable() {
    var input, filter, table, tr, i;
    input = document.getElementById("tableSearch");
    filter = input.value.toLowerCase();
    table = document.getElementById("applicationTable");
    tr = table.getElementsByTagName("tr");

    for (i = 1; i < tr.length; i++) {
        if (tr[i].id === 'noDataRow') continue;

        var content = tr[i].getElementsByTagName("td")[0].textContent + " " + 
                      tr[i].getElementsByTagName("td")[1].textContent + " " + 
                      tr[i].getElementsByTagName("td")[2].textContent;

        if (content.toLowerCase().indexOf(filter) > -1) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}
</script>

<?php 
$page_content = ob_get_clean(); 
include 'nacsdo.php'; 
?>