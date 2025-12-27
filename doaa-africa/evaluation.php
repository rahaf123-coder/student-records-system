
<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$db = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed");
}

$evaluation = null;
$student_id = $_SESSION["student_id"] ?? null;

if ($student_id) {
  $sql = "SELECT average, level, description FROM evaluations WHERE student_id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $student_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $evaluation = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Evaluation - International University of Africa</title>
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

    .chart-container {
      display: flex;
      align-items: center;
      gap: 40px;
    }

    .chart-container img {
      width: 180px;
      height: 180px;
    }

    .evaluation-info {
      font-size: 18px;
    }

    .evaluation-info p {
      margin: 10px 0;
    }

    .grade-box {
      font-size: 22px;
      color: #90be6d;
      font-weight: bold;
    }

    .no-data {
      color: #f28482;
      font-weight: bold;
      font-size: 18px;
      margin-top: 20px;
    }
  </style>
</head>
<body>

  <?php include("sidebar.php"); ?>

  <div class="main">
    <h1>Academic Evaluation</h1>

    <?php if ($evaluation): ?>
      <div class="chart-container">
        <img src="https://upload.wikimedia.org/wikipedia/commons/3/35/Pie_chart_example.svg" alt="Evaluation Chart">
        <div class="evaluation-info">
          <p>General Average: <span class="grade-box"><?= $evaluation['average'] ?>%</span></p>
          <p>Level: <b><?= $evaluation['level'] ?></b></p>
          <p>Description: <?= $evaluation['description'] ?></p>
        </div>
      </div>
    <?php else: ?>
      <div class="no-data">❌ No evaluation data found for your account.</div>
    <?php endif; ?>
  </div>

</body>
</html>

