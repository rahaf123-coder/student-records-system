<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed");
}

$search = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["search_query"])) {
  $search = trim($_POST["search_query"]);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"])) {
  $action = $_POST["action"];

  if ($action == "add") {
    // تمت إضافة semester في النهاية فقط
    $stmt = $conn->prepare("INSERT INTO students (student_id, name, email, password, date_of_birth, language_preference, college_id, specialization_id, semester) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
      "issssssiis",
      $_POST["student_id"],
      $_POST["name"],
      $_POST["email"],
      $_POST["password"],
      $_POST["date_of_birth"],
      $_POST["language_preference"],
      $_POST["college_id"],
      $_POST["specialization_id"],
      $_POST["semester"]
    );
    $stmt->execute();
  }

  if ($action == "delete") {
    $stmt = $conn->prepare("DELETE FROM students WHERE student_id = ?");
    $stmt->bind_param("i", $_POST["student_id"]);
    $stmt->execute();
  }

  if ($action == "edit") {
    // تمت إضافة semester قبل WHERE فقط
    $stmt = $conn->prepare("UPDATE students SET name=?, email=?, password=?, date_of_birth=?, language_preference=?, college_id=?, specialization_id=?, semester=? WHERE student_id=?");
    $stmt->bind_param(
      "ssssssiii",
      $_POST["name"],
      $_POST["email"],
      $_POST["password"],
      $_POST["date_of_birth"],
      $_POST["language_preference"],
      $_POST["college_id"],
      $_POST["specialization_id"],
      $_POST["semester"],
      $_POST["student_id"]
    );
    $stmt->execute();
  }
}

$sql = "SELECT students.*, Colleges.CollegeName, Specializations.SpecializationName 
        FROM students
        LEFT JOIN Colleges ON students.college_id = Colleges.CollegeID
        LEFT JOIN Specializations ON students.specialization_id = Specializations.SpecializationID";
if (!empty($search)) {
  $searchEsc = $conn->real_escape_string($search);
  $sql .= " WHERE students.name LIKE '%$searchEsc%' OR students.email LIKE '%$searchEsc%'";
}
$result = $conn->query($sql);

$editing = false;
$edit_data = null;
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["start_edit"])) {
  $editing = true;
  $edit_id = (int)$_POST["student_id"];
  $res = $conn->query("SELECT * FROM students WHERE student_id = $edit_id");
  if ($res && $res->num_rows > 0) {
    $edit_data = $res->fetch_assoc();
  }
}

// جلب بيانات الكليات والتخصصات
$colleges = $conn->query("SELECT * FROM Colleges");
$specializations = $conn->query("SELECT * FROM Specializations");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Students - International University of Africa</title>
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
    .logo {
      text-align: center;
      font-size: 26px;
      margin-bottom: 20px;
      font-weight: bold;
    }
    h2 {
      text-align: center;
      margin-bottom: 30px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 40px;
      background-color: #1b263b;
    }
    th, td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #415a77;
    }
    th {
      background-color: #415a77;
    }
    input[type="text"], input[type="email"], input[type="number"], input[type="password"], input[type="date"], select {
      width: 100%;
      padding: 8px;
      margin-bottom: 15px;
      border: none;
      border-radius: 5px;
    }
    button {
      padding: 8px 14px;
      border: none;
      background-color: #415a77;
      color: white;
      border-radius: 5px;
      cursor: pointer;
    }
    button:hover {
      background-color: #778da9;
    }
    .search-box {
      text-align: right;
      margin-bottom: 20px;
    }
    .form-section {
      background-color: #1b263b;
      padding: 30px;
      border-radius: 10px;
    }
    label {
      display: block;
      margin-bottom: 5px;
    }
    .form-buttons {
      display: flex;
      gap: 10px;
    }
  </style>
</head>
<body>

<?php include("sidebar-admin.php"); ?>

