<?php
// add_lectures.php
require 'db_conn.php';

$msg = "";

/* ========== أدوات رفع الملفات ========== */
function ensure_dir($path) {
  if (!is_dir($path)) { @mkdir($path, 0777, true); }
}
function safe_basename($name) {
  $name = preg_replace('/[^\w\.-]+/u', '_', $name);
  return trim($name, '._');
}
function handle_upload($field, $subdir, $allowed_exts = []) {
  if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return "";
  if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) return "";
  $base = safe_basename($_FILES[$field]['name']);
  $ext  = strtolower(pathinfo($base, PATHINFO_EXTENSION));
  if ($allowed_exts && !in_array($ext, $allowed_exts, true)) return "";
  $root = __DIR__ . "/uploads/lectures";
  ensure_dir($root);
  $destDir = $root . "/" . trim($subdir, "/");
  ensure_dir($destDir);
  $unique = time() . "_" . mt_rand(1000,9999) . "_" . $base;
  $destFs = $destDir . "/" . $unique;
  if (move_uploaded_file($_FILES[$field]['tmp_name'], $destFs)) {
    return "uploads/lectures/" . trim($subdir, "/") . "/" . $unique; // مسار نسبي للمشروع
  }
  return "";
}

/* ========== خطوة الاختيار الأولى (تخصص + سمستر) ========== */
$selected_spec = null;
$selected_sem  = null;
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'choose') {
  $selected_spec = (int)($_POST['specialization_id'] ?? 0);
  $selected_sem  = (int)($_POST['semester'] ?? 0);
  if ($selected_spec > 0 && $selected_sem > 0) { $step = 2; }
}

/* ========== حفظ المحاضرة ========== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action']==='add') {
  $subject_id   = (int)($_POST['subject_id'] ?? 0);
  $title        = trim($_POST['title'] ?? '');
  $lecture_date = $_POST['lecture_date'] ?? null;
  $is_new       = isset($_POST['is_new']) ? 1 : 0;

  // نحتفظ بالفلترة
  $selected_spec = (int)($_POST['selected_spec'] ?? 0);
  $selected_sem  = (int)($_POST['selected_sem'] ?? 0);
  $step = 2;

  // رفع الملفات
  $file_path  = handle_upload('file_path',  'files',  ['pdf','ppt','pptx','doc','docx','xls','xlsx','txt','zip','rar']);
  $doc_path   = handle_upload('doc_path',   'docs',   ['pdf','doc','docx']);
  $audio_path = handle_upload('audio_path', 'audio',  ['mp3','wav','m4a','aac','ogg']);
  $video_path = handle_upload('video_path', 'video',  ['mp4','mov','mkv','webm','avi']);

  $sql = "INSERT INTO lectures (subject_id, title, lecture_date, is_new, file_path, doc_path, audio_path, video_path)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    $msg = "Prepare failed: " . $conn->error;
  } else {
    $stmt->bind_param("ississss", $subject_id, $title, $lecture_date, $is_new, $file_path, $doc_path, $audio_path, $video_path);
    if ($stmt->execute()) {
      $msg = "✅ Lecture added successfully.";
      $_POST = ['selected_spec'=>$selected_spec,'selected_sem'=>$selected_sem,'action'=>'add'];
    } else {
      $msg = "❌ Error: " . $stmt->error;
    }
  }
}

/* ========== بيانات ثابتة ========== */
$specs = $conn->query("SELECT SpecializationID, SpecializationName FROM specializations ORDER BY SpecializationName");

/* ========== مواد مفلترة حسب التخصص + السمستر ========== */
$filtered_subjects = null;
if ($step === 2 && $selected_spec && $selected_sem) {
  $q = "
    SELECT sub.subject_id, sub.subject_name
    FROM subjects sub
    WHERE sub.specialization_id = ?
      AND EXISTS (
        SELECT 1 FROM study_schedule ss
        WHERE ss.subject_id = sub.subject_id
          AND ss.semester   = ?
      )
    ORDER BY sub.subject_name
  ";
  $stmt = $conn->prepare($q);
  if ($stmt) {
    $stmt->bind_param("ii", $selected_spec, $selected_sem);
    $stmt->execute();
    $filtered_subjects = $stmt->get_result();
    if ($filtered_subjects && $filtered_subjects->num_rows === 0) {
      $filtered_subjects = $conn->query(
        "SELECT subject_id, subject_name FROM subjects WHERE specialization_id = ".(int)$selected_spec." ORDER BY subject_name"
      );
    }
  }
}

/* ========== جدول المحاضرات الحالي (كما هو) ========== */
$list_sql = "SELECT l.*, s.subject_name
             FROM lectures l
             LEFT JOIN subjects s ON l.subject_id = s.subject_id
             ORDER BY l.lecture_id DESC";
