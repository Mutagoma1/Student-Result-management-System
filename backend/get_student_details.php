<?php
include "config.php";
verify_session();
check_role(['admin', 'teacher']);

header('Content-Type: application/json');

$roll_no = sanitize_input($_GET['roll_no'] ?? '');

if (empty($roll_no)) {
    echo json_encode(['error' => 'Roll number required']);
    exit();
}

$sql = "SELECT * FROM students WHERE roll_no = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $roll_no);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    // Remove sensitive data
    unset($row['password']);
    echo json_encode($row);
} else {
    echo json_encode(['error' => 'Student not found']);
}

mysqli_stmt_close($stmt);
?>