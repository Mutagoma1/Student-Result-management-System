<?php
include "../backend/config.php";
verify_session();

$roll_no = sanitize_input($_GET['roll_no'] ?? '');
$exam_type = sanitize_input($_GET['exam_type'] ?? '');

// Get student info
$student_sql = "SELECT * FROM students WHERE roll_no = ?";
$stmt = mysqli_prepare($conn, $student_sql);
mysqli_stmt_bind_param($stmt, "s", $roll_no);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Get result summary
$result_sql = "SELECT * FROM results WHERE roll_no = ? AND exam_type = ?";
$stmt = mysqli_prepare($conn, $result_sql);
mysqli_stmt_bind_param($stmt, "ss", $roll_no, $exam_type);
mysqli_stmt_execute($stmt);
$result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Get detailed marks
$marks_sql = "SELECT m.*, s.subject_name, s.subject_code, s.max_marks, s.pass_marks 
              FROM marks m 
              JOIN subjects s ON m.subject_id = s.id 
              WHERE m.roll_no = ? AND m.exam_type = ?
              ORDER BY s.subject_name";
$stmt = mysqli_prepare($conn, $marks_sql);
mysqli_stmt_bind_param($stmt, "ss", $roll_no, $exam_type);
mysqli_stmt_execute($stmt);
$marks = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - <?php echo htmlspecialchars($student['student_name']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
            background: white;
        }
        .report-card {
            max-width: 800px;
            margin: 0 auto;
            border: 3px solid #2563eb;
            padding: 30px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #2563eb;
            margin-bottom: 10px;
        }
        .student-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
        }
        .info-row {
            display: flex;
        }
        .info-label {
            font-weight: bold;
            min-width: 120px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            border: 1px solid #e5e7eb;
            padding: 12px;
            text-align: left;
        }
        th {
            background: #2563eb;
            color: white;
        }
        tr:nth-child(even) {
            background: #f9fafb;
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .summary-box {
            text-align: center;
            padding: 15px;
            border: 2px solid #2563eb;
            border-radius: 8px;
        }
        .summary-box h3 {
            font-size: 24px;
            color: #2563eb;
        }
        .summary-box p {
            color: #6b7280;
            font-size: 14px;
        }
        .remarks {
            padding: 15px;
            background: #f9fafb;
            border-left: 4px solid #2563eb;
            margin-bottom: 30px;
        }
        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        .signature {
            text-align: center;
        }
        .signature-line {
            width: 150px;
            border-top: 2px solid #000;
            margin-top: 50px;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print Report Card
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>

    <div class="report-card">
        <div class="header">
            <h1>STUDENT RESULT MANAGEMENT SYSTEM</h1>
            <h2>REPORT CARD</h2>
            <p style="margin-top: 10px; color: #6b7280;">
                <?php echo ucfirst($exam_type); ?> Examination - <?php echo date('Y'); ?>
            </p>
        </div>

        <div class="student-info">
            <div class="info-row">
                <span class="info-label">Student Name:</span>
                <span><?php echo htmlspecialchars($student['student_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Roll Number:</span>
                <span><?php echo htmlspecialchars($student['roll_no']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Class:</span>
                <span><?php echo htmlspecialchars($student['class']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Stream:</span>
                <span><?php echo htmlspecialchars($student['stream']); ?></span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Max Marks</th>
                    <th>Marks Obtained</th>
                    <th>Status</th>
                    <th>Comments</th>
                </tr>
            </thead>
            <tbody>
                <?php while($mark = mysqli_fetch_assoc($marks)): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($mark['subject_name']); ?></strong></td>
                    <td><?php echo $mark['max_marks']; ?></td>
                    <td><?php echo $mark['marks_obtained']; ?></td>
                    <td>
                        <?php if($mark['marks_obtained'] >= $mark['pass_marks']): ?>
                            <span style="color: #10b981; font-weight: bold;">PASS</span>
                        <?php else: ?>
                            <span style="color: #ef4444; font-weight: bold;">FAIL</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($mark['teacher_comment'] ?? '-'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-box">
                <h3><?php echo $result['total_marks']; ?></h3>
                <p>Total Marks</p>
            </div>
            <div class="summary-box">
                <h3><?php echo $result['marks_obtained']; ?></h3>
                <p>Marks Obtained</p>
            </div>
            <div class="summary-box">
                <h3><?php echo number_format($result['percentage'], 2); ?>%</h3>
                <p>Percentage</p>
            </div>
            <div class="summary-box">
                <h3><?php echo $result['grade']; ?></h3>
                <p>Grade</p>
            </div>
        </div>

        <?php if($result['teacher_remarks']): ?>
        <div class="remarks">
            <h3 style="margin-bottom: 10px;">Teacher's Remarks:</h3>
            <p><?php echo htmlspecialchars($result['teacher_remarks']); ?></p>
        </div>
        <?php endif; ?>

        <div style="text-align: center; padding: 20px; background: <?php echo $result['status'] === 'pass' ? '#d1fae5' : '#fee2e2'; ?>; border-radius: 8px; margin-bottom: 30px;">
            <h2 style="color: <?php echo $result['status'] === 'pass' ? '#065f46' : '#991b1b'; ?>;">
                Result: <?php echo strtoupper($result['status']); ?>
            </h2>
        </div>

        <div class="footer">
            <div class="signature">
                <div class="signature-line"></div>
                <p>Teacher's Signature</p>
            </div>
            <div class="signature">
                <div class="signature-line"></div>
                <p>Principal's Signature</p>
            </div>
            <div class="signature">
                <div class="signature-line"></div>
                <p>Date: <?php echo date('d/m/Y'); ?></p>
            </div>
        </div>
    </div>
</body>
</html>