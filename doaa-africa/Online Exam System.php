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
    }

    .timer {
      font-size: 20px;
      margin-top: 10px;
      color: #333;
    }

    input[type="text"], button {
      padding: 10px;
      margin-top: 10px;
      font-size: 18px;
    }

    #examPaper {
      display: none;
      background: white;
      padding: 20px;
      margin: 30px auto;
      width: 80%;
      text-align: left;
      direction: ltr;
      border-radius: 8px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    .question-page {
      display: none;
    }

    .question {
      margin-bottom: 20px;
    }

    .navigation {
      margin-top: 20px;
      text-align: center;
    }

    .error {
      color: red;
      font-weight: bold;
      margin-top: 10px;
    }
  </style>
</head>
<body>

<h2>Start Exam</h2>
<input type="text" id="examCode" placeholder="Enter Exam Code" required>
<br>
<button onclick="startExam()">Start Exam</button>

<div class="timer" id="timer">Time Elapsed: 0 seconds</div>
<video id="videoPreview" autoplay muted></video>

<div id="examPaper">
  <h3>Computer Science - Practice Test</h3>

  <div id="page1" class="question-page">
    <!-- Questions 1-5 -->
    <!-- Similar question structure as previous -->
    <div class="navigation">
      <button onclick="goToPage(2)">Next</button>
    </div>
  </div>

  <div id="page2" class="question-page">
    <!-- Questions 6-10 -->
    <div class="navigation">
      <button onclick="goToPage(1)">Back</button>
      <button onclick="submitExam()">Submit Exam</button>
      <div class="error" id="errorMessage"></div>
    </div>
  </div>
</div>

<script>
  let mediaRecorder;
  let recordedChunks = [];
  let secondsElapsed = 0;
  let stream;
  let timerInterval;

  function startExam() {
    const examCode = document.getElementById("examCode").value;
    if (!examCode) {
      alert("Please enter the exam code.");
      return;
    }

    document.querySelector("button").disabled = true;
    document.getElementById("examCode").disabled = true;

    navigator.mediaDevices.getUserMedia({ video: true, audio: true })
      .then(s => {
        stream = s;
        document.getElementById("videoPreview").srcObject = stream;

        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = function(e) {
          if (e.data.size > 0) {
            recordedChunks.push(e.data);
          }
        };
        mediaRecorder.onstop = function() {
          const blob = new Blob(recordedChunks, { type: "video/webm" });
          const url = URL.createObjectURL(blob);
          const a = document.createElement("a");
          a.href = url;
          a.download = "exam_recording.webm";
          a.click();
        };

        mediaRecorder.start();
        startTimer();
        document.getElementById("examPaper").style.display = "block";
        goToPage(1);
        alert("Exam started and recording...");
      })
      .catch(err => {
        alert("Could not access camera or microphone.");
      });
  }

  function startTimer() {
    timerInterval = setInterval(() => {
      secondsElapsed++;
      document.getElementById("timer").innerText = "Time Elapsed: " + secondsElapsed + " seconds";
    }, 1000);
  }

  function goToPage(pageNum) {
    document.querySelectorAll(".question-page").forEach(page => page.style.display = "none");
    document.getElementById("page" + pageNum).style.display = "block";
  }

  function submitExam() {
    const error = document.getElementById("errorMessage");
    error.innerText = "";

    let unanswered = [];
    for (let i = 1; i <= 10; i++) {
      const options = document.getElementsByName("q" + i);
      let answered = false;
      for (let option of options) {
        if (option.checked) {
          answered = true;
          break;
        }
      }
      if (!answered) {
        unanswered.push(i);
      }
    }

    if (unanswered.length > 0) {
      error.innerText = "⚠️ Please answer the following question(s): " + unanswered.join(", ");
      return;
    }

    clearInterval(timerInterval);
    mediaRecorder.stop();
    stream.getTracks().forEach(track => track.stop());
    document.getElementById("examPaper").style.display = "none";

    const message = document.createElement("div");
    message.style.fontSize = "22px";
    message.style.color = "green";
    message.style.marginTop = "30px";
    message.innerText = "✅ Exam submitted successfully. Good luck!";
    document.body.appendChild(message);
  }
</script>

</body>
</html>
