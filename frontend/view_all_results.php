<?php
include "../backend/config.php";
verify_session();
check_role(['admin', 'teacher']);

// Get all results with student information
$results_sql = "SELECT r.*, s.student_name, s.class, s.stream 
                FROM results r 
                JOIN students s ON r.roll_no = s.roll_no 
                ORDER BY r.created_at DESC";
$results = mysqli_query($conn, $results_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - SRMS</title>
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
                <li><a href="view_all_results.php" style="color: var(--primary);"><i class="fas fa-chart-bar"></i> Results</a></li>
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
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-line"></i> All Student Results</h2>
            </div>

            <!-- Filters -->
            <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <input type="text" id="searchInput" class="form-control" 
                       style="max-width: 300px;" 
                       placeholder="Search by name or roll number...">
                <select id="classFilter" class="form-control" style="max-width: 200px;">
                    <option value="">All Classes</option>
                    <?php
                    $classes = mysqli_query($conn, "SELECT DISTINCT class FROM students ORDER BY class");
                    while($class = mysqli_fetch_assoc($classes)) {
                        echo "<option value='{$class['class']}'>{$class['class']}</option>";
                    }
                    ?>
                </select>
                <select id="examFilter" class="form-control" style="max-width: 200px;">
                    <option value="">All Exam Types</option>
                    <option value="midterm">Midterm</option>
                    <option value="final">Final</option>
                    <option value="quiz">Quiz</option>
                    <option value="assignment">Assignment</option>
                </select>
                <select id="statusFilter" class="form-control" style="max-width: 200px;">
                    <option value="">All Status</option>
                    <option value="pass">Pass</option>
                    <option value="fail">Fail</option>
                </select>
            </div>

            <div class="table-container">
                <table id="resultsTable">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Stream</th>
                            <th>Exam Type</th>
                            <th>Total</th>
                            <th>Obtained</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($results) > 0): ?>
                            <?php while($result = mysqli_fetch_assoc($results)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($result['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($result['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($result['class']); ?></td>
                                <td><?php echo htmlspecialchars($result['stream']); ?></td>
                                <td><span class="badge badge-info"><?php echo ucfirst($result['exam_type']); ?></span></td>
                                <td><?php echo $result['total_marks']; ?></td>
                                <td><?php echo $result['marks_obtained']; ?></td>
                                <td><?php echo number_format($result['percentage'], 2); ?>%</td>
                                <td><strong><?php echo $result['grade']; ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo $result['status'] === 'pass' ? 'success' : 'danger'; ?>">
                                        <?php echo strtoupper($result['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_detailed_result.php?roll_no=<?php echo $result['roll_no']; ?>&exam_type=<?php echo $result['exam_type']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button onclick="printResult('<?php echo $result['roll_no']; ?>', '<?php echo $result['exam_type']; ?>')" 
                                            class="btn btn-secondary btn-sm">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" style="text-align: center; color: var(--gray);">
                                    <i class="fas fa-info-circle"></i> No results found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Statistics -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Statistics</h3>
            </div>
            <div class="stats-grid">
                <?php
                $pass_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM results WHERE status = 'pass'"))['count'];
                $fail_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM results WHERE status = 'fail'"))['count'];
                $total_results = $pass_count + $fail_count;
                $pass_rate = $total_results > 0 ? ($pass_count / $total_results) * 100 : 0;
                ?>
                <div class="stat-card">
                    <h3><?php echo $total_results; ?></h3>
                    <p>Total Results</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--secondary);">
                    <h3 style="color: var(--secondary);"><?php echo $pass_count; ?></h3>
                    <p>Passed</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--danger);">
                    <h3 style="color: var(--danger);"><?php echo $fail_count; ?></h3>
                    <p>Failed</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--warning);">
                    <h3 style="color: var(--warning);"><?php echo number_format($pass_rate, 1); ?>%</h3>
                    <p>Pass Rate</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function printResult(rollNo, examType) {
            window.open(`print_result.php?roll_no=${rollNo}&exam_type=${examType}`, '_blank');
        }

        // Filter functionality
        const searchInput = document.getElementById('searchInput');
        const classFilter = document.getElementById('classFilter');
        const examFilter = document.getElementById('examFilter');
        const statusFilter = document.getElementById('statusFilter');
        const table = document.getElementById('resultsTable');
        const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedClass = classFilter.value.toLowerCase();
            const selectedExam = examFilter.value.toLowerCase();
            const selectedStatus = statusFilter.value.toLowerCase();

            for (let row of rows) {
                const rollNo = row.cells[0]?.textContent.toLowerCase() || '';
                const name = row.cells[1]?.textContent.toLowerCase() || '';
                const rowClass = row.cells[2]?.textContent.toLowerCase() || '';
                const examType = row.cells[4]?.textContent.toLowerCase() || '';
                const status = row.cells[9]?.textContent.toLowerCase() || '';

                const matchesSearch = rollNo.includes(searchTerm) || name.includes(searchTerm);
                const matchesClass = !selectedClass || rowClass.includes(selectedClass);
                const matchesExam = !selectedExam || examType.includes(selectedExam);
                const matchesStatus = !selectedStatus || status.includes(selectedStatus);

                if (matchesSearch && matchesClass && matchesExam && matchesStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        searchInput.addEventListener('input', filterTable);
        classFilter.addEventListener('change', filterTable);
        examFilter.addEventListener('change', filterTable);
        statusFilter.addEventListener('change', filterTable);
    </script>
</body>
</html>