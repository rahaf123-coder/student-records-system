<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Start Exam</title>
  <style>
    body {
      font-family: Arial;
      background-color: #f4f4f4;
      margin: 0;
      padding: 20px;
      text-align: center;
    }

    #videoPreview {
      width: 200px;
      height: 150px;
      position: fixed;
      top: 10px;
      right: 10px;
      border: 2px solid #333;
      z-index: 1000;
      display: none; /* Hidden until camera is on */
    }

    input[type="text"], button {
      padding: 10px;
      margin-top: 10px;
      font-size: 18px;
    }
  </style>
</head>
<body>

<h2>Start Exam</h2>
<input type="text" id="examCode" placeholder="Enter Exam Code" required>
<br>
<button onclick="startExam()">Start Exam</button>

<video id="videoPreview" autoplay muted></video>

<script>
  function startExam() {
    const examCode = document.getElementById("examCode").value;
    if (!examCode) {
      alert("Please enter the exam code.");
      return;
    }

    const confirmed = confirm("The camera and microphone will be turned on to monitor the exam. Are you sure?");

    if (!confirmed) {
      return;
    }

    navigator.mediaDevices.getUserMedia({ video: true, audio: true })
      .then(function(stream) {
        const video = document.getElementById("videoPreview");
        video.srcObject = stream;
        video.style.display = "block";

        setTimeout(() => {
          window.location.href = "exam_page.php";
        }, 500);
      })
      .catch(function(error) {
        alert("⚠️ Could not access the camera or microphone.");
        console.error(error);
      });
  }
</script>

</body>
</html>
