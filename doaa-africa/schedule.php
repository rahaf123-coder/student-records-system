<?php
// schedule.php
require 'db_conn.php';

$msg = "";

/* =========================
   خطوة 0: اختيار التخصص + السمستر
   ========================= */
$selected_spec = null;
$selected_sem  = null;
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'choose') {
  $selected_spec = (int)($_POST['specialization_id'] ?? 0);
  $selected_sem  = (int)($_POST['semester'] ?? 0);
  if ($selected_spec > 0 && $selected_sem > 0) {
    $step = 2;
  }
}

/* =========================
   إضافة/حذف صف في الجدول الدراسي
   study_schedule: id, batch, subject, day, time_start, time_end,
                   effective_from, effective_to, room,
                   semester, specialization_id, subject_id
   (بدون room في الصفحة)
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if ($_POST['action'] === 'add_row') {
    $selected_spec = (int)($_POST['selected_spec'] ?? 0);
    $selected_sem  = (int)($_POST['selected_sem'] ?? 0);
    $step = 2;

    $subject_id    = (int)($_POST['subject_id'] ?? 0);
    $batch         = trim($_POST['batch'] ?? '');
    $day           = trim($_POST['day'] ?? '');
    $time_start    = $_POST['time_start'] ?? null;
    $time_end      = $_POST['time_end'] ?? null;
    $effective_from= $_POST['effective_from'] ?: null; // YYYY-MM-DD أو null
    $effective_to  = $_POST['effective_to']   ?: null;

    // اسم المادة للنص القديم
    $subject_name = '';
    if ($subject_id > 0) {
      $r = $conn->query("SELECT subject_name FROM subjects WHERE subject_id = ".(int)$subject_id);
      if ($r && $row = $r->fetch_assoc()) { $subject_name = $row['subject_name']; }
    }

    if ($selected_spec && $selected_sem && $subject_id && $day !== '' && $time_start && $time_end) {
      // room نتجاهلو (يظل NULL في القاعدة)
      $stmt = $conn->prepare("
        INSERT INTO study_schedule
          (batch, subject, day, time_start, time_end, effective_from, effective_to, semester, specialization_id, subject_id)
        VALUES
          (?,     ?,       ?,   ?,          ?,         ?,             ?,            ?,        ?,                ?)
      ");
      if ($stmt) {
        $stmt->bind_param("sssssssiii",
          $batch, $subject_name, $day, $time_start, $time_end, $effective_from, $effective_to,
          $selected_sem, $selected_spec, $subject_id
        );
        if ($stmt->execute()) {
          $msg = "✅ Row added successfully.";
        } else {
          $msg = "❌ Error: ".$stmt->error;
        }
      } else {
        $msg = "❌ Prepare failed: ".$conn->error;
      }
    } else {
      $msg = "❌ Please complete all required fields.";
    }
  }

  if ($_POST['action'] === 'delete_row') {
    $selected_spec = (int)($_POST['selected_spec'] ?? 0);
    $selected_sem  = (int)($_POST['selected_sem'] ?? 0);
    $step = 2;

    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
      $stmt = $conn->prepare("DELETE FROM study_schedule WHERE id=? AND specialization_id=? AND semester=?");
      if ($stmt) {
        $stmt->bind_param("iii", $id, $selected_spec, $selected_sem);
        $stmt->execute();
      }
    }
  }
}

/* =========================
   بيانات التخصصات للاختيار
   ========================= */
$specs = $conn->query("SELECT SpecializationID, SpecializationName FROM specializations ORDER BY SpecializationName");

/* =========================
   جلب المواد المفلترة (التخصص + السمستر)
   ========================= */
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

    // fallback: لو مافي ربط بالسمستر لسه
    if ($filtered_subjects && $filtered_subjects->num_rows === 0) {
      $filtered_subjects = $conn->query(
        "SELECT subject_id, subject_name FROM subjects WHERE specialization_id = ".(int)$selected_spec." ORDER BY subject_name"
      );
    }
  }
}

/* =========================
   جلب صفوف الجدول لنفس التخصص + السمستر
   + تصفية بالـTimer (اليوم داخل المدى)
   ========================= */
