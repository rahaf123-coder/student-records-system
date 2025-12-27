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

// العمليات
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"])) {
  $action = $_POST["action"];

  if ($action == "add") {
    $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, phone, job_title, department, hire_date, role, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssss", $_POST["full_name"], $_POST["username"], $_POST["email"], $_POST["phone"], $_POST["job_title"], $_POST["department"], $_POST["hire_date"], $_POST["role"], $_POST["password"]);
    $stmt->execute();
  }

  if ($action == "delete") {
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $_POST["user_id"]);
    $stmt->execute();
  }

  if ($action == "edit") {
    $stmt = $conn->prepare("UPDATE users SET full_name=?, username=?, email=?, phone=?, job_title=?, department=?, hire_date=?, role=?, password=? WHERE user_id=?");
    $stmt->bind_param("sssssssssi", $_POST["full_name"], $_POST["username"], $_POST["email"], $_POST["phone"], $_POST["job_title"], $_POST["department"], $_POST["hire_date"], $_POST["role"], $_POST["password"], $_POST["user_id"]);
    $stmt->execute();
  }
}

// جلب المستخدمين
$sql = "SELECT * FROM users";
if (!empty($search)) {
  $sql .= " WHERE full_name LIKE '%$search%' OR username LIKE '%$search%' OR role LIKE '%$search%'";
}
$result = $conn->query($sql);

// جلب بيانات التعديل
$editing = false;
$edit_data = null;
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["start_edit"])) {
  $editing = true;
  $edit_id = $_POST["user_id"];
  $res = $conn->query("SELECT * FROM users WHERE user_id = $edit_id");
  if ($res->num_rows > 0) {
    $edit_data = $res->fetch_assoc();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Users - Africa International University</title>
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
    input, select {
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
  <h2>Admin Users</h2>

  <div class="search-box">
    <form method="POST">
      <input type="text" name="search_query" placeholder="Search by name or role" value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit">Search</button>
    </form>
  </div>

  <table>
    <tr>
      <th>ID</th>
      <th>Full Name</th>
      <th>Username</th>
      <th>Email</th>
      <th>Role</th>
      <th>Department</th>
      <th>Actions</th>
    </tr>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?php echo $row["user_id"]; ?></td>
      <td><?php echo $row["full_name"]; ?></td>
      <td><?php echo $row["username"]; ?></td>
      <td><?php echo $row["email"]; ?></td>
      <td><?php echo $row["role"]; ?></td>
      <td><?php echo $row["department"]; ?></td>
      <td>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="user_id" value="<?php echo $row["user_id"]; ?>">
          <button name="start_edit" type="submit">Edit</button>
        </form>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="user_id" value="<?php echo $row["user_id"]; ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" onclick="return confirm('Delete this user?')">Delete</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>

  <div class="form-section">
    <h2><?php echo $editing ? "Edit User" : "Add New User"; ?></h2>
    <form method="POST">
      <input type="hidden" name="action" value="<?php echo $editing ? "edit" : "add"; ?>">
      <?php if ($editing): ?>
        <input type="hidden" name="user_id" value="<?php echo $edit_data["user_id"]; ?>">
      <?php endif; ?>

      <label for="full_name">Full Name</label>
      <input type="text" id="full_name" name="full_name" value="<?php echo $editing ? $edit_data["full_name"] : ""; ?>" required>

      <label for="username">Username</label>
      <input type="text" id="username" name="username" value="<?php echo $editing ? $edit_data["username"] : ""; ?>" required>

      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?php echo $editing ? $edit_data["email"] : ""; ?>">

      <label for="phone">Phone</label>
      <input type="text" id="phone" name="phone" value="<?php echo $editing ? $edit_data["phone"] : ""; ?>">

      <label for="job_title">Job Title</label>
      <input type="text" id="job_title" name="job_title" value="<?php echo $editing ? $edit_data["job_title"] : ""; ?>">

      <label for="department">Department</label>
      <input type="text" id="department" name="department" value="<?php echo $editing ? $edit_data["department"] : ""; ?>">

      <label for="hire_date">Hire Date</label>
      <input type="date" id="hire_date" name="hire_date" value="<?php echo $editing ? $edit_data["hire_date"] : ""; ?>">

      <label for="role">Role</label>
      <select id="role" name="role" required>
        <option value="">-- Select Role --</option>
        <?php
        $roles = ['SystemAdmin', 'Administrator', 'DepartmentHead', 'Lecturer'];
        foreach ($roles as $role) {
          $selected = $editing && $edit_data['role'] === $role ? "selected" : "";
          echo "<option value=\"$role\" $selected>$role</option>";
        }
        ?>
      </select>

      <label for="password">Password</label>
      <input type="password" id="password" name="password" value="<?php echo $editing ? $edit_data["password"] : ""; ?>" required>

      <div class="form-buttons">
        <button type="submit"><?php echo $editing ? "Update User" : "Add User"; ?></button>
        <?php if ($editing): ?>
          <a href="users.php"><button type="button">Cancel</button></a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

</body>
</html>