<div class="main">
  <div class="logo">Africa International University</div>
  <h2>Students List</h2>

  <div class="search-box">
    <form method="POST">
      <input type="text" name="search_query" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit">Search</button>
    </form>
  </div>

  <table>
    <tr>
      <th>ID</th>
      <th>Full Name</th>
      <th>Email</th>
      <th>DOB</th>
      <th>Language</th>
      <th>College</th>
      <th>Specialization</th>
      <th>Semester</th>
      <th>Actions</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?php echo $row["student_id"]; ?></td>
      <td><?php echo $row["name"]; ?></td>
      <td><?php echo $row["email"]; ?></td>
      <td><?php echo $row["date_of_birth"]; ?></td>
      <td><?php echo $row["language_preference"]; ?></td>
      <td><?php echo $row["CollegeName"]; ?></td>
      <td><?php echo $row["SpecializationName"]; ?></td>
      <td><?php echo $row["semester"]; ?></td>
      <td>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="student_id" value="<?php echo $row["student_id"]; ?>">
          <button name="start_edit" type="submit">Edit</button>
        </form>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="student_id" value="<?php echo $row["student_id"]; ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" onclick="return confirm('Delete this student?')">Delete</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>

  <div class="form-section">
    <h2><?php echo $editing ? "Edit Student" : "Add New Student"; ?></h2>
    <form method="POST">
      <input type="hidden" name="action" value="<?php echo $editing ? "edit" : "add"; ?>">
      
      <label for="student_id">Student ST Number</label>
      <input type="number" id="student_id" name="student_id" value="<?php echo $editing ? $edit_data["student_id"] : ""; ?>" <?php if ($editing) echo "readonly"; ?> required>

      <label for="name">Full Name</label>
      <input type="text" id="name" name="name" value="<?php echo $editing ? $edit_data["name"] : ""; ?>" required>

      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?php echo $editing ? $edit_data["email"] : ""; ?>">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" value="<?php echo $editing ? $edit_data["password"] : ""; ?>" required>

      <label for="date_of_birth">Date of Birth</label>
      <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo $editing ? $edit_data["date_of_birth"] : ""; ?>">

      <label for="language_preference">Language Preference</label>
      <input type="text" id="language_preference" name="language_preference" value="<?php echo $editing ? $edit_data["language_preference"] : ""; ?>">

      <label for="college_id">College</label>
      <select id="college_id" name="college_id" required>
        <option value="">-- Select College --</option>
        <?php
        $colleges_result = $conn->query("SELECT * FROM Colleges");
        while($college = $colleges_result->fetch_assoc()): ?>
          <option value="<?php echo $college['CollegeID']; ?>" <?php if ($editing && $edit_data['college_id'] == $college['CollegeID']) echo "selected"; ?>>
            <?php echo htmlspecialchars($college['CollegeName']); ?>
          </option>
        <?php endwhile; ?>
      </select>

      <label for="specialization_id">Specialization</label>
      <select id="specialization_id" name="specialization_id" required>
        <option value="">-- Select Specialization --</option>
        <?php
        $specializations_result = $conn->query("SELECT * FROM Specializations");
        while($spec = $specializations_result->fetch_assoc()): ?>
          <option value="<?php echo $spec['SpecializationID']; ?>" <?php if ($editing && $edit_data['specialization_id'] == $spec['SpecializationID']) echo "selected"; ?>>
            <?php echo htmlspecialchars($spec['SpecializationName']); ?>
          </option>
        <?php endwhile; ?>
      </select>

      <!-- إضافة السمستر بنفس الستايل -->
      <label for="semester">Semester</label>
      <select id="semester" name="semester" required>
        <?php
          $currentSem = $editing ? (int)$edit_data['semester'] : null;
          for ($i=1; $i<=8; $i++) {
            $sel = ($currentSem === $i) ? 'selected' : '';
            echo "<option value=\"$i\" $sel>$i</option>";
          }
        ?>
      </select>

      <div class="form-buttons">
        <button type="submit"><?php echo $editing ? "Update Student" : "Add Student"; ?></button>
        <?php if ($editing): ?>
          <a href="students.php"><button type="button">Cancel</button></a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

</body>
</html>
