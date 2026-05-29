<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role(['teacher']);

$user = current_user();
$teacher_id = $user['identifier'];
$teacher = get_teacher_profile($teacher_id);
$conn = get_db_connection();

$stmt = $conn->prepare('SELECT * FROM classes WHERE teacher_id = ? ORDER BY name');
$stmt->bind_param('s', $teacher_id);
$stmt->execute();
$classes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$grades = [];
$assignments = [];

// Teacher actions: add grade, upload assignment
$announcements = [];
// messages and error for UI feedback
$messages = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  if ($action === 'add_grade') {
    $student_id = trim($_POST['student_id'] ?? '');
    $subject_code = trim($_POST['subject'] ?? '');
    $term = trim($_POST['term'] ?? '');
    $score = intval($_POST['score'] ?? 0);
    $comments = trim($_POST['comments'] ?? '');
    if ($student_id && $subject_code && $term) {
      // ensure subject exists
      $stmtS = $conn->prepare('SELECT id FROM subjects WHERE code = ? LIMIT 1');
      $stmtS->bind_param('s', $subject_code);
      $stmtS->execute();
      $resS = $stmtS->get_result()->fetch_assoc();
      $subject_id = $resS['id'] ?? null;
      if (!$subject_id) {
        $stmtIns = $conn->prepare('INSERT INTO subjects (code, name) VALUES (?, ?)');
        $subName = $subject_code;
        $stmtIns->bind_param('ss', $subject_code, $subName);
        $stmtIns->execute();
        $subject_id = $conn->insert_id;
      }
      $stmtG = $conn->prepare('INSERT INTO grades (student_id, subject_id, term, score, comments, teacher_id) VALUES (?, ?, ?, ?, ?, ?)');
      $stmtG->bind_param('sisiis', $student_id, $subject_id, $term, $score, $comments, $teacher_id);
      if ($stmtG->execute()) {
        $messages[] = 'Grade saved successfully.';
      } else {
        $error = 'Unable to save grade: ' . $conn->error;
      }
    } else {
      $error = 'Student, subject and term are required to save a grade.';
    }
  }

  if ($action === 'upload_assignment') {
    // ensure assignments table exists
    $conn->query("CREATE TABLE IF NOT EXISTS assignments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      teacher_id VARCHAR(64) NOT NULL,
      title VARCHAR(191) NOT NULL,
      description TEXT DEFAULT '',
      file_path VARCHAR(255) DEFAULT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file_path = null;
    if (!empty($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
      $uploadDir = __DIR__ . '/../../uploads/assignments';
      if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
      $tmp = $_FILES['assignment_file']['tmp_name'];
      $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['assignment_file']['name']));
      $destName = 'assign_' . time() . '_' . $name;
      $dest = $uploadDir . '/' . $destName;
      if (move_uploaded_file($tmp, $dest)) {
        $file_path = 'uploads/assignments/' . $destName;
      }
    }
    if ($title) {
      $stmtA = $conn->prepare('INSERT INTO assignments (teacher_id, title, description, file_path) VALUES (?, ?, ?, ?)');
      $stmtA->bind_param('ssss', $teacher_id, $title, $description, $file_path);
      if ($stmtA->execute()) {
        $messages[] = 'Assignment uploaded.';
      } else {
        $error = 'Unable to upload assignment: ' . $conn->error;
      }
    } else {
      $error = 'Assignment title is required.';
    }
  }
}

$announcements = [];
$result = $conn->query('SELECT title, content AS body, created_at FROM news ORDER BY published_at DESC LIMIT 5');
if ($result) {
  $announcements = $result->fetch_all(MYSQLI_ASSOC);
}

$grades = [];
$stmtG = $conn->prepare('SELECT g.*, s.code AS subject_code, s.name AS subject_name FROM grades g LEFT JOIN subjects s ON g.subject_id = s.id WHERE g.teacher_id = ? ORDER BY g.created_at DESC LIMIT 10');
$stmtG->bind_param('s', $teacher_id);
$stmtG->execute();
$grades = $stmtG->get_result()->fetch_all(MYSQLI_ASSOC);

