<?php
ob_start(); 
session_start();
include 'db.php';

// 1. Updated SQL Query with FILTER
$sql = "SELECT tr.RequestID, tr.RequestDate, tr.Status, tr.Destination, 
                e.FirstName, e.LastName, d.DepartmentName
        FROM travelrequest tr
        JOIN Employee e ON tr.EmployeeID = e.EmployeeID
        JOIN Department d ON e.EmployeeID = d.EmployeeID
        WHERE tr.Status = 'For Approved'
        ORDER BY tr.RequestDate DESC";

$result = $conn->query($sql);
?>

<style>
    .admin-container {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 20px 40px;
        background-color: #fff;
    }

    .header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .page-title {
        color: #800000; 
        font-size: 2.2rem;
        font-weight: 700;
        margin: 0;
        border-bottom: 3px solid #800000;
        padding-bottom: 5px;
    }

    .btn-add {
        background-color: #a52a2a;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .table-wrapper {
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        overflow: hidden;
    }

    .management-table {
        width: 100%;
        border-collapse: collapse;
    }

    .management-table thead {
        background-color: #a52a2a; 
        color: white;
    }

    .management-table th {
        padding: 15px;
        text-align: left;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .management-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        font-size: 0.95rem;
        color: #333;
    }

    .badge {
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 700;
        color: white;
        display: inline-block;
    }

    .type-online { background-color: #ffb800; } 
    .status-complete { background-color: #7cfc00; color: #fff; text-shadow: 0px 0px 1px #000; } 
    .status-pending { background-color: #00bcd4; } 
    .status-evaluation { background-color: #a01a1a; }
    
    .btn-view {
        background-color: #00bfff; 
        color: white;
        padding: 6px 15px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.85rem;
    }

    .pagination-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        color: #666;
    }
</style>

<div class="admin-container">
    <div class="header-row">
        <h1 class="page-title">Applicant Management</h1>
        <a href="addwalk.php" class="btn-add">
            <span>+</span> Add Walk-In Request
        </a>
    </div>

    <div class="table-wrapper">
        <table class="management-table">
            <thead>
                <tr>
                    <th>Application No.</th>
                    <th>Applicant Name</th>
                    <th>City/Province/Division</th>
                    <th>Destination</th>
                    <th>Date Applied</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $appNo = "PM-ADP " . str_pad($row['RequestID'], 2, "0", STR_PAD_LEFT);
                        $fullName = $row['FirstName'] . " " . $row['LastName'];
                        
                        // Dynamic Status Badge Logic
                        $statusClass = 'status-pending';
                        if ($row['Status'] == 'Complete') {
                            $statusClass = 'status-complete';
                        } elseif ($row['Status'] == 'For Approved') {
                            $statusClass = 'status-evaluation';
                        }
                        
                        echo "<tr>";
                        echo "<td><strong>" . $appNo . "</strong></td>";
                        echo "<td>" . htmlspecialchars($fullName) . "</td>";
                        echo "<td>" . htmlspecialchars($row['DepartmentName']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Destination']) . "</td>";
                        echo "<td>" . date('m/d/Y', strtotime($row['RequestDate'])) . "</td>";
                        echo "<td><span class='badge type-online'>Online</span></td>";
                        echo "<td><span class='badge $statusClass'>" . htmlspecialchars($row['Status']) . "</span></td>";
                        echo "<td><a href='adminview.php?id=" . $row['RequestID'] . "' class='btn-view'>View</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' style='text-align:center; padding: 50px; color: #999;'>No forwarded applications pending evaluation.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div class="pagination-footer">
        <div>Showing <?php echo ($result) ? $result->num_rows : 0; ?> entries</div>
    </div>
</div>

<?php 
$page_content = ob_get_clean(); 
include 'adminnav.php'; 
?>