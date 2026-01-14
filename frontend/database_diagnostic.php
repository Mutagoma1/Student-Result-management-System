<?php
include "../backend/config.php";
verify_session();
check_role(['admin']);

// Run comprehensive diagnostics
$diagnostics = [];

// 1. Check class name issues
$class_mismatch_sql = "
    SELECT 
        'Student' as type,
        s.class,
        COUNT(s.id) as count,
        (SELECT COUNT(*) FROM subjects sub WHERE LOWER(TRIM(sub.class)) = LOWER(TRIM(s.class)) AND sub.is_active = 1) as matching_subjects
    FROM students s
    WHERE s.is_active = 1
    GROUP BY LOWER(TRIM(s.class))
    HAVING matching_subjects = 0
    
    UNION ALL
    
    SELECT 
        'Subject' as type,
        sub.class,
        COUNT(sub.id) as count,
        (SELECT COUNT(*) FROM students s WHERE LOWER(TRIM(s.class)) = LOWER(TRIM(sub.class)) AND s.is_active = 1) as matching_subjects
    FROM subjects sub
    WHERE sub.is_active = 1
    GROUP BY LOWER(TRIM(sub.class))
    HAVING matching_subjects = 0
";
$class_mismatches = mysqli_query($conn, $class_mismatch_sql);
$diagnostics['class_mismatches'] = mysqli_num_rows($class_mismatches);

