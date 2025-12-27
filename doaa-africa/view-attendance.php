<?php
session_start();
include 'config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Attendance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'sidebar-admin.php'; ?>

<div class="content">
    <h2>View Attendance</h2>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>Attendance ID</th>
                <th>Student ID</th>
                <th>Student Name</th>
                <th>Subject ID</th>
                <th>Subject Name</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php
        // جلب بيانات الحضور مع ربط subject_id
        $sql = "
            SELECT 
                a.attendance_id,
                st.student_id,
                st.name AS student_name,
                sub.subject_id,
                sub.subject_name,
                a.date,
                a.status
            FROM attendance a
            JOIN students st ON st.student_id = a.student_id
            JOIN subjects sub ON sub.subject_id = a.subject_id
            ORDER BY a.date DESC
        ";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>{$row['attendance_id']}</td>
                        <td>{$row['student_id']}</td>
                        <td>{$row['student_name']}</td>
                        <td>{$row['subject_id']}</td>
                        <td>{$row['subject_name']}</td>
                        <td>{$row['date']}</td>
                        <td>{$row['status']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='7'>No attendance records found.</td></tr>";
        }
        ?>
        </tbody>
    </table>
</div>

</body>
</html>
