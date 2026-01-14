<?php
include "../backend/config.php";
verify_session();

$roll_no = sanitize_input($_GET['roll_no'] ?? '');
$exam_type = sanitize_input($_GET['exam_type'] ?? '');

// Get student info
$student_sql = "SELECT * FROM students WHERE roll_no = ?";
$stmt = mysqli_prepare($conn, $student_sql);
mysqli_stmt_bind_param($stmt, "s", $roll_no);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$student) {
    header("Location: " . $_SESSION['role'] . "_dashboard.php");
    exit();
}

// Get result summary
$result_sql = "SELECT * FROM results WHERE roll_no = ? AND exam_type = ?";
$stmt = mysqli_prepare($conn, $result_sql);
mysqli_stmt_bind_param($stmt, "ss", $roll_no, $exam_type);
mysqli_stmt_execute($stmt);
$result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Get detailed marks
$marks_sql = "SELECT m.*, s.subject_name, s.subject_code, s.max_marks, s.pass_marks 
              FROM marks m 
              JOIN subjects s ON m.subject_id = s.id 
              WHERE m.roll_no = ? AND m.exam_type = ?
              ORDER BY s.subject_name";
$stmt = mysqli_prepare($conn, $marks_sql);
mysqli_stmt_bind_param($stmt, "ss", $roll_no, $exam_type);
mysqli_stmt_execute($stmt);
$marks = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detailed Result - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS
            </a>
            <ul class="nav-menu">
                <li><a href="<?php echo $_SESSION['role']; ?>_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            </ul>
            <div class="nav-user">
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></div>
                <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="../backend/logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Student Information -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user-graduate"></i> Student Information</h2>
            </div>
            <div class="form-row">
                <div>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($student['student_name']); ?></p>
                    <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_no']); ?></p>
                </div>
                <div>
                    <p><strong>Class:</strong> <?php echo htmlspecialchars($student['class']); ?></p>
                    <p><strong>Stream:</strong> <?php echo htmlspecialchars($student['stream']); ?></p>
                </div>
                <div>
                    <p><strong>Exam Type:</strong> <?php echo ucfirst($exam_type); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge badge-<?php echo $result['status'] === 'pass' ? 'success' : 'danger'; ?>">
                            <?php echo strtoupper($result['status']); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Result Summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $result['total_marks']; ?></h3>
                <p>Total Marks</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--secondary);">
                <h3 style="color: var(--secondary);"><?php echo $result['marks_obtained']; ?></h3>
                <p>Marks Obtained</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--warning);">
                <h3 style="color: var(--warning);"><?php echo number_format($result['percentage'], 2); ?>%</h3>
                <p>Percentage</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--danger);">
                <h3 style="color: var(--danger);"><?php echo $result['grade']; ?></h3>
                <p>Grade</p>
            </div>
        </div>

        <!-- Subject-wise Marks -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-bar"></i> Subject-wise Performance</h2>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Subject Code</th>
                            <th>Max Marks</th>
                            <th>Pass Marks</th>
                            <th>Marks Obtained</th>
                            <th>Percentage</th>
                            <th>Status</th>
                            <th>Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($mark = mysqli_fetch_assoc($marks)): 
                            $percentage = ($mark['marks_obtained'] / $mark['max_marks']) * 100;
                            $passed = $mark['marks_obtained'] >= $mark['pass_marks'];
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($mark['subject_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($mark['subject_code']); ?></td>
                            <td><?php echo $mark['max_marks']; ?></td>
                            <td><?php echo $mark['pass_marks']; ?></td>
                            <td><strong><?php echo $mark['marks_obtained']; ?></strong></td>
                            <td><?php echo number_format($percentage, 2); ?>%</td>
                            <td>
                                <span class="badge badge-<?php echo $passed ? 'success' : 'danger'; ?>">
                                    <?php echo $passed ? 'PASS' : 'FAIL'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($mark['teacher_comment'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Teacher's Remarks -->
        <?php if($result['teacher_remarks']): ?>
        <div class="card" style="background: var(--light);">
            <h3 style="margin-bottom: 1rem;"><i class="fas fa-comment"></i> Teacher's Remarks</h3>
            <p style="color: var(--dark); line-height: 1.8;">
                <?php echo nl2br(htmlspecialchars($result['teacher_remarks'])); ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="card" style="text-align: center;">
            <button onclick="printResult()" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Report Card
            </button>
            <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        function printResult() {
            window.open('print_result.php?roll_no=<?php echo $roll_no; ?>&exam_type=<?php echo $exam_type; ?>', '_blank');
        }
    </script>
</body>
</html>