$schedule_rows = null;
if ($step === 2 && $selected_spec && $selected_sem) {
  $schedule_rows = $conn->query("
    SELECT id, batch, subject, day, time_start, time_end, effective_from, effective_to
    FROM study_schedule
    WHERE specialization_id = ".(int)$selected_spec."
      AND semester = ".(int)$selected_sem."
      AND (effective_from IS NULL OR effective_from <= CURRENT_DATE())
      AND (effective_to   IS NULL OR effective_to   >= CURRENT_DATE())
    ORDER BY FIELD(day,'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'), time_start
  ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Study Schedule</title>
  <style>
    body{margin:0;background:#0d1b2a;color:#fff;font-family:Arial,sans-serif}
    .main{margin-left:240px;padding:40px}
    .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
    .logo{font-size:26px;font-weight:bold}
    h2{text-align:center;margin:10px 0 30px}
    table{width:100%;border-collapse:collapse;margin-bottom:40px;background:#1b263b}
    th,td{padding:12px;text-align:left;border-bottom:1px solid #415a77}
    th{background:#415a77}
    .panel{background:#1b263b;padding:30px;border-radius:10px;max-width:920px;margin:0 auto 24px}
    label{display:block;margin-bottom:6px}
    input[type="text"],input[type="time"],input[type="date"],select{
      width:100%;padding:10px;border:none;border-radius:6px;margin-bottom:14px;background:#0f2236;color:#fff
    }
    .row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
    .row-4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px}
    .row > div,.row-3>div,.row-4>div{display:block}
    button,.btn{padding:10px 16px;border:none;background:#415a77;color:#fff;border-radius:6px;cursor:pointer}
    button:hover,.btn:hover{background:#778da9}
    .alert{background:#123;color:#cfe3ff;padding:10px;border-radius:6px;margin-bottom:12px}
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

  <h2>Study Schedule</h2>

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

  <!-- الخطوة 2: إدارة الجدول لنفس التخصص + السمستر (مع Timer) -->
  <?php if ($step === 2): ?>
    <!-- عرض الصفوف الحالية -->
    <table>
      <tr>
        <th>#</th>
        <th>Batch</th>
        <th>Subject</th>
        <th>Day</th>
        <th>Start</th>
        <th>End</th>
        <th>From</th>
        <th>To</th>
        <th>Actions</th>
      </tr>
      <?php if ($schedule_rows && $schedule_rows->num_rows): ?>
        <?php while($r=$schedule_rows->fetch_assoc()): ?>
          <tr>
            <td><?php echo (int)$r['id']; ?></td>
            <td><?php echo htmlspecialchars($r['batch']); ?></td>
            <td><?php echo htmlspecialchars($r['subject']); ?></td>
            <td><?php echo htmlspecialchars($r['day']); ?></td>
            <td><?php echo htmlspecialchars($r['time_start']); ?></td>
            <td><?php echo htmlspecialchars($r['time_end']); ?></td>
            <td><?php echo htmlspecialchars($r['effective_from']); ?></td>
            <td><?php echo htmlspecialchars($r['effective_to']); ?></td>
            <td>
              <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="delete_row">
                <input type="hidden" name="selected_spec" value="<?php echo (int)$selected_spec; ?>">
                <input type="hidden" name="selected_sem"  value="<?php echo (int)$selected_sem; ?>">
                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                <button type="submit" onclick="return confirm('Delete this row?')">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="9" style="text-align:center">No active rows for this specialization & semester (by timer).</td></tr>
      <?php endif; ?>
    </table>

    <!-- إضافة صف جديد (مع Timer) -->
    <div class="panel">
      <h2 style="text-align:center;margin-top:0;margin-bottom:20px">Add New Slot</h2>
      <form method="post">
        <input type="hidden" name="action" value="add_row">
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
            <label for="batch">Batch (optional)</label>
            <input type="text" id="batch" name="batch" placeholder="e.g. 2025 / Group A">
          </div>
        </div>

        <div class="row-3">
          <div>
            <label for="day">Day</label>
            <select id="day" name="day" required>
              <option value="">-- Select Day --</option>
              <?php
                $days = ['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'];
                foreach($days as $d){
                  echo "<option value=\"$d\">$d</option>";
                }
              ?>
            </select>
          </div>
          <div>
            <label for="time_start">Start</label>
            <input type="time" id="time_start" name="time_start" required>
          </div>
          <div>
            <label for="time_end">End</label>
            <input type="time" id="time_end" name="time_end" required>
          </div>
        </div>

        <!-- نطاق السريان (Timer) -->
        <div class="row">
          <div>
            <label for="effective_from">Effective From (optional)</label>
            <input type="date" id="effective_from" name="effective_from">
          </div>
          <div>
            <label for="effective_to">Effective To (optional)</label>
            <input type="date" id="effective_to" name="effective_to">
          </div>
        </div>

        <button type="submit">Add Slot</button>
      </form>

      <div style="opacity:.85;font-size:13px;margin-top:10px">
        Specialization ID: <strong><?php echo (int)$selected_spec; ?></strong> — Semester: <strong><?php echo (int)$selected_sem; ?></strong>
      </div>
    </div>
  <?php endif; ?>

</div>

</body>
</html>
