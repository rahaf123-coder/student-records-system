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

// ✅ Get student's specialization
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

// ✅ Get schedule for the student's specialization
$sql = "SELECT s.day, s.time_start, s.time_end, s.subject
        FROM study_schedule s
        JOIN subjects sub ON s.subject = sub.subject_name
        WHERE sub.specialization_id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $specialization_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Study Schedule</title>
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
  </style>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="main">
  <h1>My Study Schedule</h1>

  <?php if ($result && $result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Subject</th>
          <th>Day</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['subject']) ?></td>
            <td><?= htmlspecialchars($row['day']) ?></td>
            <td><?= htmlspecialchars($row['time_start']) . " - " . htmlspecialchars($row['time_end']) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No schedule found for your specialization.</p>
  <?php endif; ?>
</div>

</body>
</html>
