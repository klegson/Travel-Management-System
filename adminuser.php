<?php
ob_start(); 
session_start();
include 'db.php'; 

$query = "SELECT 
            u.UserID, 
            u.Email, 
            u.Role, 
            e.FirstName, 
            e.MiddleName, 
            e.LastName
          FROM Users u
          JOIN Employee e ON u.EmployeeID = e.EmployeeID
          LIMIT 10"; 

$result = mysqli_query($conn, $query);

// Count for the footer
$total_entries = mysqli_num_rows(mysqli_query($conn, "SELECT UserID FROM Users"));
?>

<style>
    :root {
        --brand-red: #90191c;
        --btn-update: #28a745;
        --btn-remove: #dc3545;
        --btn-reset: #17a2b8;
    }

    /* Title styling with the double underline effect */
    .user-list-title {
        color: var(--brand-red);
        font-weight: bold;
        font-family: sans-serif;
        display: inline-block;
        padding-bottom: 8px;
        margin-bottom: 25px;
        position: relative;
    }

    .user-list-title::after {
        content: "";
        position: absolute;
        left: 0;
        bottom: 0;
        width: 100%;
        height: 2px;
        background-color: #ddd;
    }

    .user-list-title::before {
        content: "";
        position: absolute;
        left: 0;
        bottom: 0;
        width: 300px; /* Red segment */
        height: 2px;
        background-color: var(--brand-red);
        z-index: 1;
    }

    /* Table styling to match image */
    .custom-table thead {
        background-color: var(--brand-red);
        color: white;
    }

    .custom-table th {
        font-weight: 400;
        border: none;
        padding: 10px 15px;
        font-size: 0.9rem;
    }

    .custom-table td {
        padding: 12px 15px;
        vertical-align: middle;
        font-size: 0.85rem;
        color: #333;
    }

    /* Action buttons styling */
    .btn-action {
        border-radius: 6px;
        font-size: 0.7rem;
        padding: 4px 10px;
        border: none;
        color: white;
        margin-right: 4px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
        font-weight: bold;
    }

    .btn-update { background-color: var(--btn-update); }
    .btn-remove { background-color: var(--btn-remove); }
    .btn-reset { background-color: var(--btn-reset); }
    
    .btn-action:hover { opacity: 0.9; color: white; }

    /* Pagination numbers */
    .pagination .page-link {
        color: #333;
        border: 1px solid #dee2e6;
        margin: 0 2px;
        border-radius: 3px !important;
    }

    .pagination .page-item.active .page-link {
        background-color: var(--brand-red);
        border-color: var(--brand-red);
        color: white;
    }
</style>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<div class="container-fluid px-4 py-4">
    <h2 class="user-list-title">List of Registered Users</h2>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover custom-table mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Level</th>
                        <th>Division</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result && mysqli_num_rows($result) > 0):
                        while($row = mysqli_fetch_assoc($result)): 
                            $mInitial = !empty($row['MiddleName']) ? substr($row['MiddleName'], 0, 1) . '.' : '';
                            $fullName = htmlspecialchars($row['FirstName'] . ' ' . $mInitial . ' ' . $row['LastName']);
                    ?>
                    <tr>
                        <td><?php echo $fullName; ?></td>
                        <td><?php echo htmlspecialchars($row['Email']); ?></td>
                        <td><?php echo htmlspecialchars($row['Role']); ?></td>
                        <td><?php echo htmlspecialchars($row['level'] ?? 'Ligao City'); ?></td>
                        <td><?php echo htmlspecialchars($row['division_name'] ?? 'Ligao City'); ?></td>
                        <td class="text-center">
                            <a href="update.php?id=<?php echo $row['UserID']; ?>" class="btn-action btn-update">
                                <i class="bi bi-pencil-square"></i> Update
                            </a>
                            <a href="remove.php?id=<?php echo $row['UserID']; ?>" class="btn-action btn-remove" onclick="return confirm('Remove user?')">
                                <i class="bi bi-trash"></i> Remove
                            </a>
                            <a href="reset.php?id=<?php echo $row['UserID']; ?>" class="btn-action btn-reset">
                                <i class="bi bi-shield-lock"></i> Reset
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    else: 
                    ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">No users found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 border-top">
            <span class="text-muted" style="font-size: 0.8rem;">
                Showing 1-<?php echo mysqli_num_rows($result); ?> of <?php echo $total_entries; ?> entries
            </span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item"><a class="page-link" href="#"><i class="bi bi-chevron-left"></i></a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item"><a class="page-link" href="#"><i class="bi bi-chevron-right"></i></a></li>
                </ul>
            </nav>
        </div>
    </div>
</div>

<?php
$page_content = ob_get_clean(); 
include 'adminnav.php'; 
?>