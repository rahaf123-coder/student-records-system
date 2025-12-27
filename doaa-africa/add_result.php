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

// Get students
$students = [];
$res = $conn->query("SELECT student_id, name FROM students ORDER BY name");
while ($row = $res->fetch_assoc()) {
  $students[] = $row;
}

// Handle form submission
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $student_id = $_POST["student_id"] ?? '';
  $subject_id = $_POST["subject_id"] ?? '';
  $semester = $_POST["semester"] ?? '';
  $grade = $_POST["grade"] ?? '';
  $status = $_POST["status"] ?? '';

  if ($student_id && $subject_id && $semester && $status && $grade !== '') {
    $stmt = $conn->prepare("INSERT INTO results (student_id, subject_id, semester, grade, status) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
      $stmt->bind_param("iiids", $student_id, $subject_id, $semester, $grade, $status);
      if ($stmt->execute()) {
        $message = "✅ Result added successfully.";
      } else {
        $message = "❌ Error inserting result: " . $stmt->error;
      }
    } else {
      $message = "❌ Prepare failed: " . $conn->error;
    }
  } else {
    $message = "❌ All fields are required.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Result</title>
  <style>
    body {
      margin: 0;
      background-color: #0d1b2a;
      color: white;
      font-family: Arial, sans-serif;
    }
    .main {
      margin-left: 240px;
      padding: 40px;
    }
    form {
      background-color: #1b263b;
      padding: 30px;
      border-radius: 10px;
      max-width: 500px;
    }
    label {
      display: block;
      margin-bottom: 8px;
    }
    input, select {
      width: 100%;
      padding: 10px;
      margin-bottom: 20px;
      border-radius: 6px;
      border: none;
      font-size: 16px;
    }
    button {
      background-color: #415a77;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
    }
    button:hover {
      background-color: #778da9;
    }
    .message {
      margin-top: 20px;
      color: #f28482;
    }
    .success {
      color: #90be6d;
    }
  </style>
  <script>
    function fetchSubjects(studentId) {
      const subjectSelect = document.getElementById("subject_id");
      subjectSelect.innerHTML = '<option>Loading...</option>';

      fetch("get_subjects.php?student_id=" + studentId)
        .then(response => response.json())
        .then(data => {
          subjectSelect.innerHTML = '<option value="">-- Select Subject --</option>';
          data.forEach(subject => {
            const option = document.createElement("option");
            option.value = subject.subject_id;
            option.textContent = subject.subject_name;
            subjectSelect.appendChild(option);
          });
        });
    }
  </script>
</head>
<body>

<?php include("sidebar-admin.php"); ?>

<div class="main">
  <h1>Add Student Result</h1>
  <?php if (!empty($message)): ?>
    <div class="message <?= strpos($message, '✅') !== false ? 'success' : '' ?>">
      <?= $message ?>
    </div>
  <?php endif; ?>

  <form method="POST">
    <label for="student_id">Student</label>
    <select name="student_id" id="student_id" required onchange="fetchSubjects(this.value)">
      <option value="">-- Select Student --</option>
      <?php foreach ($students as $stu): ?>
        <option value="<?= $stu['student_id'] ?>"><?= $stu['name'] ?> (<?= $stu['student_id'] ?>)</option>
      <?php endforeach; ?>
    </select>

    <label for="subject_id">Subject</label>
    <select name="subject_id" id="subject_id" required>
      <option value="">-- Select Subject --</option>
    </select>

    <label for="semester">Semester</label>
    <select name="semester" required>
      <option value="">-- Select Semester --</option>
      <option value="1">1</option>
      <option value="2">2</option>
      <option value="3">3</option>
    </select>

    <label for="grade">Grade</label>
    <input type="number" name="grade" step="0.01" required>

    <label for="status">Status</label>
    <select name="status" required>
      <option value="">-- Select Status --</option>
      <option value="1">Pass</option>
      <option value="0">Fail</option>
    </select>

    <button type="submit">Add Result</button>
  </form>
</div>

</body>
</html>
