<?php
include "config.php";
verify_session();
check_role(['admin', 'teacher']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/enter_marks.php");
    exit();
}

$roll_no = sanitize_input($_POST['roll_no']);
$exam_type = sanitize_input($_POST['exam_type']);
$teacher_remarks = sanitize_input($_POST['teacher_remarks']);

// Verify student exists
$check_sql = "SELECT id, student_name, class FROM students WHERE roll_no = ? AND is_active = 1";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "s", $roll_no);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) === 0) {
    mysqli_stmt_close($check_stmt);
    $_SESSION['error'] = "Student not found!";
    header("Location: ../frontend/enter_marks.php");
    exit();
}

$student = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check_stmt);

// Get subjects for the student's class
$subject_sql = "SELECT id, subject_name, max_marks FROM subjects WHERE class = ? AND is_active = 1";
$subject_stmt = mysqli_prepare($conn, $subject_sql);
mysqli_stmt_bind_param($subject_stmt, "s", $student['class']);
mysqli_stmt_execute($subject_stmt);
$subject_result = mysqli_stmt_get_result($subject_stmt);

$total_marks = 0;
$marks_obtained = 0;
$subjects_count = 0;

// Process marks for each subject
while ($subject = mysqli_fetch_assoc($subject_result)) {
    $subject_id = $subject['id'];
    $marks_key = 'marks_' . $subject_id;
    $comment_key = 'comment_' . $subject_id;
    
    if (isset($_POST[$marks_key])) {
        $marks = intval($_POST[$marks_key]);
        $comment = sanitize_input($_POST[$comment_key] ?? '');
        
        // Validate marks
        if ($marks < 0 || $marks > $subject['max_marks']) {
            continue;
        }
        
        // Check if marks already exist for this combination
        $check_marks_sql = "SELECT id FROM marks WHERE roll_no = ? AND subject_id = ? AND exam_type = ?";
        $check_marks_stmt = mysqli_prepare($conn, $check_marks_sql);
        mysqli_stmt_bind_param($check_marks_stmt, "sis", $roll_no, $subject_id, $exam_type);
        mysqli_stmt_execute($check_marks_stmt);
        $existing_marks = mysqli_stmt_get_result($check_marks_stmt);
        
        if (mysqli_num_rows($existing_marks) > 0) {
            // Update existing marks
            $sql = "UPDATE marks SET marks_obtained = ?, teacher_comment = ?, entered_by = ? WHERE roll_no = ? AND subject_id = ? AND exam_type = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isiisi", $marks, $comment, $_SESSION['user_id'], $roll_no, $subject_id, $exam_type);
        } else {
            // Insert new marks
            $sql = "INSERT INTO marks (roll_no, subject_id, marks_obtained, teacher_comment, exam_type, entered_by) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "siissi", $roll_no, $subject_id, $marks, $comment, $exam_type, $_SESSION['user_id']);
        }
        
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_stmt_close($check_marks_stmt);
        
        $total_marks += $subject['max_marks'];
        $marks_obtained += $marks;
        $subjects_count++;
    }
}

mysqli_stmt_close($subject_stmt);

// Calculate and save result summary
if ($subjects_count > 0) {
    $percentage = ($marks_obtained / $total_marks) * 100;
    $grade = calculate_grade($percentage);
    $status = ($percentage >= 40) ? 'pass' : 'fail';
    
    // Check if result already exists
    $check_result_sql = "SELECT id FROM results WHERE roll_no = ? AND exam_type = ?";
    $check_result_stmt = mysqli_prepare($conn, $check_result_sql);
    mysqli_stmt_bind_param($check_result_stmt, "ss", $roll_no, $exam_type);
    mysqli_stmt_execute($check_result_stmt);
    $existing_result = mysqli_stmt_get_result($check_result_stmt);
    
    if (mysqli_num_rows($existing_result) > 0) {
        // Update result
        $result_sql = "UPDATE results SET total_marks = ?, marks_obtained = ?, percentage = ?, grade = ?, status = ?, teacher_remarks = ? WHERE roll_no = ? AND exam_type = ?";
        $result_stmt = mysqli_prepare($conn, $result_sql);
        mysqli_stmt_bind_param($result_stmt, "iidssss", $total_marks, $marks_obtained, $percentage, $grade, $status, $teacher_remarks, $roll_no, $exam_type);
    } else {
        // Insert result
        $result_sql = "INSERT INTO results (roll_no, exam_type, total_marks, marks_obtained, percentage, grade, status, teacher_remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $result_stmt = mysqli_prepare($conn, $result_sql);
        mysqli_stmt_bind_param($result_stmt, "ssiidsss", $roll_no, $exam_type, $total_marks, $marks_obtained, $percentage, $grade, $status, $teacher_remarks);
    }
    
    mysqli_stmt_execute($result_stmt);
    mysqli_stmt_close($result_stmt);
    mysqli_stmt_close($check_result_stmt);
    
    log_activity($_SESSION['user_id'], $_SESSION['username'], 'Entered/Updated marks', 'marks', null, null, "Roll: $roll_no, Exam: $exam_type");
    
    $_SESSION['success'] = "Marks entered successfully! Grade: $grade, Percentage: " . number_format($percentage, 2) . "%";
} else {
    $_SESSION['error'] = "No marks were entered!";
}

header("Location: ../frontend/enter_marks.php");
exit();
?>