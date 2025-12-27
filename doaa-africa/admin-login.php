<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$db = "Africa_University_Student_Data";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("Connection failed"); }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = $_POST["username"];
  $role = $_POST["role"];
  $password = $_POST["password"];
  $sql = "SELECT * FROM users WHERE username=? AND role=? AND password=?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sss", $username, $role, $password);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->num_rows == 1) {
    $_SESSION["username"]=$username; $_SESSION["role"]=$role;
    header("Location: dashboard-admin.php"); exit();
  } else { $error="Invalid credentials."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - International University of Africa</title>
  <style>
    body { margin:0; background-color:#0d1b2a; color:white; font-family:Arial,sans-serif; }
    .login-container{ width:100%; height:100vh; display:flex; justify-content:center; align-items:center; }
    .login-box{ background:#1b263b; padding:40px; border-radius:10px; max-width:400px; width:100%; box-shadow:0 0 10px rgba(0,0,0,0.3);}
    .login-box h2{ text-align:center; margin-bottom:30px; }
    .login-box label{ display:block; margin-bottom:8px;}
    .login-box input,.login-box select{ width:100%; padding:10px; margin-bottom:15px; border:none; border-radius:6px; background:#415a77; color:white;}
    .login-box button{ width:100%; padding:10px; border:none; border-radius:6px; background:#415a77; color:white; font-size:16px;}
    .login-box button:hover{ background:#778da9;}
    .error-message{ color:#f28482; text-align:center;}
    .logo{ text-align:center; font-size:24px; margin-bottom:20px; font-weight:bold;}

    /* Switch */
    .lnk-switch{ position:fixed; left:50%; bottom:18px; transform:translateX(-50%); z-index:9999; font-family:inherit; }
    .lnk-switch input{ display:none; }
    .lnk-switch label{
      position:relative; display:inline-flex; align-items:center;
      width:140px; height:38px; padding:4px; border-radius:999px;
      background:#f0f2f8; border:1px solid #e0e0e0;
      box-shadow:0 4px 12px rgba(0,0,0,.15);
      cursor:pointer;
    }
    .lnk-switch .lnk-knob{
      position:absolute; top:4px; left:4px; width:65px; height:30px;
      background:#fff; border-radius:999px; box-shadow:0 2px 6px rgba(0,0,0,.2);
      transition:transform .25s ease;
    }
    .lnk-switch .lnk-label{ font-size:14px; font-weight:600; width:50%; text-align:center; pointer-events:none; transition:color .25s ease; }
    .lnk-switch .lnk-user{ color:#475467; }
    .lnk-switch .lnk-admin{ color:#d62828; }
    .lnk-switch input:checked + label .lnk-knob{ transform:translateX(65px); }
    .lnk-switch input:checked + label .lnk-user{ color:#0d6efd; } /* User أزرق */
    .lnk-switch input:checked + label .lnk-admin{ color:#475467; }
  </style>
</head>
<body>
<div class="login-container">
  <div class="login-box">
    <div class="logo">International University of Africa</div>
    <h2>Admin Login</h2>
    <?php if (!empty($error)) echo "<div class='error-message'>❌ $error</div>"; ?>
    <form method="POST" action="">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required>
      <label for="role">Role</label>
      <select id="role" name="role" required>
        <option value="">-- Select Role --</option>
        <option value="SystemAdmin">SystemAdmin</option>
        <option value="Administrator">Administrator</option>
        <option value="DepartmentHead">DepartmentHead</option>
        <option value="Lecturer">Lecturer</option>
      </select>
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
      <button type="submit">Login</button>
    </form>
  </div>
</div>

<!-- Switch -->
<div class="lnk-switch" data-href="login.php">
  <input id="role-toggle" type="checkbox" checked />
  <label for="role-toggle">
    <span class="lnk-knob"></span>
    <span class="lnk-label lnk-user">User</span>
    <span class="lnk-label lnk-admin">Admin</span>
  </label>
</div>
<script>
document.getElementById('role-toggle').addEventListener('change',function(){
  if(!this.checked){ window.location.href=document.querySelector('.lnk-switch').dataset.href; }
});
</script>
</body>
</html>
