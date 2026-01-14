<?php
include "config.php";
verify_session();
// FIXED: Only admin can manage subjects
check_role(['admin']);

$action = sanitize_input($_POST['action'] ?? '');

// Add Subject
if ($action === 'add') {
    $subject_code = sanitize_input($_POST['subject_code']);
    $subject_name = sanitize_input($_POST['subject_name']);
    $class = sanitize_input($_POST['class']);
    $max_marks = intval($_POST['max_marks']);
    $pass_marks = intval($_POST['pass_marks']);
    
    $sql = "INSERT INTO subjects (subject_code, subject_name, class, max_marks, pass_marks) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssii", $subject_code, $subject_name, $class, $max_marks, $pass_marks);
    
    if (mysqli_stmt_execute($stmt)) {
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Added subject', 'subjects', mysqli_insert_id($conn));
        $_SESSION['success'] = "Subject added successfully!";
    } else {
        $_SESSION['error'] = "Error adding subject!";
    }
    mysqli_stmt_close($stmt);
}

// Update Subject
if ($action === 'update') {
    $id = intval($_POST['subject_id']);
    $subject_code = sanitize_input($_POST['subject_code']);
    $subject_name = sanitize_input($_POST['subject_name']);
    $class = sanitize_input($_POST['class']);
    $max_marks = intval($_POST['max_marks']);
    $pass_marks = intval($_POST['pass_marks']);
    $is_active = intval($_POST['is_active']);
    
    $sql = "UPDATE subjects SET subject_code=?, subject_name=?, class=?, max_marks=?, pass_marks=?, is_active=? WHERE id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssiiii", $subject_code, $subject_name, $class, $max_marks, $pass_marks, $is_active, $id);
    
    if (mysqli_stmt_execute($stmt)) {
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Updated subject', 'subjects', $id);
        $_SESSION['success'] = "Subject updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating subject!";
    }
    mysqli_stmt_close($stmt);
}

// Delete Subject
if ($action === 'delete') {
    $id = intval($_POST['subject_id']);
    
    $sql = "DELETE FROM subjects WHERE id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (mysqli_stmt_execute($stmt)) {
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Deleted subject', 'subjects', $id);
        $_SESSION['success'] = "Subject deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting subject!";
    }
    mysqli_stmt_close($stmt);
}

header("Location: ../frontend/manage_subjects.php");
exit();
?>