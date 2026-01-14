<?php
include "config.php";
verify_session();
check_role(['admin']); // Only admin can manage users

$action = sanitize_input($_POST['action'] ?? '');

// Add User
if ($action === 'add') {
    $username = sanitize_input($_POST['username']);
    $full_name = sanitize_input($_POST['full_name']);
    $email = sanitize_input($_POST['email']);
    $role = sanitize_input($_POST['role']);
    $password = $_POST['password']; // Don't sanitize passwords
    
    // Validate inputs
    if (empty($username) || empty($full_name) || empty($email) || empty($role) || empty($password)) {
        $_SESSION['error'] = "All fields are required!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Validate role
    if (!in_array($role, ['admin', 'teacher'])) {
        $_SESSION['error'] = "Invalid role selected!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Validate password length
    if (strlen($password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Check if username already exists
    $check_sql = "SELECT id FROM users WHERE username = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "s", $username);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_stmt_close($check_stmt);
        $_SESSION['error'] = "Username already exists!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    mysqli_stmt_close($check_stmt);
    
    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "s", $email);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_stmt_close($check_stmt);
        $_SESSION['error'] = "Email already exists!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    mysqli_stmt_close($check_stmt);
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $sql = "INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssss", $username, $hashed_password, $role, $full_name, $email);
    
    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($conn);
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Added new user', 'users', $user_id, null, "$username ($role)");
        $_SESSION['success'] = "User added successfully!<br>Username: <strong>$username</strong><br>Password: <strong>$password</strong><br><small>(Please note down these credentials)</small>";
    } else {
        $_SESSION['error'] = "Error adding user: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
    header("Location: ../frontend/manage_users.php");
    exit();
}

// Update User
if ($action === 'update') {
    $user_id = intval($_POST['user_id']);
    $username = sanitize_input($_POST['username']);
    $full_name = sanitize_input($_POST['full_name']);
    $email = sanitize_input($_POST['email']);
    $role = sanitize_input($_POST['role']);
    $password = $_POST['password'] ?? ''; // Optional on update
    $is_active = intval($_POST['is_active']);
    
    // Validate inputs
    if (empty($username) || empty($full_name) || empty($email) || empty($role)) {
        $_SESSION['error'] = "Required fields are missing!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Validate role
    if (!in_array($role, ['admin', 'teacher'])) {
        $_SESSION['error'] = "Invalid role selected!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Check if username already exists for another user
    $check_sql = "SELECT id FROM users WHERE username = ? AND id != ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "si", $username, $user_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_stmt_close($check_stmt);
        $_SESSION['error'] = "Username already exists for another user!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    mysqli_stmt_close($check_stmt);
    
    // Check if email already exists for another user
    $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "si", $email, $user_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_stmt_close($check_stmt);
        $_SESSION['error'] = "Email already exists for another user!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    mysqli_stmt_close($check_stmt);
    
    // Update user - with or without password
    if (!empty($password)) {
        // Validate password length
        if (strlen($password) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters!";
            header("Location: ../frontend/manage_users.php");
            exit();
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET username = ?, password = ?, role = ?, full_name = ?, email = ?, is_active = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssii", $username, $hashed_password, $role, $full_name, $email, $is_active, $user_id);
    } else {
        // Update without changing password
        $sql = "UPDATE users SET username = ?, role = ?, full_name = ?, email = ?, is_active = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssii", $username, $role, $full_name, $email, $is_active, $user_id);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Updated user', 'users', $user_id, null, "$username ($role)");
        $_SESSION['success'] = "User updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating user: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
    header("Location: ../frontend/manage_users.php");
    exit();
}

// Delete User
if ($action === 'delete') {
    $user_id = intval($_POST['user_id']);
    
    // Prevent deleting yourself
    if ($user_id === $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account!";
        header("Location: ../frontend/manage_users.php");
        exit();
    }
    
    // Get username for logging
    $get_user_sql = "SELECT username FROM users WHERE id = ?";
    $get_stmt = mysqli_prepare($conn, $get_user_sql);
    mysqli_stmt_bind_param($get_stmt, "i", $user_id);
    mysqli_stmt_execute($get_stmt);
    $username = mysqli_fetch_assoc(mysqli_stmt_get_result($get_stmt))['username'];
    mysqli_stmt_close($get_stmt);
    
    // Delete user
    $sql = "DELETE FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Deleted user', 'users', $user_id, null, $username);
        $_SESSION['success'] = "User deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting user: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
    header("Location: ../frontend/manage_users.php");
    exit();
}

// If no valid action, redirect
$_SESSION['error'] = "Invalid action!";
header("Location: ../frontend/manage_users.php");
exit();
?>