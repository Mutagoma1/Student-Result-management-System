<?php
include "config.php";
verify_session();
// FIXED: Only admin can add students
check_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/add_student.php");
    exit();
}

$student_name = sanitize_input($_POST['student_name']);
$roll_no = sanitize_input($_POST['roll_no']);
$password = $_POST['password']; // DON'T sanitize passwords - it may alter them
$class = sanitize_input($_POST['class']);
$stream = sanitize_input($_POST['stream']);
$email = sanitize_input($_POST['email']);
$phone = sanitize_input($_POST['phone']);
$dob = sanitize_input($_POST['date_of_birth']);
$address = sanitize_input($_POST['address']);
$parent_contact = sanitize_input($_POST['parent_contact']);

// Validate inputs
if (empty($student_name) || empty($roll_no) || empty($password) || empty($class)) {
    $_SESSION['error'] = "Required fields are missing!";
    header("Location: ../frontend/add_student.php");
    exit();
}

// Validate password length
if (strlen($password) < 6) {
    $_SESSION['error'] = "Password must be at least 6 characters!";
    header("Location: ../frontend/add_student.php");
    exit();
}

// Hash password using PASSWORD_DEFAULT (bcrypt)
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Debug: Log the password hash length (should be 60 characters for bcrypt)
error_log("New student password hash length: " . strlen($hashed_password));

// Check if roll number already exists
$check_sql = "SELECT id FROM students WHERE roll_no = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "s", $roll_no);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    mysqli_stmt_close($check_stmt);
    $_SESSION['error'] = "Roll number already exists!";
    header("Location: ../frontend/add_student.php");
    exit();
}
mysqli_stmt_close($check_stmt);

// Insert student with proper parameter binding
$sql = "INSERT INTO students (student_name, roll_no, password, class, stream, email, phone, date_of_birth, address, parent_contact) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    $_SESSION['error'] = "Database prepare error: " . mysqli_error($conn);
    header("Location: ../frontend/add_student.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssssssssss", 
    $student_name, 
    $roll_no, 
    $hashed_password,
    $class, 
    $stream, 
    $email, 
    $phone, 
    $dob, 
    $address, 
    $parent_contact
);

if (mysqli_stmt_execute($stmt)) {
    $student_id = mysqli_insert_id($conn);
    
    // Verify the password was stored correctly
    $verify_sql = "SELECT password FROM students WHERE id = ?";
    $verify_stmt = mysqli_prepare($conn, $verify_sql);
    mysqli_stmt_bind_param($verify_stmt, "i", $student_id);
    mysqli_stmt_execute($verify_stmt);
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    $verify_row = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($verify_stmt);
    
    // Test if the stored password can be verified
    if (password_verify($password, $verify_row['password'])) {
        // Log successful addition
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Added new student', 'students', $student_id, null, $student_name);
        
        $_SESSION['success'] = "Student added successfully!<br>Roll No: <strong>$roll_no</strong><br>Password: <strong>$password</strong><br><small>(Please note down these credentials)</small>";
    } else {
        $_SESSION['error'] = "Student added but password verification failed! Please check database column size.";
        error_log("Password verification failed after insert for roll_no: $roll_no");
    }
    
    header("Location: ../frontend/add_student.php");
} else {
    $_SESSION['error'] = "Error adding student: " . mysqli_error($conn);
    error_log("MySQL Error on student insert: " . mysqli_error($conn));
    header("Location: ../frontend/add_student.php");
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>