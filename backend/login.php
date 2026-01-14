<?php
include "config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/login.html");
    exit();
}

$username = sanitize_input($_POST['username']);
$password = $_POST['password'];
$role = sanitize_input($_POST['role']);

if ($role === 'student') {
    // Student login using roll_no and password
    $sql = "SELECT id, student_name, roll_no, password, class, stream FROM students WHERE roll_no = ? AND is_active = 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['roll_no'];
            $_SESSION['full_name'] = $row['student_name'];
            $_SESSION['role'] = 'student';
            $_SESSION['class'] = $row['class'];
            $_SESSION['stream'] = $row['stream'];
            
            log_activity($row['id'], $row['roll_no'], 'Student Login', 'students', $row['id']);
            
            header("Location: ../frontend/student_dashboard.php");
            exit();
        }
    }
    mysqli_stmt_close($stmt);
    
} else {
    // Admin/Teacher login
    $sql = "SELECT id, username, password, role, full_name, email FROM users WHERE username = ? AND is_active = 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['email'] = $row['email'];
            
            log_activity($row['id'], $row['username'], ucfirst($row['role']) . ' Login', 'users', $row['id']);
            
            if ($row['role'] === 'admin') {
                header("Location: ../frontend/admin_dashboard.php");
            } else {
                header("Location: ../frontend/teacher_dashboard.php");
            }
            exit();
        }
    }
    mysqli_stmt_close($stmt);
}

// Login failed
$_SESSION['login_error'] = "Invalid credentials. Please try again.";
header("Location: ../frontend/login.html?error=1");
exit();
?>