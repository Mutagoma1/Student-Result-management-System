<?php
include "../backend/config.php";
verify_session();
// FIXED: Only admin can manage subjects
check_role(['admin']);

// Get all subjects
$subjects_sql = "SELECT * FROM subjects ORDER BY class, subject_name";
$subjects = mysqli_query($conn, $subjects_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="nav-container">
            <a href="admin_dashboard.php" class="nav-brand">
                <i class="fas fa-graduation-cap"></i> SRMS
            </a>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="manage_subjects.php" style="color: var(--primary);"><i class="fas fa-book"></i> Subjects</a></li>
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
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2><i class="fas fa-book"></i> Manage Subjects</h2>
                <button onclick="openAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Subject
                </button>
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

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Class</th>
                            <th>Max Marks</th>
                            <th>Pass Marks</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($subject = mysqli_fetch_assoc($subjects)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                            <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                            <td><?php echo htmlspecialchars($subject['class']); ?></td>
                            <td><?php echo $subject['max_marks']; ?></td>
                            <td><?php echo $subject['pass_marks']; ?></td>
                            <td>
                                <span class="badge badge-<?php echo $subject['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $subject['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <button onclick='editSubject(<?php echo json_encode($subject); ?>)' 
                                        class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button onclick="deleteSubject(<?php echo $subject['id']; ?>)" 
                                        class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="subjectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Subject</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form id="subjectForm" action="../backend/manage_subjects.php" method="POST">
                <input type="hidden" id="action" name="action" value="add">
                <input type="hidden" id="subject_id" name="subject_id">

                <div class="form-group">
                    <label>Subject Code *</label>
                    <input type="text" id="subject_code" name="subject_code" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Subject Name *</label>
                    <input type="text" id="subject_name" name="subject_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Class *</label>
                    <input type="text" id="class" name="class" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Max Marks *</label>
                        <input type="number" id="max_marks" name="max_marks" class="form-control" value="100" required>
                    </div>

                    <div class="form-group">
                        <label>Pass Marks *</label>
                        <input type="number" id="pass_marks" name="pass_marks" class="form-control" value="40" required>
                    </div>
                </div>

                <div class="form-group" id="statusGroup" style="display: none;">
                    <label>Status</label>
                    <select id="is_active" name="is_active" class="form-control">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Save
                    </button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary" style="flex: 1;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Subject';
            document.getElementById('action').value = 'add';
            document.getElementById('subjectForm').reset();
            document.getElementById('statusGroup').style.display = 'none';
            document.getElementById('subjectModal').classList.add('active');
        }

        function editSubject(subject) {
            document.getElementById('modalTitle').textContent = 'Edit Subject';
            document.getElementById('action').value = 'update';
            document.getElementById('subject_id').value = subject.id;
            document.getElementById('subject_code').value = subject.subject_code;
            document.getElementById('subject_name').value = subject.subject_name;
            document.getElementById('class').value = subject.class;
            document.getElementById('max_marks').value = subject.max_marks;
            document.getElementById('pass_marks').value = subject.pass_marks;
            document.getElementById('is_active').value = subject.is_active;
            document.getElementById('statusGroup').style.display = 'block';
            document.getElementById('subjectModal').classList.add('active');
        }

        function deleteSubject(id) {
            if(confirm('Are you sure you want to delete this subject? This will also delete all related marks.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '../backend/manage_subjects.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'subject_id';
                idInput.value = id;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        function closeModal() {
            document.getElementById('subjectModal').classList.remove('active');
        }

        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('subjectModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>