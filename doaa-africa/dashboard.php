<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed");
}

/* ---------------------------
   Get current student's major
---------------------------- */
$student_id = isset($_SESSION['student_id']) ? $conn->real_escape_string($_SESSION['student_id']) : '';

$specialization_id = 0;
if ($student_id !== '') {
  // NOTE: PK column is student_id (not id)
  $q_spec = $conn->query("SELECT specialization_id FROM students WHERE student_id = '{$student_id}'");
  if ($q_spec && $q_spec->num_rows > 0) {
    $specialization_id = (int)$q_spec->fetch_assoc()['specialization_id'];
  }
}

/* ----------------------------------------------
   Counts filtered for THIS student (by major)
   - subjects  -> subjects.specialization_id
   - lectures  -> lec.specialization_id   (direct from your table)
------------------------------------------------ */
$subjects = 0;
$lectures = 0;

if ($specialization_id > 0) {
  // Total subjects for student's specialization
  $q_subjects = $conn->query("
    SELECT COUNT(*) AS total
    FROM subjects
    WHERE specialization_id = {$specialization_id}
  ");
  if ($q_subjects && $q_subjects->num_rows > 0) {
    $subjects = (int)$q_subjects->fetch_assoc()['total'];
  }

  // Total lectures for student's specialization (direct)
  $q_lectures = $conn->query("
    SELECT COUNT(*) AS total
    FROM lec
    WHERE specialization_id = {$specialization_id}
  ");
  if ($q_lectures && $q_lectures->num_rows > 0) {
    $lectures = (int)$q_lectures->fetch_assoc()['total'];
  }
}

/* ----------------------------------------------
   Average grade (تركناه كما هو)
------------------------------------------------ */
$avg = null;
$q_avg = $conn->query("SELECT AVG(grade) AS avg FROM results");
if ($q_avg && $q_avg->num_rows > 0) {
  $avg = $q_avg->fetch_assoc()['avg'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - International University of Africa</title>
  <style>
    body {
      margin: 0;
      background-color: #0d1b2a;
      font-family: Arial, sans-serif;
      color: white;
    }
    .main { margin-left: 240px; padding: 40px; }
    .university-header { display: flex; align-items: center; gap: 20px; margin-bottom: 40px; }
    .university-header img { width: 100px; height: 100px; border-radius: 10px; border: 2px solid #415a77; }
    .university-info h1 { margin: 0; font-size: 28px; color: #a8dadc; }
    .university-info p { margin: 10px 0 0; color: #f1faee; }
    .cards { display: flex; gap: 30px; flex-wrap: wrap; }
    .card {
      background-color: #1b263b; padding: 30px; border-radius: 10px;
      width: 220px; text-align: center; box-shadow: 0 0 10px rgba(0,0,0,0.2);
    }
    .card h2 { font-size: 32px; margin: 0; color: #90be6d; }
    .card p { margin-top: 10px; color: #ccc; }
    .warn { background:#243447; padding:12px 16px; border-radius:8px; margin-bottom:16px; color:#ffd166; }
  </style>
</head>
<body>

  <?php include("sidebar.php"); ?>

  <div class="main">

    <?php if ($student_id === '' || $specialization_id === 0): ?>
      <div class="warn">
        ⚠️ Missing student session or specialization. Make sure <code>$_SESSION['student_id']</code> is set
        and this student has a valid <code>specialization_id</code> in the <code>students</code> table.
      </div>
    <?php endif; ?>

    <div class="university-header">
      <img src="logo.jpeg" alt="University Logo">
      <div class="university-info">
        <h1>International University of Africa</h1>
        <p>International University of Africa is committed to excellence in education, providing high-quality learning experiences and fostering innovation among students across the continent.</p>
      </div>
    </div>

    <div class="cards">
      <div class="card">
        <h2><?= $subjects ?></h2>
        <p>Total Subjects</p>
      </div>
      <div class="card">
        <h2><?= $lectures ?></h2>
        <p>Total Lectures</p>
      </div>
      <!-- Removed Exams card as requested -->
      <div class="card">
        <h2><?= $avg !== null ? number_format($avg, 2) : 'N/A' ?></h2>
        <p>Average Grade</p>
      </div>
    </div>

  </div>
</body>
</html>
