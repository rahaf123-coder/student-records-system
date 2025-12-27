<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - International University of Africa</title>
  <style>
    body {
      margin: 0;
      background-color: #0d1b2a;
      color: white;
      font-family: Arial, sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .dashboard-container {
      background-color: #1b263b;
      padding: 50px;
      border-radius: 15px;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
      text-align: center;
      width: 90%;
      max-width: 700px;
    }

    .dashboard-container h2 {
      margin-bottom: 40px;
      color: #ffffff;
      font-size: 28px;
    }

    .button-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    .dashboard-button {
      background-color: #415a77;
      color: white;
      padding: 20px;
      font-size: 18px;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .dashboard-button:hover {
      background-color: #778da9;
    }

    @media (max-width: 600px) {
      .button-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <div class="dashboard-container">
    <h2>Welcome to Admin-Dashboard - International University of Africa</h2>
    <div class="button-grid">
      <button class="dashboard-button" onclick="location.href='add_lectures.php'">add lectures</button>
      <button class="dashboard-button" onclick="location.href='add_result.php'">add result</button>
      <button class="dashboard-button" onclick="location.href='add_student.php'">add student</button>
      <button class="dashboard-button" onclick="location.href='add-subject.php'">add subject</button>
      <button class="dashboard-button" onclick="location.href='colleges.php'">add colleges and specializations</button>
      <button class="dashboard-button" onclick="location.href='schedule.php'">schedule</button>
	  <button class="dashboard-button" onclick="location.href='view-attendance.php'">view attendance</button>
	  
    </div>
  </div>

</body>
</html>
