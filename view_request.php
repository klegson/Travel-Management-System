<?php
ob_start();
session_start();
include 'db.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$requestID = $_GET['id'];

// Fetch Travel Details + Employee Details + User Email
$sql = "SELECT 
            tr.*, 
            e.FirstName, e.LastName, e.MiddleName, e.BirthDate,
            u.Email
        FROM TravelRequest tr
        JOIN Employee e ON tr.EmployeeID = e.EmployeeID
        JOIN Users u ON e.EmployeeID = u.EmployeeID
        WHERE tr.RequestID = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $requestID);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "Request not found.";
    exit();
}

// Calculate Age from BirthDate
$birthDate = new DateTime($data['BirthDate']);
$today = new DateTime();
$age = $today->diff($birthDate)->y;

$fullName = trim($data['FirstName'] . " " . ($data['MiddleName'] ? $data['MiddleName'] . " " : "") . $data['LastName']);

// Fetch associated files
$file_sql = "SELECT FileName, FilePath FROM Files WHERE EmployeeID = ? AND (FileName LIKE '%.pdf%' OR 1=1)"; 
// Note: In a production environment, you'd ideally link Files to TravelRequestID directly. 
// For now, we fetch files uploaded by this employee.
$file_stmt = $conn->prepare("SELECT FileName, FilePath FROM Files WHERE EmployeeID = ? ORDER BY FileID DESC LIMIT 6");
$file_stmt->bind_param("i", $data['EmployeeID']);
$file_stmt->execute();
$files_result = $file_stmt->get_result();
?>

<style>
    .view-container { max-width: 800px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-family: 'Roboto', sans-serif; }
    .detail-header { border-bottom: 2px solid #8b0000; margin-bottom: 20px; padding-bottom: 10px; color: #8b0000; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
    .info-item label { display: block; font-size: 0.75rem; font-weight: bold; color: #777; text-transform: uppercase; }
    .info-item p { margin: 5px 0; font-size: 1rem; color: #333; }
    .file-list { list-style: none; padding: 0; }
    .file-item { display: flex; align-items: center; padding: 10px; background: #f9f9f9; border: 1px solid #eee; margin-bottom: 5px; border-radius: 4px; }
    .file-item i { margin-right: 10px; color: #8b0000; }
    .file-item a { text-decoration: none; color: #007bff; font-weight: bold; font-size: 0.9rem; }
    .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; background: #fff3cd; color: #856404; }
</style>

<div class="view-container">
    <div class="detail-header">
        <h2>Travel Request: TR-<?php echo str_pad($data['RequestID'], 4, "0", STR_PAD_LEFT); ?></h2>
    </div>

    <h3 style="font-size: 1rem; border-left: 4px solid #8b0000; padding-left: 10px; margin-bottom: 15px;">Personal Information</h3>
    <div class="info-grid">
        <div class="info-item"><label>Full Name</label><p><?php echo htmlspecialchars($fullName); ?></p></div>
        <div class="info-item"><label>Email Address</label><p><?php echo htmlspecialchars($data['Email']); ?></p></div>
        <div class="info-item"><label>Age</label><p><?php echo $age; ?> Years Old</p></div>
        <div class="info-item"><label>Status</label><p><span class="status-badge"><?php echo $data['Status']; ?></span></p></div>
    </div>

    <h3 style="font-size: 1rem; border-left: 4px solid #8b0000; padding-left: 10px; margin-bottom: 15px;">Travel Details</h3>
    <div class="info-grid">
        <div class="info-item"><label>Destination</label><p><?php echo htmlspecialchars($data['Destination']); ?></p></div>
        <div class="info-item"><label>Travel Dates</label><p><?php echo date("M j, Y", strtotime($data['StartDate'])); ?> to <?php echo date("M j, Y", strtotime($data['EndDate'])); ?></p></div>
        <div class="info-item" style="grid-column: span 2;"><label>Purpose</label><p><?php echo nl2br(htmlspecialchars($data['Purpose'])); ?></p></div>
    </div>

    <h3 style="font-size: 1rem; border-left: 4px solid #8b0000; padding-left: 10px; margin-bottom: 15px;">Uploaded Attachments</h3>
    <ul class="file-list">
        <?php if ($files_result->num_rows > 0): ?>
            <?php while($file = $files_result->fetch_assoc()): ?>
                <li class="file-item">
                    <i class="fa-solid fa-file-pdf"></i>
                    <a href="<?php echo $file['FilePath']; ?>" target="_blank"><?php echo htmlspecialchars($file['FileName']); ?></a>
                </li>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="font-size: 0.9rem; color: #999;">No files uploaded for this request.</p>
        <?php endif; ?>
    </ul>

    <div style="margin-top: 30px; text-align: center;">
        <a href="dashboard.php" style="text-decoration: none; color: #666; font-size: 0.9rem;"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

<?php
$page_content = ob_get_clean();
include 'nav.php';
?>