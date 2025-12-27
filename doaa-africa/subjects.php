<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$db = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Get student's specialization
$student_id = $_SESSION['student_id'] ?? null;
$specialization_id = null;

if ($student_id) {
  $stmt = $conn->prepare("SELECT specialization_id FROM students WHERE student_id = ?");
  $stmt->bind_param("i", $student_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($row = $result->fetch_assoc()) {
    $specialization_id = $row["specialization_id"];
  }
}

// Get subjects for the student's specialization
$sql = "SELECT subject_id, subject_name, code, hours, lecturer FROM subjects WHERE specialization_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $specialization_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Subjects</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #0d1b2a;
      color: white;
    }

    .main {
      margin-left: 240px;
      padding: 40px;
    }

    h1 {
      margin-bottom: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background-color: #1b263b;
      border-radius: 10px;
      overflow: hidden;
    }

    th, td {
      padding: 10px;
      text-align: center;
      border-bottom: 1px solid #415a77;
    }

    th {
      background-color: #415a77;
    }

    tr:hover {
      background-color: #2b3a55;
    }

    a.btn-view {
      padding: 6px 12px;
      background-color: #00b4d8;
      color: white;
      text-decoration: none;
      border-radius: 5px;
    }

    a.btn-view:hover {
      background-color: #0077b6;
    }
  </style>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="main">
  <h1>My Subjects</h1>

  <?php if ($result && $result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Subject Name</th>
          <th>Code</th>
          <th>Hours</th>
          <th>Lecturer</th>
          <th>View</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['subject_name']) ?></td>
            <td><?= htmlspecialchars($row['code']) ?></td>
            <td><?= htmlspecialchars($row['hours']) ?></td>
            <td><?= htmlspecialchars($row['lecturer']) ?></td>
            <td>
              <a href="attendance.php?subject_id=<?= $row['subject_id'] ?>" class="btn-view">View</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No subjects found for your specialization.</p>
  <?php endif; ?>
</div>

</body>
</html>
