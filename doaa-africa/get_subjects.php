<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

header('Content-Type: application/json');

$student_id = $_GET['student_id'] ?? '';

if (!$student_id) {
  echo json_encode([]);
  exit;
}

// Get specialization of the student
$sql = "SELECT specialization_id FROM students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
  echo json_encode([]);
  exit;
}

$specialization_id = $row['specialization_id'];

// Get subjects for that specialization
$sql2 = "SELECT subject_id, subject_name FROM subjects WHERE specialization_id = ?";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $specialization_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

$subjects = [];
while ($sub = $result2->fetch_assoc()) {
  $subjects[] = $sub;
}

echo json_encode($subjects);
?>
