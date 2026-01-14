<?php
include "../backend/config.php";
verify_session();
check_role(['student']);

$roll_no = $_SESSION['username'];

// Get student information
$student_sql = "SELECT * FROM students WHERE roll_no = ?";
$stmt = mysqli_prepare($conn, $student_sql);
mysqli_stmt_bind_param($stmt, "s", $roll_no);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Get all results
$results_sql = "SELECT * FROM results WHERE roll_no = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $results_sql);
mysqli_stmt_bind_param($stmt, "s", $roll_no);
mysqli_stmt_execute($stmt);
$results = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="student_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS Student
            </a>
            <ul class="nav-menu">
                <li><a href="student_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="student_profile.php"><i class="fas fa-user"></i> Profile</a></li>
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
        <!-- Student Info Card -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user-circle"></i> Student Information</h2>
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
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-bar"></i> My Results</h2>
            </div>

            <?php if(mysqli_num_rows($results) > 0): ?>
                <?php while($result = mysqli_fetch_assoc($results)): ?>
                <div class="card" style="margin-bottom: 1rem; background: var(--light);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">
                            <i class="fas fa-file-alt"></i> 
                            <?php echo ucfirst($result['exam_type']); ?> Exam
                        </h3>
                        <span class="badge badge-<?php echo $result['status'] === 'pass' ? 'success' : 'danger'; ?>">
                            <?php echo strtoupper($result['status']); ?>
                        </span>
                    </div>

                    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                        <div>
                            <p style="color: var(--gray); font-size: 0.9rem;">Total Marks</p>
                            <h3 style="color: var(--primary);"><?php echo $result['total_marks']; ?></h3>
                        </div>
                        <div>
                            <p style="color: var(--gray); font-size: 0.9rem;">Marks Obtained</p>
                            <h3 style="color: var(--secondary);"><?php echo $result['marks_obtained']; ?></h3>
                        </div>
                        <div>
                            <p style="color: var(--gray); font-size: 0.9rem;">Percentage</p>
                            <h3 style="color: var(--warning);"><?php echo number_format($result['percentage'], 2); ?>%</h3>
                        </div>
                        <div>
                            <p style="color: var(--gray); font-size: 0.9rem;">Grade</p>
                            <h3 style="color: var(--danger);"><?php echo $result['grade']; ?></h3>
                        </div>
                    </div>

                    <?php if($result['teacher_remarks']): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: white; border-radius: 8px;">
                        <p style="margin: 0;"><strong>Teacher's Remarks:</strong></p>
                        <p style="margin: 0.5rem 0 0 0; color: var(--gray);">
                            <?php echo htmlspecialchars($result['teacher_remarks']); ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <div style="margin-top: 1rem;">
                        <a href="view_detailed_result.php?roll_no=<?php echo $roll_no; ?>&exam_type=<?php echo $result['exam_type']; ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                        <button onclick="printResult('<?php echo $roll_no; ?>', '<?php echo $result['exam_type']; ?>')" 
                                class="btn btn-secondary btn-sm">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No results available yet. Your results will appear here once they are published.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function printResult(rollNo, examType) {
            window.open(`print_result.php?roll_no=${rollNo}&exam_type=${examType}`, '_blank');
        }
    </script>
</body>
</html>