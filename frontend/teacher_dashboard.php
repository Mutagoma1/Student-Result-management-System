<?php
include "../backend/config.php";
verify_session();
check_role(['teacher']);

// Get statistics
$stats = [];

// Total students
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_active = 1");
$stats['students'] = mysqli_fetch_assoc($result)['count'];

// Total subjects
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM subjects WHERE is_active = 1");
$stats['subjects'] = mysqli_fetch_assoc($result)['count'];

// Results entered by this teacher
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM marks WHERE entered_by = " . $_SESSION['user_id']);
$stats['marks_entered'] = mysqli_fetch_assoc($result)['count'];

// Recent activities by this teacher
$activities_sql = "SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = mysqli_prepare($conn, $activities_sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$activities = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="teacher_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS Teacher
            </a>
            <ul class="nav-menu">
                <li><a href="teacher_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_students_list.php"><i class="fas fa-user-graduate"></i> View Students</a></li>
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
        <div class="card-header" style="background: white; padding: 2rem; border-radius: 12px; margin-bottom: 2rem;">
            <h1 style="margin: 0;">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
            <p style="color: var(--gray); margin-top: 0.5rem;">Enter student marks and view results</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><i class="fas fa-user-graduate"></i> <?php echo $stats['students']; ?></h3>
                <p>Total Students</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--secondary);">
                <h3 style="color: var(--secondary);"><i class="fas fa-book"></i> <?php echo $stats['subjects']; ?></h3>
                <p>Active Subjects</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--warning);">
                <h3 style="color: var(--warning);"><i class="fas fa-edit"></i> <?php echo $stats['marks_entered']; ?></h3>
                <p>Marks Entries</p>
            </div>
        </div>

        <!-- Quick Actions - Teacher Only -->
        <div class="dashboard-grid">
            <a href="enter_marks.php" class="dashboard-card">
                <i class="fas fa-edit"></i>
                <h3>Enter Marks</h3>
                <p>Record student marks</p>
            </a>
            <a href="view_all_results.php" class="dashboard-card">
                <i class="fas fa-chart-line"></i>
                <h3>View Results</h3>
                <p>Check student results</p>
            </a>
            <a href="manage_students_list.php" class="dashboard-card">
                <i class="fas fa-users"></i>
                <h3>Student List</h3>
                <p>View all students</p>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-history"></i> My Recent Activity</h2>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Details</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($activities) > 0): ?>
                            <?php while($activity = mysqli_fetch_assoc($activities)): ?>
                            <tr>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                                <td><?php echo htmlspecialchars($activity['new_value'] ?? '-'); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--gray);">No recent activity</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>