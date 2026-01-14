<?php
include "../backend/config.php";
verify_session();
check_role(['admin', 'teacher']);

// Get all students
$students_sql = "SELECT * FROM students ORDER BY class, roll_no";
$students = mysqli_query($conn, $students_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student List - SRMS</title>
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
                <li><a href="manage_students_list.php" style="color: var(--primary);"><i class="fas fa-users"></i> Students</a></li>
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
                <h2><i class="fas fa-users"></i> Student Directory</h2>
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <a href="add_student.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Student
                    </a>
                <?php endif; ?>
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

            <!-- Search and Filter -->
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
                <select id="streamFilter" class="form-control" style="max-width: 200px;">
                    <option value="">All Streams</option>
                    <option value="Science">Science</option>
                    <option value="Arts">Arts</option>
                    <option value="Commerce">Commerce</option>
                </select>
                <select id="statusFilter" class="form-control" style="max-width: 200px;">
                    <option value="">All Status</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

            <div class="table-container">
                <table id="studentsTable">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th>Stream</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($students) > 0): ?>
                            <?php while($student = mysqli_fetch_assoc($students)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($student['roll_no']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td><?php echo htmlspecialchars($student['stream']); ?></td>
                                <td><?php echo htmlspecialchars($student['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                        <?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button onclick="viewStudent('<?php echo $student['roll_no']; ?>')" 
                                            class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <?php if($_SESSION['role'] === 'admin'): ?>
                                        <button onclick='editStudent(<?php echo json_encode($student); ?>)' 
                                                class="btn btn-secondary btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--gray);">
                                    <i class="fas fa-info-circle"></i> No students found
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
                <h3><i class="fas fa-chart-bar"></i> Student Statistics</h3>
            </div>
            <div class="stats-grid">
                <?php
                $total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE is_active = 1"))['count'];
                $science = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE stream = 'Science' AND is_active = 1"))['count'];
                $arts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE stream = 'Arts' AND is_active = 1"))['count'];
                $commerce = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE stream = 'Commerce' AND is_active = 1"))['count'];
                ?>
                <div class="stat-card">
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--secondary);">
                    <h3 style="color: var(--secondary);"><?php echo $science; ?></h3>
                    <p>Science Stream</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--warning);">
                    <h3 style="color: var(--warning);"><?php echo $arts; ?></h3>
                    <p>Arts Stream</p>
                </div>
                <div class="stat-card" style="border-left-color: var(--danger);">
                    <h3 style="color: var(--danger);"><?php echo $commerce; ?></h3>
                    <p>Commerce Stream</p>
                </div>
            </div>
        </div>
    </div>

    <!-- View Student Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Student Details</h2>
                <span class="close-modal" onclick="closeViewModal()">&times;</span>
            </div>
            <div id="studentDetails"></div>
        </div>
    </div>

    <!-- Edit Student Modal (Admin Only) -->
    <?php if($_SESSION['role'] === 'admin'): ?>
    <div id="editModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h2>Edit Student</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form id="editForm" action="../backend/edit_student.php" method="POST">
                <input type="hidden" id="edit_student_id" name="student_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Student Name *</label>
                        <input type="text" id="edit_student_name" name="student_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Roll Number *</label>
                        <input type="text" id="edit_roll_no" name="roll_no" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Class *</label>
                        <input type="text" id="edit_class" name="class" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Stream *</label>
                        <select id="edit_stream" name="stream" class="form-control" required>
                            <option value="Science">Science</option>
                            <option value="Arts">Arts</option>
                            <option value="Commerce">Commerce</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="edit_email" name="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" id="edit_phone" name="phone" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" id="edit_dob" name="date_of_birth" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Parent Contact</label>
                        <input type="tel" id="edit_parent_contact" name="parent_contact" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea id="edit_address" name="address" class="form-control" rows="2"></textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select id="edit_is_active" name="is_active" class="form-control">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary" style="flex: 1;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Filter functionality
        const searchInput = document.getElementById('searchInput');
        const classFilter = document.getElementById('classFilter');
        const streamFilter = document.getElementById('streamFilter');
        const statusFilter = document.getElementById('statusFilter');
        const table = document.getElementById('studentsTable');
        const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedClass = classFilter.value.toLowerCase();
            const selectedStream = streamFilter.value.toLowerCase();
            const selectedStatus = statusFilter.value;

            for (let row of rows) {
                const rollNo = row.cells[0]?.textContent.toLowerCase() || '';
                const name = row.cells[1]?.textContent.toLowerCase() || '';
                const rowClass = row.cells[2]?.textContent.toLowerCase() || '';
                const stream = row.cells[3]?.textContent.toLowerCase() || '';
                const status = row.cells[6]?.querySelector('.badge')?.textContent.toLowerCase() || '';

                const matchesSearch = rollNo.includes(searchTerm) || name.includes(searchTerm);
                const matchesClass = !selectedClass || rowClass.includes(selectedClass);
                const matchesStream = !selectedStream || stream.includes(selectedStream);
                const matchesStatus = !selectedStatus || 
                    (selectedStatus === '1' && status.includes('active')) ||
                    (selectedStatus === '0' && status.includes('inactive'));

                if (matchesSearch && matchesClass && matchesStream && matchesStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        searchInput.addEventListener('input', filterTable);
        classFilter.addEventListener('change', filterTable);
        streamFilter.addEventListener('change', filterTable);
        statusFilter.addEventListener('change', filterTable);

        async function viewStudent(rollNo) {
            const response = await fetch(`../backend/get_student_details.php?roll_no=${rollNo}`);
            const student = await response.json();
            
            document.getElementById('studentDetails').innerHTML = `
                <div class="form-row">
                    <div>
                        <p><strong>Roll Number:</strong> ${student.roll_no}</p>
                        <p><strong>Name:</strong> ${student.student_name}</p>
                        <p><strong>Class:</strong> ${student.class}</p>
                        <p><strong>Stream:</strong> ${student.stream}</p>
                    </div>
                    <div>
                        <p><strong>Email:</strong> ${student.email || 'N/A'}</p>
                        <p><strong>Phone:</strong> ${student.phone || 'N/A'}</p>
                        <p><strong>Date of Birth:</strong> ${student.date_of_birth || 'N/A'}</p>
                        <p><strong>Parent Contact:</strong> ${student.parent_contact || 'N/A'}</p>
                    </div>
                </div>
                <div style="margin-top: 1rem;">
                    <p><strong>Address:</strong> ${student.address || 'N/A'}</p>
                    <p><strong>Status:</strong> <span class="badge badge-${student.is_active === '1' ? 'success' : 'danger'}">${student.is_active === '1' ? 'Active' : 'Inactive'}</span></p>
                </div>
            `;
            
            document.getElementById('viewModal').classList.add('active');
        }

        function editStudent(student) {
            document.getElementById('edit_student_id').value = student.id;
            document.getElementById('edit_student_name').value = student.student_name;
            document.getElementById('edit_roll_no').value = student.roll_no;
            document.getElementById('edit_class').value = student.class;
            document.getElementById('edit_stream').value = student.stream;
            document.getElementById('edit_email').value = student.email || '';
            document.getElementById('edit_phone').value = student.phone || '';
            document.getElementById('edit_dob').value = student.date_of_birth || '';
            document.getElementById('edit_parent_contact').value = student.parent_contact || '';
            document.getElementById('edit_address').value = student.address || '';
            document.getElementById('edit_is_active').value = student.is_active;
            
            document.getElementById('editModal').classList.add('active');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const viewModal = document.getElementById('viewModal');
            const editModal = document.getElementById('editModal');
            if (event.target === viewModal) {
                closeViewModal();
            }
            if (event.target === editModal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>