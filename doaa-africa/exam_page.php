<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Computer Science Exam</title>
  <style>
    body {
      font-family: Arial;
      background-color: white;
      margin: 0;
      padding: 0;
    }
    .camera-box {
      position: fixed;
      top: 10px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 1000;
    }
    #videoPreview {
      width: 200px;
      height: 150px;
      border: 2px solid #333;
    }
    .container {
      display: flex;
      margin-top: 180px;
      height: calc(100vh - 200px);
    }
    .question-area {
      flex: 3;
      padding: 30px;
    }
    .question-header {
      border: 1px solid #ccc;
      padding: 10px;
      width: 300px;
      margin-bottom: 20px;
      font-size: 18px;
    }
    .question-text {
      font-size: 22px;
      margin-bottom: 20px;
    }
    .options label {
      display: block;
      margin-bottom: 12px;
      font-size: 18px;
    }
    .grid-wrapper {
      flex: 1;
      background-color: #eee;
      padding: 10px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(5, 45px);
      grid-gap: 10px;
    }
    .grid button {
      width: 45px;
      height: 45px;
      font-size: 14px;
      border: 1px solid #333;
      background-color: white;
      border-radius: 6px;
      color: black;
      cursor: pointer;
    }
    .grid button.answered {
      background-color: #004080;
      color: white;
    }
    .grid button.active {
      box-shadow: 0 0 10px #007bff;
    }
    #timer {
      margin-top: 20px;
      font-size: 16px;
      font-weight: bold;
    }
    .submit, .next {
      margin-top: 20px;
      padding: 10px 25px;
      font-size: 16px;
      cursor: pointer;
    }
    #resultBox {
      display: none;
      text-align: center;
      font-size: 24px;
      color: #003366;
      margin-top: 50px;
      font-weight: bold;
    }
  </style>
</head>
<body>
<div class="camera-box">
  <video id="videoPreview" autoplay muted></video>
</div>
<div class="container">
  <div class="question-area">
    <div class="question-header" id="questionHeader"></div>
    <div class="question-text" id="questionText"></div>
    <form id="examForm">
      <div class="options" id="optionsBox"></div>
      <button type="button" class="next" onclick="nextQuestion()" id="nextBtn">Next</button>
      <button type="submit" class="submit" id="submitBtn" style="display:none">Submit</button>
    </form>
  </div>
  <div class="grid-wrapper">
    <div class="grid" id="questionGrid"></div>
    <div id="timer">Time: 00:00</div>
  </div>
</div>
<div id="resultBox"></div>
<script>
  const questions = [
    { text: "What does CPU stand for?", degree: "1 mark", options: ["Central Processing Unit", "Computer Personal Unit", "Central Peripheral Unit"] },
    { text: "Which one is an input device?", degree: "1 mark", options: ["Monitor", "Mouse", "Speaker"] },
    { text: "What does RAM stand for?", degree: "1 mark", options: ["Read Access Memory", "Random Access Memory", "Run All Memory"] },
    { text: "Which of these is an operating system?", degree: "1 mark", options: ["Windows", "Google", "Chrome"] },
    { text: "Which is not a programming language?", degree: "1 mark", options: ["Python", "Java", "Excel"] },
    { text: "HTML is used for?", degree: "1 mark", options: ["Designing", "Styling", "Structuring Webpages"] },
    { text: "Which of these is a storage device?", degree: "1 mark", options: ["RAM", "Hard Disk", "CPU"] },
    { text: "What is the full form of URL?", degree: "1 mark", options: ["Universal Repeat Loop", "Uniform Resource Locator", "User Request Location"] },
    { text: "Which of these is a web browser?", degree: "1 mark", options: ["Google Chrome", "Linux", "Windows"] },
    { text: "Which file extension is for image files?", degree: "1 mark", options: [".exe", ".jpg", ".mp3"] }
  ];
  let current = 0;
  let answers = Array(questions.length).fill(null);
  let stream;
  let timerInterval;
  let seconds = 0;

  function startCamera() {
    navigator.mediaDevices.getUserMedia({ video: true, audio: true })
      .then(s => {
        stream = s;
        document.getElementById('videoPreview').srcObject = stream;
      });
  }
  function startTimer() {
    timerInterval = setInterval(() => {
      seconds++;
      const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
      const secs = String(seconds % 60).padStart(2, '0');
      document.getElementById("timer").innerText = `Time: ${mins}:${secs}`;
    }, 1000);
  }
  function renderQuestion(index) {
    current = index;
    document.getElementById("questionHeader").innerText = `Question ${index + 1} | Degree: ${questions[index].degree}`;
    document.getElementById("questionText").innerText = questions[index].text;
    const opts = questions[index].options.map((opt, i) => {
      const checked = answers[index] === i ? "checked" : "";
      return `<label><input type='radio' name='option' value='${i}' ${checked} onchange='selectAnswer(${i})'> ${opt}</label>`;
    }).join('');
    document.getElementById("optionsBox").innerHTML = opts;
    renderGrid();
    document.getElementById("submitBtn").style.display = (current === questions.length - 1) ? "inline-block" : "none";
    document.getElementById("nextBtn").style.display = (current === questions.length - 1) ? "none" : "inline-block";
  }
  function selectAnswer(i) {
    answers[current] = i;
    renderGrid();
  }
  function nextQuestion() {
    if (current < questions.length - 1) {
      renderQuestion(current + 1);
    }
  }
  function renderGrid() {
    const grid = document.getElementById("questionGrid");
    grid.innerHTML = "";
    questions.forEach((q, i) => {
      const btn = document.createElement("button");
      btn.innerText = i + 1;
      btn.onclick = () => renderQuestion(i);
      if (answers[i] !== null) btn.classList.add("answered");
      if (i === current) btn.classList.add("active");
      grid.appendChild(btn);
    });
  }
  document.getElementById("examForm").addEventListener("submit", function(e) {
    e.preventDefault();
    if (answers.includes(null)) {
      alert("You must answer all questions before submitting.");
      return;
    }
    clearInterval(timerInterval);
    if (stream) {
      stream.getTracks().forEach(track => track.stop());
    }
    document.querySelector(".container").style.display = "none";
    document.getElementById("videoPreview").style.display = "none";
    const now = new Date();
    const timeStr = now.toLocaleTimeString();
    document.getElementById("resultBox").innerHTML = `
      ✅ Your exam has been submitted successfully.<br><br>
      Submitted at: ${timeStr}<br><br>
      <strong>Good luck!</strong>
    `;
    document.getElementById("resultBox").style.display = "block";
  });
  window.onload = function() {
    startCamera();
    startTimer();
    renderQuestion(0);
  };
</script>
</body>
</html>