// 2. Check duplicate roll numbers
$duplicate_rolls = mysqli_query($conn, "
    SELECT roll_no, COUNT(*) as count 
    FROM students 
    GROUP BY roll_no 
    HAVING count > 1
");
$diagnostics['duplicate_rolls'] = mysqli_num_rows($duplicate_rolls);

// 3. Check students without any results
$no_results = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM students s 
    WHERE s.is_active = 1 
    AND NOT EXISTS (SELECT 1 FROM results r WHERE r.roll_no = s.roll_no)
");
$diagnostics['students_no_results'] = mysqli_fetch_assoc($no_results)['count'];

// 4. Check subjects without any marks
$unused_subjects = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM subjects s 
    WHERE s.is_active = 1 
    AND NOT EXISTS (SELECT 1 FROM marks m WHERE m.subject_id = s.id)
");
$diagnostics['unused_subjects'] = mysqli_fetch_assoc($unused_subjects)['count'];

// 5. Check orphaned marks (marks for inactive students or subjects)
$orphaned_marks = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM marks m 
    WHERE NOT EXISTS (SELECT 1 FROM students s WHERE s.roll_no = m.roll_no AND s.is_active = 1)
    OR NOT EXISTS (SELECT 1 FROM subjects sub WHERE sub.id = m.subject_id AND sub.is_active = 1)
");
$diagnostics['orphaned_marks'] = mysqli_fetch_assoc($orphaned_marks)['count'];

// 6. Get all unique class variations
$all_student_classes = mysqli_query($conn, "SELECT DISTINCT class FROM students ORDER BY class");
$all_subject_classes = mysqli_query($conn, "SELECT DISTINCT class FROM subjects ORDER BY class");

// 7. Database statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students"))['count'];
$active_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_active = 1"))['count'];
$total_subjects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM subjects"))['count'];
$active_subjects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM subjects WHERE is_active = 1"))['count'];
$total_marks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM marks"))['count'];
$total_results = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM results"))['count'];

$health_score = 100;
if ($diagnostics['class_mismatches'] > 0) $health_score -= 30;
if ($diagnostics['duplicate_rolls'] > 0) $health_score -= 25;
if ($diagnostics['orphaned_marks'] > 0) $health_score -= 20;
if ($diagnostics['unused_subjects'] > 5) $health_score -= 15;
if ($diagnostics['students_no_results'] > 10) $health_score -= 10;
$health_score = max(0, $health_score);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Diagnostics - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .health-score {
            text-align: center;
            padding: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            color: white;
            margin-bottom: 2rem;
        }
        .health-score h1 {
            font-size: 4rem;
            margin: 0;
        }
        .diagnostic-item {
            padding: 1.5rem;
            background: white;
            border-radius: 8px;
            margin: 1rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid var(--primary);
        }
        .diagnostic-item.warning {
            border-left-color: var(--warning);
            background: #fff3cd;
        }
        .diagnostic-item.error {
            border-left-color: var(--danger);
            background: #fee2e2;
        }
        .diagnostic-item.success {
            border-left-color: var(--secondary);
            background: #d1fae5;
        }
        .diagnostic-icon {
            font-size: 2rem;
            margin-right: 1rem;
        }
        .diagnostic-content {
            flex: 1;
        }
        .diagnostic-action {
            margin-left: 1rem;
        }
        .class-list-comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        .class-column {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
        }
        .class-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: var(--light);
            border-radius: 6px;
            margin: 0.25rem;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="admin_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS
            </a>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="database_diagnostic.php" style="color: var(--primary);"><i class="fas fa-heartbeat"></i> Diagnostics</a></li>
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
        <!-- System Health Score -->
        <div class="health-score">
            <h1><?php echo $health_score; ?>%</h1>
            <h2>System Health Score</h2>
            <p style="margin-top: 1rem;">
                <?php if($health_score >= 90): ?>
                    <i class="fas fa-check-circle"></i> Excellent! Your system is running smoothly.
                <?php elseif($health_score >= 70): ?>
                    <i class="fas fa-exclamation-triangle"></i> Good, but some issues need attention.
                <?php elseif($health_score >= 50): ?>
                    <i class="fas fa-exclamation-circle"></i> Warning! Several issues detected.
                <?php else: ?>
                    <i class="fas fa-times-circle"></i> Critical! Immediate action required.
                <?php endif; ?>
            </p>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-bar"></i> Database Statistics</h2>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $active_students; ?> / <?php echo $total_students; ?></h3>
                    <p>Active Students</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--secondary);">
                    <h3 style="color: var(--secondary);"><?php echo $active_subjects; ?> / <?php echo $total_subjects; ?></h3>
                    <p>Active Subjects</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--warning);">
                    <h3 style="color: var(--warning);"><?php echo $total_marks; ?></h3>
                    <p>Total Marks Entries</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--danger);">
                    <h3 style="color: var(--danger);"><?php echo $total_results; ?></h3>
                    <p>Total Results</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-stethoscope"></i> Diagnostic Results</h2>
            </div>

            <!-- Class Mismatches -->
            <div class="diagnostic-item <?php echo $diagnostics['class_mismatches'] > 0 ? 'error' : 'success'; ?>">
                <div class="diagnostic-icon">
                    <i class="fas fa-<?php echo $diagnostics['class_mismatches'] > 0 ? 'exclamation-triangle' : 'check-circle'; ?>"></i>
                </div>
                <div class="diagnostic-content">
                    <h3>Class Name Mismatches</h3>
                    <p>
                        <?php if($diagnostics['class_mismatches'] > 0): ?>
                            <strong style="color: var(--danger);"><?php echo $diagnostics['class_mismatches']; ?> issues found</strong> - 
                            Students or subjects with no matching counterparts
                        <?php else: ?>
                            <strong style="color: var(--secondary);">No issues found</strong> - 
                            All classes are properly matched
                        <?php endif; ?>
                    </p>
                </div>
                <?php if($diagnostics['class_mismatches'] > 0): ?>
                <div class="diagnostic-action">
                    <a href="fix_class_names.php" class="btn btn-danger">
                        <i class="fas fa-wrench"></i> Fix Now
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Duplicate Roll Numbers -->
            <div class="diagnostic-item <?php echo $diagnostics['duplicate_rolls'] > 0 ? 'error' : 'success'; ?>">
                <div class="diagnostic-icon">
                    <i class="fas fa-<?php echo $diagnostics['duplicate_rolls'] > 0 ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                </div>
                <div class="diagnostic-content">
                    <h3>Duplicate Roll Numbers</h3>
                    <p>
                        <?php if($diagnostics['duplicate_rolls'] > 0): ?>
                            <strong style="color: var(--danger);"><?php echo $diagnostics['duplicate_rolls']; ?> duplicates found</strong> - 
                            Multiple students with same roll number
                        <?php else: ?>
                            <strong style="color: var(--secondary);">No duplicates</strong> - 
                            All roll numbers are unique
                        <?php endif; ?>
                    </p>
                </div>
                <?php if($diagnostics['duplicate_rolls'] > 0): ?>
                <div class="diagnostic-action">
                    <button onclick="showDuplicates()" class="btn btn-danger">
                        <i class="fas fa-eye"></i> View
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Students Without Results -->
            <div class="diagnostic-item <?php echo $diagnostics['students_no_results'] > 10 ? 'warning' : 'success'; ?>">
                <div class="diagnostic-icon">
                    <i class="fas fa-<?php echo $diagnostics['students_no_results'] > 10 ? 'info-circle' : 'check-circle'; ?>"></i>
                </div>
                <div class="diagnostic-content">
                    <h3>Students Without Results</h3>
                    <p>
                        <strong><?php echo $diagnostics['students_no_results']; ?> students</strong> 
                        have no exam results yet
                    </p>
                </div>
                <div class="diagnostic-action">
                    <a href="enter_marks.php" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Enter Marks
                    </a>
                </div>
            </div>

            <!-- Unused Subjects -->
            <div class="diagnostic-item <?php echo $diagnostics['unused_subjects'] > 5 ? 'warning' : 'success'; ?>">
                <div class="diagnostic-icon">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div class="diagnostic-content">
                    <h3>Unused Subjects</h3>
                    <p>
                        <strong><?php echo $diagnostics['unused_subjects']; ?> subjects</strong> 
                        have no marks entered yet
                    </p>
                </div>
            </div>

            <!-- Orphaned Marks -->
            <div class="diagnostic-item <?php echo $diagnostics['orphaned_marks'] > 0 ? 'warning' : 'success'; ?>">
                <div class="diagnostic-icon">
                    <i class="fas fa-<?php echo $diagnostics['orphaned_marks'] > 0 ? 'exclamation-triangle' : 'check-circle'; ?>"></i>
                </div>
                <div class="diagnostic-content">
                    <h3>Orphaned Marks</h3>
                    <p>
                        <?php if($diagnostics['orphaned_marks'] > 0): ?>
                            <strong style="color: var(--warning);"><?php echo $diagnostics['orphaned_marks']; ?> marks</strong> 
                            reference inactive students or subjects
                        <?php else: ?>
                            <strong style="color: var(--secondary);">No orphaned data</strong> - 
                            All marks are properly linked
                        <?php endif; ?>
                    </p>
                </div>
                <?php if($diagnostics['orphaned_marks'] > 0): ?>
                <div class="diagnostic-action">
                    <button onclick="cleanOrphans()" class="btn btn-warning">
                        <i class="fas fa-broom"></i> Clean
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Class Names Comparison -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-list"></i> All Class Names in System</h2>
                <p style="color: var(--gray); margin-top: 0.5rem;">
                    Compare class names between students and subjects tables
                </p>
            </div>

            <div class="class-list-comparison">
                <div class="class-column">
                    <h3><i class="fas fa-user-graduate"></i> Student Classes</h3>
                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                        <?php echo mysqli_num_rows($all_student_classes); ?> unique class names
                    </p>
                    <?php while($class = mysqli_fetch_assoc($all_student_classes)): ?>
                        <span class="class-badge"><?php echo htmlspecialchars($class['class']); ?></span>
                    <?php endwhile; ?>
                </div>

                <div class="class-column">
                    <h3><i class="fas fa-book"></i> Subject Classes</h3>
                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                        <?php echo mysqli_num_rows($all_subject_classes); ?> unique class names
                    </p>
                    <?php while($class = mysqli_fetch_assoc($all_subject_classes)): ?>
                        <span class="class-badge"><?php echo htmlspecialchars($class['class']); ?></span>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="card" style="text-align: center;">
            <h3 style="margin-bottom: 1.5rem;">Quick Actions</h3>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="fix_class_names.php" class="btn btn-primary">
                    <i class="fas fa-wrench"></i> Fix Class Names
                </a>
                <a href="manage_students_list.php" class="btn btn-secondary">
                    <i class="fas fa-users"></i> Manage Students
                </a>
                <a href="manage_subjects.php" class="btn btn-secondary">
                    <i class="fas fa-book"></i> Manage Subjects
                </a>
                <button onclick="location.reload()" class="btn btn-secondary">
                    <i class="fas fa-sync"></i> Refresh Diagnostics
                </button>
            </div>
        </div>
    </div>

    <script>
        function showDuplicates() {
            // Would open modal or redirect to detailed view
            alert('This would show a list of duplicate roll numbers. Feature can be implemented if needed.');
        }

        function cleanOrphans() {
            if (confirm('This will remove marks entries that reference inactive students or subjects. This action cannot be undone. Continue?')) {
                // Would call backend to clean orphaned records
                alert('Clean orphans feature ready to implement.');
            }
        }
    </script>
</body>
</html>