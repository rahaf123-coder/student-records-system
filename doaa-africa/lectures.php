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

// ✅ Get current student's specialization
$student_id = $_SESSION["student_id"] ?? null;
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

// ✅ Get lectures for this specialization
$sql = "SELECT lec.*, subjects.subject_name 
        FROM lec
        INNER JOIN subjects ON lec.subject_id = subjects.subject_id
        WHERE lec.specialization_id = ?
        ORDER BY lec.lecture_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $specialization_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Lectures - Africa International University</title>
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
      padding: 12px;
      text-align: center;
      border-bottom: 1px solid #415a77;
    }
    th {
      background-color: #415a77;
    }
    tr:hover {
      background-color: #2b3a55;
    }
    a.btn {
      color: white;
      background-color: #778da9;
      padding: 6px 12px;
      border-radius: 5px;
      text-decoration: none;
    }
    a.btn:hover {
      background-color: #a3b8d6;
    }
    .empty {
      margin-top: 20px;
      color: #f28482;
    }
  </style>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="main">
  <h1>All Lectures</h1>

  <?php if ($result && $result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Subject</th>
          <th>Title</th>
          <th>Date</th>
          <th>New?</th>
          <th>Document</th>
          <th>Audio</th>
          <th>Video</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['lecture_id'] ?></td>
            <td><?= htmlspecialchars($row['subject_name']) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= $row['lecture_date'] ?></td>
            <td><?= $row['is_new'] ? '✅' : '❌' ?></td>
            <td>
              <?= $row['doc_path'] ? "<a href='{$row['doc_path']}' class='btn' target='_blank'>Open</a>" : '-' ?>
            </td>
            <td>
              <?= $row['audio_path'] ? "<a href='{$row['audio_path']}' class='btn' target='_blank'>Listen</a>" : '-' ?>
            </td>
            <td>
              <?= $row['video_path'] ? "<a href='{$row['video_path']}' class='btn' target='_blank'>Watch</a>" : '-' ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <div class="empty">❌ No lectures found for your specialization.</div>
  <?php endif; ?>
</div>

</body>
</html>
