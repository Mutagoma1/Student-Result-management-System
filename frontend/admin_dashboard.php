<?php
include "../backend/config.php";
verify_session();
check_role(['admin']);

// Get statistics
$stats = [];

// Total students
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_active = 1");
$stats['students'] = mysqli_fetch_assoc($result)['count'];

// Total teachers
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND is_active = 1");
$stats['teachers'] = mysqli_fetch_assoc($result)['count'];

// Total subjects
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM subjects WHERE is_active = 1");
$stats['subjects'] = mysqli_fetch_assoc($result)['count'];

// Total results
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM results");
$stats['results'] = mysqli_fetch_assoc($result)['count'];

// Recent activities
$activities_sql = "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10";
$activities = mysqli_query($conn, $activities_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="admin_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS Admin
            </a>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="manage_students_list.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                <li><a href="manage_subjects.php"><i class="fas fa-book"></i> Subjects</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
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
            <p style="color: var(--gray); margin-top: 0.5rem;">Manage your school's result management system</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><i class="fas fa-user-graduate"></i> <?php echo $stats['students']; ?></h3>
                <p>Total Students</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--secondary);">
                <h3 style="color: var(--secondary);"><i class="fas fa-chalkboard-teacher"></i> <?php echo $stats['teachers']; ?></h3>
                <p>Total Teachers</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--warning);">
                <h3 style="color: var(--warning);"><i class="fas fa-book"></i> <?php echo $stats['subjects']; ?></h3>
                <p>Total Subjects</p>
            </div>
            <div class="stat-card" style="border-left-color: var(--danger);">
                <h3 style="color: var(--danger);"><i class="fas fa-file-alt"></i> <?php echo $stats['results']; ?></h3>
                <p>Total Results</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-grid">
            <a href="add_student.php" class="dashboard-card">
                <i class="fas fa-user-plus"></i>
                <h3>Add Student</h3>
                <p>Register new student</p>
            </a>
            <a href="manage_users.php" class="dashboard-card">
                <i class="fas fa-users-cog"></i>
                <h3>Manage Users</h3>
                <p>Add/Edit teachers & admins</p>
            </a>
            <a href="manage_subjects.php" class="dashboard-card">
                <i class="fas fa-book-open"></i>
                <h3>Manage Subjects</h3>
                <p>Add/Edit subjects</p>
            </a>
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
            <a href="reports.php" class="dashboard-card">
                <i class="fas fa-file-pdf"></i>
                <h3>Reports</h3>
                <p>Generate reports</p>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-history"></i> Recent Activity</h2>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($activity = mysqli_fetch_assoc($activities)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($activity['username']); ?></td>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($activity['new_value'] ?? '-'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>