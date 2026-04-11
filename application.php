<?php
ob_start(); 
session_start();
include 'db.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ro') {
    header("Location: login.php"); 
    exit();
}

/**
 * Fetch Application List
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

/**
 * Fetch unique divisions/departments for the filter dropdown
 */
$deptQuery = "SELECT SDOName FROM tbl_sdos WHERE Type != 'Region' ORDER BY SDOName ASC";
$deptResult = $conn->query($deptQuery);

if (!$listResult) {
    die("Query Failed: " . $conn->error);
}
?>

<style>
    :root {
        --primary-maroon: #a01a1a;
        --secondary-blue: #00bcd4;
        --success-green: #5cb85c;
        --danger-red: #f44336;
    }

    .dash-container { padding: 20px; font-family: 'Segoe UI', Arial, sans-serif; background-color: #fdfdfd; }
    .main-title { color: var(--primary-maroon); font-size: 2.2rem; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid var(--primary-maroon); display: inline-block; }

    /* Filter Bar */
    .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; align-items: center; flex-wrap: wrap; }
    .search-input { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; width: 250px; }
    .btn-urgent { background-color: #e53935; color: white; border: none; padding: 8px 20px; border-radius: 4px; font-weight: bold; cursor: pointer; }
    .btn-returned { background-color: #00acc1; color: white; border: none; padding: 8px 20px; border-radius: 4px; font-weight: bold; cursor: pointer; }
    .select-filter { padding: 8px; border: 1px solid #ddd; border-radius: 4px; color: #333; background-color: white; min-width: 180px; }

    /* Table */
    .data-table { width: 100%; border-collapse: collapse; background: white; }
    .data-table thead tr { background-color: var(--primary-maroon); color: white; }
    .data-table th { padding: 12px; text-align: left; font-weight: 500; border: 1px solid #d32f2f; }
    .data-table td { padding: 12px; border: 1px solid #eee; vertical-align: middle; }
    
    .btn-action { padding: 6px 14px; border-radius: 4px; text-decoration: none; color: white; font-size: 0.85rem; font-weight: bold; border: none; transition: opacity 0.2s; display: inline-block; }
    .bg-view { background-color: #00bcd4; }
    .bg-approve { background-color: #4caf50; }
    .bg-return { background-color: #f44336; }
    .btn-action:hover { opacity: 0.8; }

    .status-text { color: var(--primary-maroon); font-weight: bold; }

    .pagination-container { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; color: #666; font-size: 0.9rem; }
    .page-numbers { display: flex; gap: 5px; }
    .page-btn { padding: 5px 10px; border: 1px solid #ddd; text-decoration: none; color: #333; border-radius: 3px; }
    .page-btn.active { background: var(--primary-maroon); color: white; border-color: var(--primary-maroon); }
    
    #noResultsRow td { text-align: center; padding: 40px; color: #888; font-style: italic; }
</style>

<div class="dash-container">
    <h1 class="main-title">Application Lists</h1>

    <div class="filter-bar">
        <input type="text" id="tableSearch" class="search-input" placeholder="Search by name or ID...">
        
        <button class="btn-urgent">Urgent</button>
        <button class="btn-returned">Returned</button>

        <select id="divisionFilter" class="select-filter">
            <option value="">All Divisions</option>
            <?php if ($deptResult && $deptResult->num_rows > 0): ?>
                <?php while($dept = $deptResult->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($dept['SDOName']); ?>">
                        <?php echo htmlspecialchars($dept['SDOName']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
    </div>

    <table class="data-table" id="applicationTable">
        <thead>
            <tr>
                <th>Application No.</th>
                <th>Date Applied</th>
                <th>Application Name</th>
                <th>Divisions</th>
                <th>Travel Start</th>
                <th>Travel End</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($listResult && $listResult->num_rows > 0): ?>
                <?php while($row = $listResult->fetch_assoc()): ?>
                <tr class="data-row">
                    <td>PM-ADP <?php echo str_pad($row['RequestID'], 2, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo date('m/d/Y', strtotime($row['Requestdate'])); ?></td>
                    <td style="font-weight: 600;"><?php echo htmlspecialchars($row['FullName']); ?></td>
                    <td><?php echo htmlspecialchars($row['departmentname'] ?? 'SDO Ligao City'); ?></td>
                    <td><?php echo date('m/d/Y', strtotime($row['startdate'])); ?></td>
                    <td><?php echo date('m/d/Y', strtotime($row['enddate'])); ?></td>
                    <td class="status-text">For <?php echo htmlspecialchars($row['Status']); ?></td>
                    <td>
                        <a href="roview.php?id=<?php echo $row['RequestID']; ?>" class="btn-action bg-view">View</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr class="no-data-init">
                    <td colspan="8" style="text-align:center; padding: 50px; color: #999;">
                        No pending applications found for evaluation.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="pagination-container">
        <div id="entryCount">Showing <?php echo $listResult->num_rows; ?> entries</div>
        <div class="page-numbers">
            <a href="#" class="page-btn"><</a>
            <a href="#" class="page-btn active">1</a>
            <a href="#" class="page-btn">></a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('tableSearch');
    const divisionFilter = document.getElementById('divisionFilter');
    const tableBody = document.querySelector('#applicationTable tbody');
    const rows = tableBody.getElementsByClassName('data-row');

    function filterTable() {
        const searchVal = searchInput.value.toLowerCase().trim();
        const divisionVal = divisionFilter.value.toLowerCase().trim();
        let visibleCount = 0;

        // Convert HTMLCollection to Array to iterate
        Array.from(rows).forEach(row => {
            const id = row.cells[0].textContent.toLowerCase();
            const name = row.cells[2].textContent.toLowerCase();
            const division = row.cells[3].textContent.toLowerCase().trim();

            // Logic: 
            // 1. Matches Search (Name or ID)
            // 2. Matches Division (If "All Divisions" is selected, divisionVal is "", so it always matches)
            const matchesSearch = name.includes(searchVal) || id.includes(searchVal);
            const matchesDivision = (divisionVal === "") || (division === divisionVal);

            if (matchesSearch && matchesDivision) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        });

        // Handle the "No results found" UI
        let noResultsRow = document.getElementById('noResultsRow');
        if (visibleCount === 0 && rows.length > 0) {
            if (!noResultsRow) {
                noResultsRow = document.createElement('tr');
                noResultsRow.id = 'noResultsRow';
                noResultsRow.innerHTML = `<td colspan="8" style="text-align:center; padding:40px; color:#888;">No matches found for your filters.</td>`;
                tableBody.appendChild(noResultsRow);
            }
        } else if (noResultsRow) {
            noResultsRow.remove();
        }
        
        document.getElementById('entryCount').textContent = `Showing ${visibleCount} entries`;
    }

    searchInput.addEventListener('input', filterTable);
    divisionFilter.addEventListener('change', filterTable);
});
</script>

<?php 
$page_content = ob_get_clean(); 
include 'navro.php'; 
?>