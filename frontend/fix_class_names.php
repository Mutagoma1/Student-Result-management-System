<?php
include "../backend/config.php";
verify_session();
check_role(['admin']); // Only admin can fix class names

// Handle class name update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_student_class') {
        $student_id = intval($_POST['student_id']);
        $new_class = sanitize_input($_POST['new_class']);
        
        $sql = "UPDATE students SET class = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $new_class, $student_id);
        
        if (mysqli_stmt_execute($stmt)) {
            log_activity($_SESSION['user_id'], $_SESSION['username'], 'Fixed student class name', 'students', $student_id, null, $new_class);
            $_SESSION['success'] = "Student class updated successfully!";
        } else {
            $_SESSION['error'] = "Error updating student class!";
        }
        mysqli_stmt_close($stmt);
        header("Location: fix_class_names.php");
        exit();
    }
    
    if ($_POST['action'] === 'update_subject_class') {
        $subject_id = intval($_POST['subject_id']);
        $new_class = sanitize_input($_POST['new_class']);
        
        $sql = "UPDATE subjects SET class = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $new_class, $subject_id);
        
        if (mysqli_stmt_execute($stmt)) {
            log_activity($_SESSION['user_id'], $_SESSION['username'], 'Fixed subject class name', 'subjects', $subject_id, null, $new_class);
            $_SESSION['success'] = "Subject class updated successfully!";
        } else {
            $_SESSION['error'] = "Error updating subject class!";
        }
        mysqli_stmt_close($stmt);
        header("Location: fix_class_names.php");
        exit();
    }
    
    if ($_POST['action'] === 'bulk_standardize') {
        $standard_mapping = json_decode($_POST['mapping'], true);
        $updated_students = 0;
        $updated_subjects = 0;
        
        foreach ($standard_mapping as $old_class => $new_class) {
            // Update students
            $sql = "UPDATE students SET class = ? WHERE LOWER(TRIM(class)) = LOWER(TRIM(?))";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ss", $new_class, $old_class);
            mysqli_stmt_execute($stmt);
            $updated_students += mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            
            // Update subjects
            $sql = "UPDATE subjects SET class = ? WHERE LOWER(TRIM(class)) = LOWER(TRIM(?))";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ss", $new_class, $old_class);
            mysqli_stmt_execute($stmt);
            $updated_subjects += mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
        }
        
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'Bulk standardized class names', 'students', null, null, "Students: $updated_students, Subjects: $updated_subjects");
        $_SESSION['success'] = "Standardized $updated_students students and $updated_subjects subjects!";
        header("Location: fix_class_names.php");
        exit();
    }
}

// Get all unique class names from students
$students_classes_sql = "SELECT DISTINCT TRIM(class) as class, COUNT(*) as count FROM students GROUP BY TRIM(class) ORDER BY class";
$students_classes = mysqli_query($conn, $students_classes_sql);

// Get all unique class names from subjects
$subjects_classes_sql = "SELECT DISTINCT TRIM(class) as class, COUNT(*) as count FROM subjects GROUP BY TRIM(class) ORDER BY class";
$subjects_classes = mysqli_query($conn, $subjects_classes_sql);

// Get mismatches
$mismatches_sql = "
    SELECT s.id, s.student_name, s.roll_no, s.class as student_class, 
           (SELECT COUNT(*) FROM subjects sub WHERE LOWER(TRIM(sub.class)) = LOWER(TRIM(s.class)) AND sub.is_active = 1) as subject_count
    FROM students s
    WHERE s.is_active = 1
    HAVING subject_count = 0
    ORDER BY s.class, s.roll_no