$lectures = $conn->query($list_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Lectures</title>
  <style>
    body{margin:0;background:#0d1b2a;color:#fff;font-family:Arial,sans-serif}
    .main{margin-left:240px;padding:40px}
    .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
    .logo{font-size:26px;font-weight:bold}
    h2{text-align:center;margin:10px 0 30px}
    table{width:100%;border-collapse:collapse;margin-bottom:40px;background:#1b263b}
    th,td{padding:12px;text-align:left;border-bottom:1px solid #415a77}
    th{background:#415a77}
    .panel{background:#1b263b;padding:30px;border-radius:10px;max-width:820px;margin:0 auto}
    label{display:block;margin-bottom:6px}
    input[type="text"],input[type="date"],select{
      width:100%;padding:10px;border:none;border-radius:6px;margin-bottom:14px;background:#0f2236;color:#fff
    }
    .row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .row > div{display:block}
    button,.btn{padding:10px 16px;border:none;background:#415a77;color:#fff;border-radius:6px;cursor:pointer}
    button:hover,.btn:hover{background:#778da9}
    .alert{background:#123;color:#cfe3ff;padding:10px;border-radius:6px;margin-bottom:12px}
    .file-wrap{display:flex;gap:10px;align-items:center}
    .file-name{font-size:12px;opacity:.85}
    input[type="file"]{display:none}
  </style>
  <script>
    function pickFile(inputId, labelId) {
      const inp = document.getElementById(inputId);
      inp.click();
      inp.onchange = function() {
        const file = this.files && this.files.length ? this.files[0].name : '';
        if (labelId) document.getElementById(labelId).textContent = file ? file : '';
      };
    }
  </script>
</head>
<body>

<?php include 'sidebar-admin.php'; ?>

<div class="main">
  <div class="topbar">
    <div class="logo">Africa International University</div>
  </div>

  <?php if(!empty($msg)): ?>
    <div class="alert"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <h2>Lectures</h2>

  <table>
    <tr>
      <th>#</th>
      <th>Subject</th>
      <th>Title</th>
      <th>Date</th>
      <th>New?</th>
      <th>File</th>
      <th>Doc</th>
      <th>Audio</th>
      <th>Video</th>
    </tr>
    <?php if($lectures): while($row = $lectures->fetch_assoc()): ?>
      <tr>
        <td><?php echo (int)$row['lecture_id']; ?></td>
        <td><?php echo htmlspecialchars($row['subject_name'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['lecture_date']); ?></td>
        <td><?php echo ((int)$row['is_new'] === 1) ? 'Yes' : 'No'; ?></td>
        <td><?php echo htmlspecialchars($row['file_path']); ?></td>
        <td><?php echo htmlspecialchars($row['doc_path']); ?></td>
        <td><?php echo htmlspecialchars($row['audio_path']); ?></td>
        <td><?php echo htmlspecialchars($row['video_path']); ?></td>
      </tr>
    <?php endwhile; endif; ?>
  </table>

  <?php if ($step === 1): ?>
    <div class="panel">
      <h2 style="text-align:center;margin-top:0;margin-bottom:20px">Choose Specialization & Semester</h2>
      <form method="post">
        <input type="hidden" name="step" value="choose">
        <div class="row">
          <div>
            <label for="specialization_id">Specialization</label>
            <select id="specialization_id" name="specialization_id" required>
              <option value="">-- Select Specialization --</option>
              <?php
              $specs = $conn->query("SELECT SpecializationID, SpecializationName FROM specializations ORDER BY SpecializationName");
              if($specs) while($sp=$specs->fetch_assoc()):
              ?>
                <option value="<?php echo (int)$sp['SpecializationID']; ?>">
                  <?php echo htmlspecialchars($sp['SpecializationName']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label for="semester">Semester</label>
            <select id="semester" name="semester" required>
              <?php for($i=1;$i<=8;$i++): ?>
                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
        <button type="submit">Continue</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if ($step === 2): ?>
    <div class="panel">
      <h2 style="text-align:center;margin-top:0;margin-bottom:20px">Add New Lecture</h2>

      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="selected_spec" value="<?php echo (int)$selected_spec; ?>">
        <input type="hidden" name="selected_sem"  value="<?php echo (int)$selected_sem; ?>">

        <div class="row">
          <div>
            <label for="subject_id">Subject (Filtered)</label>
            <select id="subject_id" name="subject_id" required>
              <option value="">-- Select Subject --</option>
              <?php if($filtered_subjects) while($s=$filtered_subjects->fetch_assoc()): ?>
                <option value="<?php echo (int)$s['subject_id']; ?>">
                  <?php echo htmlspecialchars($s['subject_name']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label for="title">Lecture Title</label>
            <input type="text" id="title" name="title" required>
          </div>

          <div>
            <label for="lecture_date">Lecture Date</label>
            <input type="date" id="lecture_date" name="lecture_date">
          </div>

          <div>
            <label>File (PDF/PPT/DOC…)</label>
            <div class="file-wrap">
              <button type="button" class="btn" onclick="pickFile('file_path','file_label')">Choose File</button>
              <span class="file-name" id="file_label"></span>
            </div>
            <input type="file" id="file_path" name="file_path" accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar">
          </div>

          <div>
            <label>Document (PDF/DOC)</label>
            <div class="file-wrap">
              <button type="button" class="btn" onclick="pickFile('doc_path','doc_label')">Choose File</button>
              <span class="file-name" id="doc_label"></span>
            </div>
            <input type="file" id="doc_path" name="doc_path" accept=".pdf,.doc,.docx">
          </div>

          <div>
            <label>Audio</label>
            <div class="file-wrap">
              <button type="button" class="btn" onclick="pickFile('audio_path','audio_label')">Choose Audio</button>
              <span class="file-name" id="audio_label"></span>
            </div>
            <input type="file" id="audio_path" name="audio_path" accept="audio/*">
          </div>

          <div>
            <label>Video</label>
            <div class="file-wrap">
              <button type="button" class="btn" onclick="pickFile('video_path','video_label')">Choose Video</button>
              <span class="file-name" id="video_label"></span>
            </div>
            <input type="file" id="video_path" name="video_path" accept="video/*">
          </div>
        </div>

        <div style="margin:8px 0">
          <input type="checkbox" id="is_new" name="is_new" value="1">
          <label for="is_new" style="margin:0">Mark as New</label>
        </div>

        <button type="submit">Add Lecture</button>
      </form>

      <div style="opacity:.85;font-size:13px;margin-top:10px">
        Specialization ID: <strong><?php echo (int)$selected_spec; ?></strong> — Semester: <strong><?php echo (int)$selected_sem; ?></strong>
      </div>
    </div>
  <?php endif; ?>

</div>

</body>
</html>
