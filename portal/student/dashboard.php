<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role(['student']);

$user = current_user();
$student_id = $user['identifier'];
$student = get_student_profile($student_id);
$conn = get_db_connection();

$stmt = $conn->prepare('SELECT g.*, s.name AS subject_name FROM grades g LEFT JOIN subjects s ON g.subject_id = s.id WHERE g.student_id = ? ORDER BY g.created_at DESC');
$stmt->bind_param('s', $student_id);
$stmt->execute();
$grades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt2 = $conn->prepare('SELECT * FROM attendance WHERE student_id = ? ORDER BY date DESC LIMIT 10');
$stmt2->bind_param('s', $student_id);
$stmt2->execute();
$attendance = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$totalPresent = 0;
$totalAbsent = 0;
foreach ($attendance as $row) {
    if ($row['status'] === 'Present') $totalPresent++;
    if ($row['status'] === 'Absent') $totalAbsent++;
}

?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Dashboard — FIBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../css/style.css" rel="stylesheet">
  </head>
  <body>
    <div class="container my-5">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
        <div>
          <h1>Student Dashboard</h1>
          <p class="text-muted">Welcome back, <?php echo htmlspecialchars($student['full_name'] ?? $user['full_name']); ?>.</p>
        </div>
        <div>
          <a class="btn btn-outline-primary" href="logout.php">Logout</a>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="card p-4 shadow-sm"><h5>Student</h5><p class="mb-0"><?php echo htmlspecialchars($student_id); ?></p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card p-4 shadow-sm"><h5>Class</h5><p class="mb-0"><?php echo htmlspecialchars($student['class'] ?? 'N/A'); ?></p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card p-4 shadow-sm"><h5>Present</h5><p class="display-6 mb-0"><?php echo $totalPresent; ?></p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card p-4 shadow-sm"><h5>Absent</h5><p class="display-6 mb-0"><?php echo $totalAbsent; ?></p></div></div>
      </div>

      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h4 class="card-title">Grades & Results</h4>
          <?php if (count($grades) === 0): ?>
            <p class="text-muted">No grades have been entered yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Subject</th><th>Term</th><th>Score</th><th>Comments</th></tr></thead>
                <tbody>
                  <?php foreach ($grades as $grade): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($grade['subject_name'] ?: 'Unknown'); ?></td>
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
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm p-4">
            <h4>Attendance</h4>
            <p class="text-muted mb-3">Latest attendance entries.</p>
            <?php if (count($attendance) === 0): ?>
              <p class="text-muted">No attendance records found.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush">
                <?php foreach ($attendance as $entry): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?php echo htmlspecialchars($entry['date']); ?> — <?php echo htmlspecialchars($entry['status']); ?></span>
                    <span class="text-muted small"><?php echo htmlspecialchars($entry['remarks']); ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm p-4">
            <h4>Report Card</h4>
            <p class="text-muted">Download your latest report card file.</p>
            <a class="btn btn-primary" href="report_card.php">Download Report Card</a>
          </div>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
