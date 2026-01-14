<?php
include "config.php";
verify_session();
// Only admin can update student information
check_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/manage_students_list.php");
    exit();
}

$student_id = intval($_POST['student_id']);
$student_name = sanitize_input($_POST['student_name']);
$roll_no = sanitize_input($_POST['roll_no']);
$class = sanitize_input($_POST['class']);
$stream = sanitize_input($_POST['stream']);
$email = sanitize_input($_POST['email']);
$phone = sanitize_input($_POST['phone']);
$dob = sanitize_input($_POST['date_of_birth']);
$address = sanitize_input($_POST['address']);
$parent_contact = sanitize_input($_POST['parent_contact']);
$is_active = intval($_POST['is_active']);

// Validate inputs
if (empty($student_name) || empty($roll_no) || empty($class)) {
    $_SESSION['error'] = "Required fields are missing!";
    header("Location: ../frontend/manage_students_list.php");
    exit();
}

// Check if roll number already exists for another student
$check_sql = "SELECT id FROM students WHERE roll_no = ? AND id != ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "si", $roll_no, $student_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    mysqli_stmt_close($check_stmt);
    $_SESSION['error'] = "Roll number already exists for another student!";
    header("Location: ../frontend/manage_students_list.php");
    exit();
}
mysqli_stmt_close($check_stmt);

// Update student information
$sql = "UPDATE students SET 
        student_name = ?, 
        roll_no = ?, 
        class = ?, 
        stream = ?, 
        email = ?, 
        phone = ?, 
        date_of_birth = ?, 
        address = ?, 
        parent_contact = ?,
        is_active = ?
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    $_SESSION['error'] = "Database prepare error: " . mysqli_error($conn);
    header("Location: ../frontend/manage_students_list.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "sssssssssii", 
    $student_name, 
    $roll_no, 
    $class, 
    $stream, 
    $email, 
    $phone, 
    $dob, 
    $address, 
    $parent_contact,
    $is_active,
    $student_id
);

if (mysqli_stmt_execute($stmt)) {
    // Log successful update
    log_activity($_SESSION['user_id'], $_SESSION['username'], 'Updated student information', 'students', $student_id, null, $student_name);
    
    $_SESSION['success'] = "Student information updated successfully!";
} else {
    $_SESSION['error'] = "Error updating student: " . mysqli_error($conn);
    error_log("MySQL Error on student update: " . mysqli_error($conn));
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

header("Location: ../frontend/manage_students_list.php");
exit();
?>