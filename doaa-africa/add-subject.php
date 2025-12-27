<?php
// add-subject.php
require 'db_conn.php';

$msg = "";

/* =========================
   0) خطوة الاختيار الأولى (تخصص + سمستر)
   ========================= */
$selected_spec = null;
$selected_sem  = null;
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'choose') {
  $selected_spec = (int)($_POST['specialization_id'] ?? 0);
  $selected_sem  = (int)($_POST['semester'] ?? 0);
  if ($selected_spec > 0 && $selected_sem > 0) {
    $step = 2; // أظهر فورم الإضافة
  }
}

/* =========================
   1) إضافة المادة
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action']==='add') {
  // نحافظ على الاختيارات عشان تظل ظاهرة
  $selected_spec = (int)($_POST['selected_spec'] ?? 0);
  $selected_sem  = (int)($_POST['selected_sem'] ?? 0);
  $step = 2;

  $subject_name = trim($_POST['subject_name'] ?? '');
  $code         = trim($_POST['code'] ?? '');
  $hours        = (int)($_POST['hours'] ?? 0);
  $lecturer     = trim($_POST['lecturer'] ?? '');

  // الجدول المستهدف: subjects (subject_id, subject_name, code, hours, lecturer, specialization_id)
  if ($subject_name !== '' && $selected_spec > 0) {
    $sql = "INSERT INTO subjects (subject_name, code, hours, lecturer, specialization_id)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
      $msg = "Prepare failed: " . $conn->error;
    } else {
      $stmt->bind_param("ssisi", $subject_name, $code, $hours, $lecturer, $selected_spec);
      if ($stmt->execute()) {
        $new_subject_id = $conn->insert_id;

        // نربط المادة بالسمستر في study_schedule (اختياري لكنه مفيد للفلترة لاحقًا)
        // study_schedule: (id, batch, subject, day, time_start, time_end, room, semester, specialization_id, subject_id)
        // هنضيف فقط (semester, specialization_id, subject_id) والباقي NULL
        $stmt2 = $conn->prepare("INSERT INTO study_schedule (semester, specialization_id, subject_id) VALUES (?, ?, ?)");
        if ($stmt2) {
          $stmt2->bind_param("iii", $selected_sem, $selected_spec, $new_subject_id);
          $stmt2->execute();
        }

        $msg = "✅ Subject added successfully.";
        // نفرّغ الحقول مع بقاء الاختيارات
        $_POST = ['selected_spec'=>$selected_spec,'selected_sem'=>$selected_sem,'action'=>'add'];
      } else {
        $msg = "❌ Error: " . $stmt->error;
      }
    }
  } else {
    $msg = "❌ Please fill subject name and choose specialization.";
  }
}

/* =========================
   2) بيانات التخصصات للخطوة 1
   ========================= */
$specs = $conn->query("SELECT SpecializationID, SpecializationName FROM specializations ORDER BY SpecializationName");

/* =========================
   3) قائمة سريعة للمواد الخاصة بالتخصص المختار (اختياري للعرض)
   ========================= */
$spec_subjects = null;
if ($step === 2 && $selected_spec) {
  $spec_subjects = $conn->query("SELECT subject_id, subject_name, code, hours, lecturer FROM subjects WHERE specialization_id = ".(int)$selected_spec." ORDER BY subject_name");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Subject</title>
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
    input[type="text"],input[type="number"],select{
      width:100%;padding:10px;border:none;border-radius:6px;margin-bottom:14px;background:#0f2236;color:#fff
    }
    .row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .row > div{display:block}
    button,.btn{padding:10px 16px;border:none;background:#415a77;color:#fff;border-radius:6px;cursor:pointer}
    button:hover,.btn:hover{background:#778da9}
    .alert{background:#123;color:#cfe3ff;padding:10px;border-radius:6px;margin-bottom:12px}
    .muted{opacity:.85;font-size:13px}
  </style>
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

  <h2>Subjects</h2>

  <!-- الخطوة 1: اختيار التخصص + السمستر -->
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
              <?php if($specs) while($sp=$specs->fetch_assoc()): ?>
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

  <!-- الخطوة 2: فورم إضافة مادة + جدول بسيط لمواد التخصص -->
  <?php if ($step === 2): ?>
    <div class="panel" style="margin-bottom:24px">
      <h2 style="text-align:center;margin-top:0;margin-bottom:20px">Add New Subject</h2>
      <form method="post">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="selected_spec" value="<?php echo (int)$selected_spec; ?>">
        <input type="hidden" name="selected_sem"  value="<?php echo (int)$selected_sem; ?>">

        <div class="row">
          <div>
            <label for="subject_name">Subject Name</label>
            <input type="text" id="subject_name" name="subject_name" required>
          </div>

          <div>
            <label for="code">Code</label>
            <input type="text" id="code" name="code" placeholder="e.g. CS101">
          </div>

          <div>
            <label for="hours">Hours</label>
            <input type="number" id="hours" name="hours" min="0" step="1" value="3">
          </div>

          <div>
            <label for="lecturer">Lecturer</label>
            <input type="text" id="lecturer" name="lecturer" placeholder="Lecturer Name">
          </div>
        </div>

        <button type="submit">Add Subject</button>
        <div class="muted" style="margin-top:10px">
          Specialization ID: <strong><?php echo (int)$selected_spec; ?></strong> —
          Semester: <strong><?php echo (int)$selected_sem; ?></strong>
        </div>
      </form>
    </div>

    <!-- عرض مواد نفس التخصص (اختياري للاطلاع السريع) -->
    <?php if ($spec_subjects): ?>
    <table>
      <tr>
        <th>#</th>
        <th>Subject</th>
        <th>Code</th>
        <th>Hours</th>
        <th>Lecturer</th>
      </tr>
      <?php while($row = $spec_subjects->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$row['subject_id']; ?></td>
          <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
          <td><?php echo htmlspecialchars($row['code']); ?></td>
          <td><?php echo htmlspecialchars($row['hours']); ?></td>
          <td><?php echo htmlspecialchars($row['lecturer']); ?></td>
        </tr>
      <?php endwhile; ?>
    </table>
    <?php endif; ?>

  <?php endif; ?>

</div>

</body>
</html>
