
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

$message = "";

// حذف كلية
if (isset($_GET['delete'])) {
  $delete_id = (int) $_GET['delete'];
  $conn->query("DELETE FROM Colleges WHERE CollegeID = $delete_id");
  $message = "✅ College deleted.";
}

// تعديل اسم الكلية
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['edit_id'])) {
  $edit_id = $_POST['edit_id'];
  $college_name = $_POST['college_name_edit'] ?? '';
  if ($college_name) {
    $stmt = $conn->prepare("UPDATE Colleges SET CollegeName = ? WHERE CollegeID = ?");
    $stmt->bind_param("si", $college_name, $edit_id);
    $stmt->execute();
    $message = "✅ College updated.";
  }
}

// إضافة كلية جديدة + تخصصات
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['college_id']) && !isset($_POST['add_to_existing'])) {
  $college_id = $_POST["college_id"];
  $college_name = $_POST["college_name"];
  $specializations = $_POST["specializations"] ?? [];

  if ($college_id && $college_name && !empty($specializations)) {
    $stmt1 = $conn->prepare("INSERT INTO Colleges (CollegeID, CollegeName) VALUES (?, ?)");
    $stmt1->bind_param("is", $college_id, $college_name);
    if ($stmt1->execute()) {
      $stmt2 = $conn->prepare("INSERT INTO Specializations (CollegeID, SpecializationName) VALUES (?, ?)");
      foreach ($specializations as $spec) {
        if (!empty($spec)) {
          $stmt2->bind_param("is", $college_id, $spec);
          $stmt2->execute();
        }
      }
      $message = "✅ College and specializations saved.";
    } else {
      $message = "❌ College already exists.";
    }
  } else {
    $message = "❌ All fields are required.";
  }
}

// إضافة تخصصات لكلية موجودة
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_to_existing'])) {
  $college_id = $_POST["existing_college_id"];
  $new_specs = $_POST["new_specializations"] ?? [];
  $stmt = $conn->prepare("INSERT INTO Specializations (CollegeID, SpecializationName) VALUES (?, ?)");
  $count_added = 0;
  foreach ($new_specs as $ns) {
    if (!empty($ns)) {
      $stmt->bind_param("is", $college_id, $ns);
      if ($stmt->execute()) {
        $count_added++;
      }
    }
  }
  $message = "✅ $count_added new specialization(s) added.";
}

// جلب الكليات والتخصصات
$colleges = [];
$res = $conn->query("SELECT * FROM Colleges");
while ($row = $res->fetch_assoc()) {
  $college_id = $row['CollegeID'];
  $res2 = $conn->query("SELECT SpecializationName FROM Specializations WHERE CollegeID = $college_id");
  $specializations = [];
  while ($row2 = $res2->fetch_assoc()) {
    $specializations[] = $row2['SpecializationName'];
  }
  $row['specializations'] = $specializations;
  $colleges[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Colleges - IUA</title>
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
      width: 100%;
      max-width: 600px;
      margin-bottom: 40px;
    }

    label {
      display: block;
      margin-bottom: 8px;
      font-size: 16px;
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
      font-size: 16px;
      margin-top: 20px;
      color: #f28482;
    }

    .success {
      color: #90be6d;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background-color: #1b263b;
      margin-top: 30px;
    }

    th, td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #415a77;
    }

    th {
      background-color: #415a77;
    }

    .actions a {
      color: #f28482;
      margin-right: 10px;
      text-decoration: none;
    }

    .actions a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<?php include("sidebar-admin.php"); ?>

<div class="main">
  <h1>Manage Colleges & Specializations</h1>

  <?php if (!empty($message)): ?>
    <div class="message <?= strpos($message, '✅') !== false ? 'success' : '' ?>">
      <?= $message ?>
    </div>
  <?php endif; ?>

  <!-- Form: إضافة كلية جديدة -->
  <form method="POST" action="">
    <h2>Add New College</h2>
    <label for="college_id">College ID</label>
    <input type="number" name="college_id" id="college_id" required>

    <label for="college_name">College Name</label>
    <input type="text" name="college_name" id="college_name" required>

    <label>Specializations</label>
    <input type="text" name="specializations[]" placeholder="Specialization 1" required>
    <input type="text" name="specializations[]" placeholder="Specialization 2">
    <input type="text" name="specializations[]" placeholder="Specialization 3">
    <input type="text" name="specializations[]" placeholder="Specialization 4">
    <input type="text" name="specializations[]" placeholder="Specialization 5">

    <button type="submit">Save College</button>
  </form>

  <!-- Form: إضافة تخصصات جديدة لكلية موجودة -->
  <form method="POST" action="">
    <h2>Add Specializations to Existing College</h2>
    <input type="hidden" name="add_to_existing" value="1">
    
    <label for="existing_college_id">Select College</label>
    <select name="existing_college_id" required>
      <option value="">-- Choose College --</option>
      <?php foreach ($colleges as $c): ?>
        <option value="<?= $c['CollegeID'] ?>"><?= $c['CollegeName'] ?> (<?= $c['CollegeID'] ?>)</option>
      <?php endforeach; ?>
    </select>

    <input type="text" name="new_specializations[]" placeholder="New Specialization 1" required>
    <input type="text" name="new_specializations[]" placeholder="New Specialization 2">
    <input type="text" name="new_specializations[]" placeholder="New Specialization 3">

    <button type="submit">Add Specializations</button>
  </form>

  <!-- جدول عرض الكليات -->
  <h2>All Colleges</h2>
  <table>
    <tr>
      <th>ID</th>
      <th>College Name</th>
      <th>Specializations</th>
      <th>Actions</th>
    </tr>
    <?php foreach ($colleges as $col): ?>
      <tr>
        <td><?= $col['CollegeID'] ?></td>
        <td>
          <form method="POST" style="margin:0;">
            <input type="hidden" name="edit_id" value="<?= $col['CollegeID'] ?>">
            <input type="text" name="college_name_edit" value="<?= htmlspecialchars($col['CollegeName']) ?>">
            <button type="submit">Update</button>
          </form>
        </td>
        <td><?= implode(", ", $col['specializations']) ?></td>
        <td class="actions">
          <a href="?delete=<?= $col['CollegeID'] ?>" onclick="return confirm('Are you sure you want to delete this college?');">Delete</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

</body>
</html>

