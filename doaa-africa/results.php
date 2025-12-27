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

$student_id = $_SESSION["student_id"] ?? null;
$results_by_semester = [1 => [], 2 => [], 3 => []];

if ($student_id) {
  $sql = "SELECT r.semester, s.subject_name, r.grade, r.status 
          FROM results r 
          JOIN subject s ON r.subject_id = s.subject_id 
          WHERE r.student_id = ?
          ORDER BY r.semester, s.subject_name";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $student_id);
  $stmt->execute();
  $result = $stmt->get_result();

  while ($row = $result->fetch_assoc()) {
    $semester = $row["semester"];
    $results_by_semester[$semester][] = $row;
  }
} else {
  header("Location: login.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Results - International University of Africa</title>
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

    .tabs {
      margin-bottom: 20px;
    }

    .tabs button {
      padding: 10px 16px;
      margin-right: 8px;
      background-color: #415a77;
      border: none;
      border-radius: 6px;
      color: white;
      cursor: pointer;
    }

    .tabs button:hover {
      background-color: #778da9;
    }

    .active-tab {
      background-color: #90be6d !important;
    }

    .results-table {
      width: 100%;
      background-color: #1b263b;
      border-collapse: collapse;
      border-radius: 10px;
      overflow: hidden;
    }

    .results-table th, .results-table td {
      padding: 12px;
      text-align: center;
      border-bottom: 1px solid #415a77;
    }

    .results-table th {
      background-color: #415a77;
    }

    .eval-link {
      display: inline-block;
      margin-top: 15px;
      color: #a8dadc;
      text-decoration: underline;
      cursor: pointer;
    }
  </style>
  <script>
    function switchSemester(sem) {
      document.querySelectorAll(".semester").forEach(s => s.style.display = "none");
      document.getElementById(sem).style.display = "block";
      document.querySelectorAll(".tabs button").forEach(btn => btn.classList.remove("active-tab"));
      document.getElementById("btn-" + sem).classList.add("active-tab");
    }
  </script>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="main">
  <h1>Results</h1>

  <div class="tabs">
    <button id="btn-semester1" class="active-tab" onclick="switchSemester('semester1')">Semester 1</button>
    <button id="btn-semester2" onclick="switchSemester('semester2')">Semester 2</button>
    <button id="btn-semester3" onclick="switchSemester('semester3')">Semester 3</button>
  </div>

  <?php for ($sem = 1; $sem <= 3; $sem++): ?>
    <div id="semester<?= $sem ?>" class="semester" style="<?= $sem == 1 ? '' : 'display:none;' ?>">
      <table class="results-table">
        <thead>
          <tr>
            <th>Subject</th>
            <th>Grade</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($results_by_semester[$sem]) == 0): ?>
            <tr><td colspan="3">No results for this semester.</td></tr>
          <?php else: ?>
            <?php foreach ($results_by_semester[$sem] as $res): ?>
              <tr>
                <td><?= $res['subject_name'] ?></td>
                <td><?= is_numeric($res['grade']) ? $res['grade'] : 'N/A' ?></td>
                <td><?= $res['status'] ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>

    </div>
  <?php endfor; ?>
</div>

</body>
</html>
