<?php
include 'db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['status'])) {
    $requestID = intval($_POST['id']);
    $newStatus = $_POST['status'];

    // Update the TravelRequest table
    $sql = "UPDATE TravelRequest SET Status = ? WHERE RequestID = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("si", $newStatus, $requestID);
        if ($stmt->execute()) {
            echo "Success";
        } else {
            echo "Error updating record: " . $conn->error;
        }
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error;
    }
} else {
    echo "Invalid request parameters.";
}
?>