";
$mismatches = mysqli_query($conn, $mismatches_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Class Names - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .class-comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        .class-list {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .class-item {
            padding: 0.75rem;
            margin: 0.5rem 0;
            background: #f9fafb;
            border-left: 4px solid var(--primary);
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .class-item.warning {
            border-left-color: var(--warning);
            background: #fff3cd;
        }
        .class-item.error {
            border-left-color: var(--danger);
            background: #fee2e2;
        }
        .standardization-form {
            background: var(--light);
            padding: 2rem;
            border-radius: 8px;
            margin: 2rem 0;
        }
        .mapping-row {
            display: grid;
            grid-template-columns: 1fr auto 1fr auto;
            gap: 1rem;
            align-items: center;
            margin: 1rem 0;
            padding: 1rem;
            background: white;
            border-radius: 8px;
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
                <li><a href="fix_class_names.php" style="color: var(--primary);"><i class="fas fa-wrench"></i> Fix Classes</a></li>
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
                <h2><i class="fas fa-wrench"></i> Class Name Standardization Tool</h2>
                <p style="color: var(--gray); margin-top: 0.5rem;">
                    Fix class name mismatches between students and subjects
                </p>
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

            <!-- Class Comparison -->
            <div class="class-comparison">
                <div class="class-list">
                    <h3><i class="fas fa-user-graduate"></i> Student Classes</h3>
                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                        Classes found in students table
                    </p>
                    <?php 
                    mysqli_data_seek($students_classes, 0);
                    while($class = mysqli_fetch_assoc($students_classes)): 
                        // Check if this class has subjects
                        $check_sql = "SELECT COUNT(*) as count FROM subjects WHERE LOWER(TRIM(class)) = LOWER(TRIM(?)) AND is_active = 1";
                        $check_stmt = mysqli_prepare($conn, $check_sql);
                        mysqli_stmt_bind_param($check_stmt, "s", $class['class']);
                        mysqli_stmt_execute($check_stmt);
                        $has_subjects = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt))['count'] > 0;
                        mysqli_stmt_close($check_stmt);
                        
                        $item_class = $has_subjects ? '' : 'error';
                    ?>
                    <div class="class-item <?php echo $item_class; ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($class['class']); ?></strong>
                            <br>
                            <small><?php echo $class['count']; ?> students</small>
                        </div>
                        <?php if(!$has_subjects): ?>
                        <span class="badge badge-danger">No Subjects</span>
                        <?php else: ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> OK</span>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>

                <div class="class-list">
                    <h3><i class="fas fa-book"></i> Subject Classes</h3>
                    <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                        Classes found in subjects table
                    </p>
                    <?php 
                    mysqli_data_seek($subjects_classes, 0);
                    while($class = mysqli_fetch_assoc($subjects_classes)): 
                        // Check if this class has students
                        $check_sql = "SELECT COUNT(*) as count FROM students WHERE LOWER(TRIM(class)) = LOWER(TRIM(?)) AND is_active = 1";
                        $check_stmt = mysqli_prepare($conn, $check_sql);
                        mysqli_stmt_bind_param($check_stmt, "s", $class['class']);
                        mysqli_stmt_execute($check_stmt);
                        $has_students = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt))['count'] > 0;
                        mysqli_stmt_close($check_stmt);
                        
                        $item_class = $has_students ? '' : 'warning';
                    ?>
                    <div class="class-item <?php echo $item_class; ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($class['class']); ?></strong>
                            <br>
                            <small><?php echo $class['count']; ?> subjects</small>
                        </div>
                        <?php if(!$has_students): ?>
                        <span class="badge badge-warning">No Students</span>
                        <?php else: ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> OK</span>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Students Without Subjects -->
            <?php if(mysqli_num_rows($mismatches) > 0): ?>
            <div class="card" style="background: #fee2e2; border: 2px solid var(--danger);">
                <h3 style="color: var(--danger); margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Students Without Matching Subjects (<?php echo mysqli_num_rows($mismatches); ?>)
                </h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Roll No</th>
                                <th>Student Name</th>
                                <th>Current Class</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($mismatch = mysqli_fetch_assoc($mismatches)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mismatch['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($mismatch['student_name']); ?></td>
                                <td><strong><?php echo htmlspecialchars($mismatch['student_class']); ?></strong></td>
                                <td>
                                    <button onclick="fixStudentClass(<?php echo $mismatch['id']; ?>, '<?php echo htmlspecialchars($mismatch['student_class'], ENT_QUOTES); ?>')" 
                                            class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> Fix
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <strong>All students have matching subjects!</strong> No mismatches found.
            </div>
            <?php endif; ?>

            <!-- Bulk Standardization -->
            <div class="standardization-form">
                <h3><i class="fas fa-magic"></i> Quick Standardization</h3>
                <p style="color: var(--gray); margin-bottom: 1.5rem;">
                    Standardize all class names to a common format. This will update both students and subjects tables.
                </p>
                
                <div id="mappingContainer"></div>
                
                <button onclick="addMapping()" class="btn btn-secondary btn-sm" style="margin: 1rem 0;">
                    <i class="fas fa-plus"></i> Add Mapping
                </button>
                
                <div style="margin-top: 1.5rem;">
                    <button onclick="applyStandardization()" class="btn btn-primary">
                        <i class="fas fa-check"></i> Apply Standardization
                    </button>
                    <button onclick="loadCommonMappings()" class="btn btn-secondary">
                        <i class="fas fa-lightbulb"></i> Load Common Mappings
                    </button>
                </div>
            </div>

            <div style="text-align: center; margin-top: 2rem;">
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Edit Student Class Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Fix Student Class Name</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form action="fix_class_names.php" method="POST">
                <input type="hidden" name="action" value="update_student_class">
                <input type="hidden" id="edit_student_id" name="student_id">
                
                <div class="form-group">
                    <label>Current Class Name</label>
                    <input type="text" id="current_class" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label>New Class Name *</label>
                    <select id="new_class" name="new_class" class="form-control" required>
                        <option value="">-- Select Correct Class --</option>
                        <?php
                        mysqli_data_seek($subjects_classes, 0);
                        while($class = mysqli_fetch_assoc($subjects_classes)):
                        ?>
                        <option value="<?php echo htmlspecialchars($class['class']); ?>">
                            <?php echo htmlspecialchars($class['class']); ?> (<?php echo $class['count']; ?> subjects)
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <small style="color: var(--gray);">Or type a custom class name</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary" style="flex: 1;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let mappingCount = 0;

        function fixStudentClass(studentId, currentClass) {
            document.getElementById('edit_student_id').value = studentId;
            document.getElementById('current_class').value = currentClass;
            document.getElementById('editModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        function addMapping(oldClass = '', newClass = '') {
            const container = document.getElementById('mappingContainer');
            const id = mappingCount++;
            
            const div = document.createElement('div');
            div.className = 'mapping-row';
            div.id = `mapping-${id}`;
            div.innerHTML = `
                <input type="text" class="form-control" placeholder="Old class name" 
                       id="old-${id}" value="${oldClass}">
                <i class="fas fa-arrow-right" style="color: var(--primary); font-size: 1.5rem;"></i>
                <input type="text" class="form-control" placeholder="New class name" 
                       id="new-${id}" value="${newClass}">
                <button type="button" onclick="removeMapping(${id})" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            container.appendChild(div);
        }

        function removeMapping(id) {
            document.getElementById(`mapping-${id}`).remove();
        }

        function loadCommonMappings() {
            // Clear existing mappings
            document.getElementById('mappingContainer').innerHTML = '';
            mappingCount = 0;
            
            // Add common standardization patterns
            addMapping('grade 10', 'Grade 10');
            addMapping('Grade10', 'Grade 10');
            addMapping('class 10', 'Grade 10');
            addMapping('10th', 'Grade 10');
            addMapping('s3', 'S3');
            addMapping('S 3', 'S3');
            addMapping('senior 3', 'S3');
        }

        function applyStandardization() {
            const mappings = {};
            let hasMapping = false;
            
            // Collect all mappings
            for (let i = 0; i < mappingCount; i++) {
                const oldInput = document.getElementById(`old-${i}`);
                const newInput = document.getElementById(`new-${i}`);
                
                if (oldInput && newInput) {
                    const oldClass = oldInput.value.trim();
                    const newClass = newInput.value.trim();
                    
                    if (oldClass && newClass) {
                        mappings[oldClass] = newClass;
                        hasMapping = true;
                    }
                }
            }
            
            if (!hasMapping) {
                alert('Please add at least one mapping!');
                return;
            }
            
            if (confirm(`This will standardize class names for all matching students and subjects. Continue?`)) {
                // Create hidden form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'fix_class_names.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'bulk_standardize';
                
                const mappingInput = document.createElement('input');
                mappingInput.type = 'hidden';
                mappingInput.name = 'mapping';
                mappingInput.value = JSON.stringify(mappings);
                
                form.appendChild(actionInput);
                form.appendChild(mappingInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>