$assignments = [];
$resultAssign = $conn->query("SHOW TABLES LIKE 'assignments'");
if ($resultAssign && $resultAssign->num_rows) {
  $stmtA = $conn->prepare('SELECT * FROM assignments WHERE teacher_id = ? ORDER BY created_at DESC');
  $stmtA->bind_param('s', $teacher_id);
  $stmtA->execute();
  $assignments = $stmtA->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Dashboard — FIBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../css/style.css" rel="stylesheet">
  </head>
  <body>
    <div class="container my-5">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
        <div>
          <h1>Teacher Dashboard</h1>
          <p class="text-muted">Welcome, <?php echo htmlspecialchars($teacher['full_name'] ?? $user['full_name']); ?>.</p>
        </div>
        <div>
          <a class="btn btn-outline-primary" href="logout.php">Logout</a>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <?php foreach ($messages as $message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endforeach; ?>

      <section id="grade-actions" class="mb-5">
        <div class="card border-0 shadow-sm p-4 mb-4">
          <h3>Upload Grades</h3>
          <form method="post" class="row g-3">
            <input type="hidden" name="action" value="add_grade">
            <div class="col-md-4"><input name="student_id" class="form-control" placeholder="Student ID" required></div>
            <div class="col-md-4"><input name="subject" class="form-control" placeholder="Subject code (e.g. MATH)" required></div>
            <div class="col-md-4"><input name="term" class="form-control" placeholder="Term" required></div>
            <div class="col-md-3"><input name="score" type="number" min="0" max="100" class="form-control" placeholder="Score" required></div>
            <div class="col-md-9"><input name="comments" class="form-control" placeholder="Comments"></div>
            <div class="col-12"><button class="btn btn-success">Save Grade</button></div>
          </form>
        </div>

        <div class="card border-0 shadow-sm p-4">
          <h3>Upload Assignment</h3>
          <form method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="action" value="upload_assignment">
            <div class="col-md-6"><input name="title" class="form-control" placeholder="Assignment title" required></div>
            <div class="col-md-6"><input name="description" class="form-control" placeholder="Assignment description"></div>
            <div class="col-md-6"><input type="file" name="assignment_file" class="form-control" required></div>
            <div class="col-12"><button class="btn btn-primary">Upload Assignment</button></div>
          </form>
        </div>
      </section>

      <section id="grade-history" class="mb-5">
        <div class="card border-0 shadow-sm p-4 mb-4">
          <h3>Recent Grades</h3>
          <?php if (count($grades) === 0): ?>
            <p class="text-muted">No grades uploaded yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm table-striped mb-0">
                <thead><tr><th>Date</th><th>Student</th><th>Subject</th><th>Term</th><th>Score</th><th>Comments</th></tr></thead>
                <tbody>
                  <?php foreach ($grades as $grade): ?>
                    <tr>
                      <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($grade['created_at'] ?? 'now'))); ?></td>
                      <td><?php echo htmlspecialchars($grade['student_id']); ?></td>
                      <td><?php echo htmlspecialchars($grade['subject_code'] ?: $grade['subject_name'] ?: 'Unknown'); ?></td>
                      <td><?php echo htmlspecialchars($grade['term']); ?></td>
                      <td><?php echo htmlspecialchars($grade['score']); ?></td>
                      <td><?php echo htmlspecialchars($grade['comments']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
        <div class="card border-0 shadow-sm p-4 mb-4">
          <h3>Uploaded Assignments</h3>
          <?php if (count($assignments) === 0): ?>
            <p class="text-muted">No assignments uploaded yet.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($assignments as $assignment): ?>
                <li class="list-group-item">
                  <strong><?php echo htmlspecialchars($assignment['title']); ?></strong>
                  <div class="small text-muted"><?php echo htmlspecialchars($assignment['created_at']); ?></div>
                  <p class="mb-1"><?php echo htmlspecialchars($assignment['description']); ?></p>
                  <?php if ($assignment['file_path']): ?>
                    <a href="../../<?php echo htmlspecialchars($assignment['file_path']); ?>" target="_blank">Download file</a>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </section>

      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4"><div class="card p-4 shadow-sm"><h5>Teacher ID</h5><p class="mb-0"><?php echo htmlspecialchars($teacher_id); ?></p></div></div>
        <div class="col-sm-6 col-xl-4"><div class="card p-4 shadow-sm"><h5>Department</h5><p class="mb-0"><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></p></div></div>
        <div class="col-sm-6 col-xl-4"><div class="card p-4 shadow-sm"><h5>Classes</h5><p class="display-6 mb-0"><?php echo count($classes); ?></p></div></div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm p-4 h-100">
            <h4>Assigned Classes</h4>
            <?php if (count($classes) === 0): ?>
              <p class="text-muted">No assigned classes yet.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush">
                <?php foreach ($classes as $class): ?>
                  <li class="list-group-item">
                    <strong><?php echo htmlspecialchars($class['name']); ?></strong><br>
                    <span class="small text-muted">Section: <?php echo htmlspecialchars($class['section'] ?? 'N/A'); ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm p-4 h-100">
            <h4>Recent Announcements</h4>
            <?php if (count($announcements) === 0): ?>
              <p class="text-muted">No announcements published yet.</p>
            <?php else: ?>
              <div class="list-group list-group-flush">
                <?php foreach ($announcements as $announcement): ?>
                  <div class="list-group-item py-3">
                    <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                    <p class="mb-1 small text-muted"><?php echo htmlspecialchars(date('M d, Y', strtotime($announcement['created_at']))); ?></p>
                    <p class="mb-0"><?php echo htmlspecialchars($announcement['body']); ?></p>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
