<?php
include "../backend/config.php";
verify_session();
check_role(['admin', 'teacher']);

// Get all active students
$students_sql = "SELECT roll_no, student_name, TRIM(class) as class FROM students WHERE is_active = 1 ORDER BY class, roll_no";
$students = mysqli_query($conn, $students_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Marks - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .debug-info {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            display: none;
        }
        .debug-info.show {
            display: block;
        }
        .no-subjects-warning {
            background: #f8d7da;
            border: 1px solid #f5c2c7;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1rem 0;
            color: #842029;
            display: none;
        }
        .no-subjects-warning.show {
            display: block;
        }
        .loading-indicator {
            text-align: center;
            padding: 2rem;
            display: none;
        }
        .loading-indicator.show {
            display: block;
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS
            </a>
            <ul class="nav-menu">
                <li><a href="<?php echo $_SESSION['role']; ?>_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="enter_marks.php" style="color: var(--primary);"><i class="fas fa-edit"></i> Enter Marks</a></li>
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
                <h2><i class="fas fa-edit"></i> Enter Student Marks</h2>
            </div>

            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Debug Toggle (Only visible to admin) -->
            <?php if($_SESSION['role'] === 'admin'): ?>
            <button onclick="toggleDebug()" class="btn btn-secondary btn-sm" style="margin-bottom: 1rem;">
                <i class="fas fa-bug"></i> Toggle Debug Info
            </button>
            <div id="debugInfo" class="debug-info">
                <h4><i class="fas fa-info-circle"></i> Debug Information</h4>
                <p><strong>Selected Class:</strong> <span id="debugClass">-</span></p>
                <p><strong>Subjects Found:</strong> <span id="debugSubjectCount">-</span></p>
                <p><strong>API Response:</strong> <pre id="debugResponse" style="background: #f5f5f5; padding: 0.5rem; border-radius: 4px; overflow-x: auto;">-</pre></p>
            </div>
            <?php endif; ?>

            <form id="marksForm" action="../backend/enter_marks.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Student *</label>
                        <select id="roll_no" name="roll_no" class="form-control" required onchange="loadSubjects()">
                            <option value="">-- Select Student --</option>
                            <?php while($student = mysqli_fetch_assoc($students)): ?>
                                <option value="<?php echo $student['roll_no']; ?>" 
                                        data-class="<?php echo htmlspecialchars($student['class']); ?>">
                                    <?php echo htmlspecialchars($student['roll_no'] . ' - ' . $student['student_name'] . ' (' . $student['class'] . ')'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Exam Type *</label>
                        <select id="exam_type" name="exam_type" class="form-control" required>
                            <option value="midterm">Mid-term Exam</option>
                            <option value="final">Final Exam</option>
                            <option value="quiz">Quiz</option>
                            <option value="assignment">Assignment</option>
                        </select>
                    </div>
                </div>

                <!-- Loading Indicator -->
                <div id="loadingIndicator" class="loading-indicator">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary);"></i>
                    <p>Loading subjects...</p>
                </div>

                <!-- No Subjects Warning -->
                <div id="noSubjectsWarning" class="no-subjects-warning">
                    <h4><i class="fas fa-exclamation-triangle"></i> No Subjects Found</h4>
                    <p>No subjects are available for this student's class: <strong id="warningClass"></strong></p>
                    <p>Possible reasons:</p>
                    <ul>
                        <li>No subjects have been added for this class yet</li>
                        <li>Class name mismatch between student and subjects</li>
                        <li>All subjects for this class are inactive</li>
                    </ul>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                    <p>
                        <a href="manage_subjects.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Subjects for This Class
                        </a>
                        <button type="button" onclick="showClassFix()" class="btn btn-secondary btn-sm">
                            <i class="fas fa-wrench"></i> Fix Class Names
                        </button>
                    </p>
                    <?php endif; ?>
                </div>

                <div id="subjectsContainer"></div>

                <div class="form-group">
                    <label>Teacher's Remarks (Optional)</label>
                    <textarea name="teacher_remarks" class="form-control" rows="3" 
                              placeholder="Overall feedback for the student..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                    <i class="fas fa-save"></i> Submit Marks
                </button>
                <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </form>
        </div>
    </div>

    <script>
        let debugMode = false;

        function toggleDebug() {
            debugMode = !debugMode;
            const debugInfo = document.getElementById('debugInfo');
            if (debugMode) {
                debugInfo.classList.add('show');
            } else {
                debugInfo.classList.remove('show');
            }
        }

        async function loadSubjects() {
            const rollNo = document.getElementById('roll_no').value;
            const selectedOption = document.getElementById('roll_no').options[document.getElementById('roll_no').selectedIndex];
            const studentClass = selectedOption.dataset.class;
            
            // Hide previous warnings
            document.getElementById('noSubjectsWarning').classList.remove('show');
            document.getElementById('subjectsContainer').innerHTML = '';
            document.getElementById('submitBtn').disabled = true;
            
            if (!rollNo) {
                return;
            }

            // Show loading indicator
            document.getElementById('loadingIndicator').classList.add('show');

            // Update debug info
            if (debugMode) {
                document.getElementById('debugClass').textContent = studentClass;
                document.getElementById('debugSubjectCount').textContent = 'Loading...';
            }

            try {
                // Fetch subjects for this class
                const response = await fetch(`../backend/get_subjects.php?class=${encodeURIComponent(studentClass)}`);
                const subjects = await response.json();

                // Hide loading indicator
                document.getElementById('loadingIndicator').classList.remove('show');

                // Update debug info
                if (debugMode) {
                    document.getElementById('debugSubjectCount').textContent = subjects.length;
                    document.getElementById('debugResponse').textContent = JSON.stringify(subjects, null, 2);
                }

                if (subjects.length === 0) {
                    // Show warning
                    document.getElementById('noSubjectsWarning').classList.add('show');
                    document.getElementById('warningClass').textContent = studentClass;
                    return;
                }

                // Build subjects table
                let html = '<div class="card" style="background: var(--light); margin-top: 1rem;">';
                html += '<h3 style="margin-bottom: 1rem;"><i class="fas fa-book"></i> Enter Marks for Each Subject</h3>';
                html += '<div class="table-container"><table><thead><tr>';
                html += '<th>Subject</th><th>Max Marks</th><th>Marks Obtained *</th><th>Comments</th>';
                html += '</tr></thead><tbody>';

                subjects.forEach(subject => {
                    html += `
                        <tr>
                            <td><strong>${escapeHtml(subject.subject_name)}</strong><br><small>${escapeHtml(subject.subject_code)}</small></td>
                            <td>${subject.max_marks}</td>
                            <td>
                                <input type="number" name="marks_${subject.id}" 
                                       min="0" max="${subject.max_marks}" 
                                       class="form-control" 
                                       placeholder="0-${subject.max_marks}" 
                                       required>
                            </td>
                            <td>
                                <input type="text" name="comment_${subject.id}" 
                                       class="form-control" 
                                       placeholder="Optional comment">
                            </td>
                        </tr>
                    `;
                });

                html += '</tbody></table></div></div>';
                document.getElementById('subjectsContainer').innerHTML = html;
                document.getElementById('submitBtn').disabled = false;

            } catch (error) {
                document.getElementById('loadingIndicator').classList.remove('show');
                console.error('Error loading subjects:', error);
                alert('Error loading subjects. Please try again.');
                
                if (debugMode) {
                    document.getElementById('debugResponse').textContent = 'Error: ' + error.message;
                }
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showClassFix() {
            if (confirm('This will open the Class Name Standardization tool. Continue?')) {
                window.open('fix_class_names.php', '_blank');
            }
        }
    </script>
</body>
</html>