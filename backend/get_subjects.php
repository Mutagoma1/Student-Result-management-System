<?php
include "config.php";
verify_session();

header('Content-Type: application/json');

$class = $_GET['class'] ?? '';

// Enhanced debugging log
error_log("get_subjects.php - Requested class: '$class'");

if (empty($class)) {
    error_log("get_subjects.php - Empty class parameter");
    echo json_encode([]);
    exit();
}

// FIXED: Case-insensitive search with trimmed whitespace
// Using TRIM and LOWER for better matching
$sql = "SELECT id, subject_code, subject_name, max_marks, pass_marks 
        FROM subjects 
        WHERE LOWER(TRIM(class)) = LOWER(TRIM(?)) AND is_active = 1 
        ORDER BY subject_name";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $class);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$subjects = [];
while ($row = mysqli_fetch_assoc($result)) {
    $subjects[] = $row;
}

// Enhanced debugging
error_log("get_subjects.php - Found " . count($subjects) . " subjects for class '$class'");
if (count($subjects) === 0) {
    // Log all available classes for debugging
    $all_classes = mysqli_query($conn, "SELECT DISTINCT class FROM subjects WHERE is_active = 1");
    $available_classes = [];
    while ($c = mysqli_fetch_assoc($all_classes)) {
        $available_classes[] = $c['class'];
    }
    error_log("get_subjects.php - Available classes in subjects table: " . implode(", ", $available_classes));
}

mysqli_stmt_close($stmt);
echo json_encode($subjects);
?>