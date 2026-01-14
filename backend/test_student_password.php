<?php
// Place this file in your backend folder as: backend/test_student_password.php
include "config.php";

// Test password for a specific student
$test_roll_no = 'S001'; // Change this to test different students
$test_password = 'student123'; // The password you're trying

echo "<h2>Password Debug Tool</h2>";
echo "<hr>";

// Get student from database
$sql = "SELECT id, student_name, roll_no, password FROM students WHERE roll_no = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $test_roll_no);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    echo "<h3>Student Found:</h3>";
    echo "Roll No: " . $row['roll_no'] . "<br>";
    echo "Name: " . $row['student_name'] . "<br>";
    echo "Password Hash Length: " . strlen($row['password']) . " characters<br>";
    echo "Password Hash: " . substr($row['password'], 0, 50) . "...<br>";
    echo "<hr>";
    
    // Test password verification
    echo "<h3>Testing Password Verification:</h3>";
    echo "Test Password: " . $test_password . "<br>";
    
    if (password_verify($test_password, $row['password'])) {
        echo "<strong style='color: green;'>✓ Password verification SUCCESSFUL!</strong><br>";
        echo "The password matches correctly.<br>";
    } else {
        echo "<strong style='color: red;'>✗ Password verification FAILED!</strong><br>";
        echo "The password does not match.<br>";
        echo "<hr>";
        
        // Try to fix it
        echo "<h3>Attempting to Fix:</h3>";
        $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
        
        $update_sql = "UPDATE students SET password = ? WHERE roll_no = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ss", $new_hash, $test_roll_no);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo "<strong style='color: green;'>✓ Password has been reset successfully!</strong><br>";
            echo "New hash: " . substr($new_hash, 0, 50) . "...<br>";
            echo "Try logging in again with: <strong>$test_roll_no / $test_password</strong><br>";
        } else {
            echo "<strong style='color: red;'>✗ Failed to update password!</strong><br>";
        }
        mysqli_stmt_close($update_stmt);
    }
    
} else {
    echo "<strong style='color: red;'>Student not found with Roll No: $test_roll_no</strong><br>";
}

mysqli_stmt_close($stmt);

echo "<hr>";
echo "<h3>Test New Student Creation:</h3>";
echo "<form method='POST'>";
echo "Roll No: <input type='text' name='test_roll' required><br><br>";
echo "Password: <input type='text' name='test_pass' required><br><br>";
echo "<button type='submit' name='create_test'>Create & Test</button>";
echo "</form>";

if (isset($_POST['create_test'])) {
    $test_roll = sanitize_input($_POST['test_roll']);
    $test_pass = $_POST['test_pass'];
    $hashed = password_hash($test_pass, PASSWORD_DEFAULT);
    
    echo "<hr>";
    echo "<h4>New Student Test:</h4>";
    echo "Roll: $test_roll<br>";
    echo "Plain Password: $test_pass<br>";
    echo "Hashed Password Length: " . strlen($hashed) . "<br>";
    echo "Hash: " . substr($hashed, 0, 50) . "...<br>";
    
    // Insert test
    $insert_sql = "INSERT INTO students (student_name, roll_no, password, class, stream) 
                   VALUES (?, ?, ?, 'Grade 10', 'Science')
                   ON DUPLICATE KEY UPDATE password = ?";
    $insert_stmt = mysqli_prepare($conn, $insert_sql);
    $name = "Test Student " . $test_roll;
    mysqli_stmt_bind_param($insert_stmt, "ssss", $name, $test_roll, $hashed, $hashed);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        echo "<strong style='color: green;'>✓ Test student created/updated!</strong><br>";
        
        // Immediately verify
        $verify_sql = "SELECT password FROM students WHERE roll_no = ?";
        $verify_stmt = mysqli_prepare($conn, $verify_sql);
        mysqli_stmt_bind_param($verify_stmt, "s", $test_roll);
        mysqli_stmt_execute($verify_stmt);
        $verify_result = mysqli_stmt_get_result($verify_stmt);
        $verify_row = mysqli_fetch_assoc($verify_result);
        
        if (password_verify($test_pass, $verify_row['password'])) {
            echo "<strong style='color: green;'>✓ Verification test PASSED!</strong><br>";
            echo "You can login with: <strong>$test_roll / $test_pass</strong><br>";
        } else {
            echo "<strong style='color: red;'>✗ Verification test FAILED!</strong><br>";
            echo "Database stored hash: " . substr($verify_row['password'], 0, 50) . "...<br>";
        }
        mysqli_stmt_close($verify_stmt);
    } else {
        echo "<strong style='color: red;'>✗ Failed to create test student!</strong><br>";
        echo "Error: " . mysqli_error($conn) . "<br>";
    }
    mysqli_stmt_close($insert_stmt);
}
?>

<style>
    body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
    h2 { color: #2563eb; }
    hr { margin: 20px 0; }
    form { background: #f0f0f0; padding: 15px; border-radius: 5px; }
    input { padding: 8px; margin: 5px 0; width: 300px; }
    button { padding: 10px 20px; background: #2563eb; color: white; border: none; cursor: pointer; border-radius: 5px; }
    button:hover { background: #1d4ed8; }
</style>