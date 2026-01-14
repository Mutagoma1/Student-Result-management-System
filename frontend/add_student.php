<?php
include "../backend/config.php";
verify_session();
check_role(['admin']);

// Get all available classes from subjects
$classes_sql = "SELECT DISTINCT TRIM(class) as class FROM subjects WHERE is_active = 1 ORDER BY class";
$available_classes = mysqli_query($conn, $classes_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - SRMS</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .class-warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            display: none;
        }
        .class-warning.show {
            display: block;
        }
        .class-datalist {
            position: relative;
        }
        .class-suggestions {
            position: absolute;
            background: white;
            border: 1px solid var(--border);
            border-radius: 4px;
            max-height: 200px;
            overflow-y: auto;
            width: 100%;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .class-suggestions.show {
            display: block;
        }
        .suggestion-item {
            padding: 0.75rem;
            cursor: pointer;
            border-bottom: 1px solid var(--border);
        }
        .suggestion-item:hover {
            background: var(--light);
        }
        .suggestion-item.no-match {
            background: #fee2e2;
            color: var(--danger);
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
                <li><a href="add_student.php" style="color: var(--primary);"><i class="fas fa-user-plus"></i> Add Student</a></li>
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
                <h2><i class="fas fa-user-plus"></i> Add New Student</h2>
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

            <!-- Class Warning -->
            <div id="classWarning" class="class-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Warning:</strong> No subjects found for class "<span id="warningClassName"></span>".
                The student can still be added, but you'll need to 
                <a href="manage_subjects.php" target="_blank">add subjects for this class</a> 
                before entering marks.
            </div>

            <form action="../backend/add_student.php" method="POST" id="studentForm">
                <h3 style="margin-bottom: 1rem; color: var(--primary);">
                    <i class="fas fa-info-circle"></i> Basic Information
                </h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Student Name *</label>
                        <input type="text" name="student_name" class="form-control" required 
                               placeholder="Enter full name">
                    </div>

                    <div class="form-group">
                        <label>Roll Number *</label>
                        <input type="text" name="roll_no" class="form-control" required 
                               placeholder="e.g., S001">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group class-datalist">
                        <label>Class *</label>
                        <input type="text" name="class" id="classInput" class="form-control" required 
                               placeholder="e.g., Grade 10" 
                               autocomplete="off"
                               onkeyup="checkClassAvailability()" 
                               onfocus="showSuggestions()"
                               onblur="hideSuggestions()">
                        <div id="classSuggestions" class="class-suggestions"></div>
                        <small style="color: var(--gray);">
                            <i class="fas fa-info-circle"></i> 
                            Choose from existing classes with subjects, or type a new class name
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Stream *</label>
                        <select name="stream" class="form-control" required>
                            <option value="">-- Select Stream --</option>
                            <option value="Science">Science</option>
                            <option value="Arts">Arts</option>
                            <option value="Commerce">Commerce</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" id="password" class="form-control" required 
                               placeholder="Login password for student"
                               minlength="6">
                        <small style="color: var(--gray);">Minimum 6 characters</small>
                    </div>
                </div>

                <h3 style="margin: 2rem 0 1rem 0; color: var(--primary);">
                    <i class="fas fa-address-card"></i> Contact Information
                </h3>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" 
                               placeholder="student@example.com">
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" class="form-control" 
                               placeholder="1234567890">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="2" 
                              placeholder="Student's address"></textarea>
                </div>

                <div class="form-group">
                    <label>Parent/Guardian Contact</label>
                    <input type="tel" name="parent_contact" class="form-control" 
                           placeholder="Parent's phone number">
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Student
                    </button>
                    <a href="admin_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Available classes from database
        const availableClasses = <?php 
            $classes_array = [];
            mysqli_data_seek($available_classes, 0);
            while($class = mysqli_fetch_assoc($available_classes)) {
                $classes_array[] = $class['class'];
            }
            echo json_encode($classes_array);
        ?>;

        // Generate random password option
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let password = '';
            for (let i = 0; i < 8; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return password;
        }

        // Add generate password button
        const passwordInput = document.querySelector('input[name="password"]');
        const generateBtn = document.createElement('button');
        generateBtn.type = 'button';
        generateBtn.className = 'btn btn-secondary btn-sm';
        generateBtn.innerHTML = '<i class="fas fa-key"></i> Generate';
        generateBtn.style.marginTop = '5px';
        generateBtn.onclick = function() {
            const pwd = generatePassword();
            passwordInput.value = pwd;
            passwordInput.type = 'text';
            alert('Generated password: ' + pwd + '\n\nPlease note this down!');
        };
        passwordInput.parentNode.appendChild(generateBtn);

        async function checkClassAvailability() {
            const classInput = document.getElementById('classInput');
            const className = classInput.value.trim();
            const warning = document.getElementById('classWarning');
            const warningClassName = document.getElementById('warningClassName');
            
            if (className.length < 2) {
                warning.classList.remove('show');
                return;
            }
            
            try {
                const response = await fetch(`../backend/get_subjects.php?class=${encodeURIComponent(className)}`);
                const subjects = await response.json();
                
                if (subjects.length === 0) {
                    warningClassName.textContent = className;
                    warning.classList.add('show');
                } else {
                    warning.classList.remove('show');
                }
            } catch (error) {
                console.error('Error checking class:', error);
            }
        }

        function showSuggestions() {
            const input = document.getElementById('classInput');
            const value = input.value.toLowerCase().trim();
            const suggestions = document.getElementById('classSuggestions');
            
            let html = '';
            
            if (availableClasses.length > 0) {
                html += '<div style="padding: 0.5rem; background: var(--light); font-weight: bold; font-size: 0.9rem;">Classes with subjects:</div>';
                
                const filtered = availableClasses.filter(c => 
                    c.toLowerCase().includes(value) || value === ''
                );
                
                if (filtered.length > 0) {
                    filtered.forEach(className => {
                        html += `<div class="suggestion-item" onmousedown="selectClass('${escapeHtml(className)}')">${escapeHtml(className)}</div>`;
                    });
                } else {
                    html += '<div class="suggestion-item no-match">No matching classes found</div>';
                }
            } else {
                html += '<div class="suggestion-item no-match">No classes with subjects yet</div>';
            }
            
            suggestions.innerHTML = html;
            suggestions.classList.add('show');
        }

        function hideSuggestions() {
            setTimeout(() => {
                document.getElementById('classSuggestions').classList.remove('show');
            }, 200);
        }

        function selectClass(className) {
            document.getElementById('classInput').value = className;
            checkClassAvailability();
            hideSuggestions();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Form validation
        document.getElementById('studentForm').addEventListener('submit', function(e) {
            const className = document.getElementById('classInput').value.trim();
            if (!className) {
                e.preventDefault();
                alert('Please enter a class name!');
                return false;
            }
        });
    </script>
</body>
</html>