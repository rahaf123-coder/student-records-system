<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("❌ DB connection failed: " . $conn->connect_error);
}

function out($label, $val) {
  echo "<p><strong>$label:</strong> " . htmlspecialchars((string)$val) . "</p>";
}

echo "<h2>🔎 Dashboard Diagnostics</h2>";

// 1) student_id
$student_id = $_SESSION['student_id'] ?? null;
out("student_id in session", $student_id ?? 'NULL');
if (!$student_id) {
  echo "<p style='color:orange'>⚠️ session[student_id] is not set. Temporarily using 1 for testing.</p>";
  $student_id = 1; // للتجربة فقط – غيّريه لرقم طالب حقيقي عندك
}

// 2) specialization_id
$spec = $conn->query("SELECT specialization_id FROM students WHERE id = {$student_id}");
if (!$spec) {
  die("❌ SQL error (students): " . $conn->error);
}
if ($spec->num_rows === 0) {
  die("❌ No student found with id={$student_id}.");
}
$specialization_id = (int)$spec->fetch_assoc()['specialization_id'];
out("specialization_id", $specialization_id);
if ($specialization_id === 0) {
  die("❌ specialization_id is 0/NULL for this student.");
}

// 3) subjects by specialization
$sqlSubjects = "SELECT id, subject_name FROM subjects WHERE specialization_id = {$specialization_id}";
$qSub = $conn->query($sqlSubjects);
if (!$qSub) {
  die("❌ SQL error (subjects): " . $conn->error . "<br>SQL: $sqlSubjects");
}
$subjectsCount = $qSub->num_rows;
out("subjects found for this specialization", $subjectsCount);

if ($subjectsCount > 0) {
  echo "<details><summary>Show subject IDs</summary><ul>";
  $subjectIds = [];
  while ($row = $qSub->fetch_assoc()) {
    $subjectIds[] = (int)$row['id'];
    echo "<li>ID: {$row['id']} – " . htmlspecialchars($row['subject_name'] ?? '') . "</li>";
  }
  echo "</ul></details>";
} else {
  echo "<p style='color:red'>❌ No subjects for this specialization. 
  تأكدي إن جدول <code>subjects</code> فيه صفوف بـ <code>specialization_id = {$specialization_id}</code>.</p>";
  $subjectIds = [];
}

// 4) lectures by those subjects
if (!empty($subjectIds)) {
  $ids = implode(',', $subjectIds);
  $sqlLectures = "SELECT COUNT(*) AS total FROM lec WHERE subject_id IN ($ids)";
  $qLect = $conn->query($sqlLectures);
  if (!$qLect) {
    die("❌ SQL error (lec): " . $conn->error . "<br>SQL: $sqlLectures");
  }
  $lecTotal = (int)$qLect->fetch_assoc()['total'];
  out("total lectures for those subjects", $lecTotal);

  if ($lecTotal === 0) {
    echo "<p style='color:orange'>⚠️ No lectures found for these subject IDs. 
    راجعي إن جدول <code>lec</code> فيه <code>subject_id</code> مطابق IDs المواد أعلاه.</p>";
  }
} else {
  echo "<p style='color:orange'>⚠️ Skipping lectures check because no subjects were found.</p>";
}

// 5) sanity checks (اختياري)
echo "<hr><h3>Sanity checks</h3>";
$chk1 = $conn->query("SELECT 1 FROM subjects LIMIT 1");
echo $chk1 ? "<p>✅ subjects table exists</p>" : "<p>❌ subjects table missing</p>";

$chk2 = $conn->query("SELECT 1 FROM lec LIMIT 1");
echo $chk2 ? "<p>✅ lec table exists</p>" : "<p>❌ lec table missing</p>";

$chk3 = $conn->query("SELECT 1 FROM students LIMIT 1");
echo $chk3 ? "<p>✅ students table exists</p>" : "<p>❌ students table missing</p>";
