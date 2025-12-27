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

$student_id = $_SESSION['student_id'] ?? null;

if (!$student_id) {
  header("Location: login.php");
  exit();
}

// جلب بيانات الطالب مع اسم الكلية واسم التخصص
$sql = "SELECT 
          s.name, s.email, s.language_preference, 
          c.CollegeName, sp.SpecializationName 
        FROM students s
        LEFT JOIN colleges c ON s.college_id = c.CollegeID
        LEFT JOIN specializations sp ON s.specialization_id = sp.SpecializationID
        WHERE s.student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

// عند حفظ التعديلات
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $new_password = $_POST["password"];
  $new_language = $_POST["language"];

  if (!empty($new_password)) {
    $update_sql = "UPDATE students SET password = ?, language_preference = ? WHERE student_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ssi", $new_password, $new_language, $student_id);
    $update_stmt->execute();
  } else {
    $update_sql = "UPDATE students SET language_preference = ? WHERE student_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("si", $new_language, $student_id);
    $update_stmt->execute();
  }

  header("Location: settings.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Settings - International University of Africa</title>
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

    .info-box {
      background-color: #1b263b;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 30px;
      max-width: 500px;
    }

    .info-box p {
      margin: 10px 0;
    }

    .settings-form label {
      display: block;
      margin: 10px 0 5px;
    }

    .settings-form input, .settings-form select {
      width: 100%;
      padding: 10px;
      margin-bottom: 20px;
      border-radius: 6px;
      border: none;
      font-size: 16px;
    }

    .settings-form button {
      background-color: #415a77;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
    }

    .settings-form button:hover {
      background-color: #778da9;
    }
  </style>
</head>
<body>

  <?php include("sidebar.php"); ?>

  <div class="main">
    <h1>Settings</h1>

    <div class="info-box">
      <p><strong>Name:</strong> <?= $data['name'] ?></p>
      <p><strong>Email:</strong> <?= $data['email'] ?></p>
      <p><strong>College:</strong> <?= $data['CollegeName'] ?? 'Not Assigned' ?></p>
      <p><strong>Specialization:</strong> <?= $data['SpecializationName'] ?? 'Not Assigned' ?></p>
      <p><strong>Student ID (ST):</strong> <?= $student_id ?></p>
    </div>

    <form class="settings-form" method="post" action="">
      <label for="password">Change Password</label>
      <input type="password" id="password" name="password" placeholder="Enter new password">

      <label for="language">Change Language</label>
      <select id="language" name="language">
        <option value="en" <?= ($data['language_preference'] == 'en') ? 'selected' : '' ?>>English</option>
        <option value="ar" <?= ($data['language_preference'] == 'ar') ? 'selected' : '' ?>>Arabic</option>
        <option value="fr" <?= ($data['language_preference'] == 'fr') ? 'selected' : '' ?>>French</option>
      </select>

      <button type="submit">Save Changes</button>
    </form>
  </div>

</body>
</html>
