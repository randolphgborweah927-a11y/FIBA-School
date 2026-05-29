<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$conn = get_db_connection();
$messages = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_student') {
        $student_id = trim($_POST['student_id'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $class = trim($_POST['class'] ?? 'Grade 10');
        $password = $_POST['password'] ?? 'student123';

        if (!$student_id || !$full_name || !$email || !$password) {
            $error = 'Please provide student ID, name, email and password.';
        } else {
            $stmt = $conn->prepare('INSERT INTO students (student_id, full_name, email, class, status) VALUES (?, ?, ?, ?, ?)');
            $status = 'Active';
            $stmt->bind_param('sssss', $student_id, $full_name, $email, $class, $status);
            if ($stmt->execute()) {
                create_user('student', $student_id, $full_name, $email, $password);
                $messages[] = 'Student added successfully.';
            } else {
                $error = 'Unable to add student: ' . $conn->error;
            }
        }
    }

    if ($action === 'add_teacher') {
        $teacher_id = trim($_POST['teacher_id'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? 'General');
        $qualification = trim($_POST['qualification'] ?? '');
        $password = $_POST['password'] ?? 'teacher123';

        if (!$teacher_id || !$full_name || !$email || !$password) {
            $error = 'Please provide teacher ID, name, email and password.';
        } else {
            $stmt = $conn->prepare('INSERT INTO teachers (teacher_id, full_name, email, department, qualification, status) VALUES (?, ?, ?, ?, ?, ?)');
            $status = 'Active';
            $stmt->bind_param('ssssss', $teacher_id, $full_name, $email, $department, $qualification, $status);
            if ($stmt->execute()) {
                create_user('teacher', $teacher_id, $full_name, $email, $password);
                $messages[] = 'Teacher added successfully.';
            } else {
                $error = 'Unable to add teacher: ' . $conn->error;
            }
        }
    }

    if ($action === 'add_news') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $published_at = trim($_POST['published_at'] ?? date('Y-m-d'));
        if (!$title || !$content) {
            $error = 'News title and content are required.';
        } else {
            $stmt = $conn->prepare('INSERT INTO news (title, content, published_at) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $title, $content, $published_at);
            if ($stmt->execute()) {
                $messages[] = 'News item published successfully.';
            } else {
                $error = 'Unable to publish news: ' . $conn->error;
            }
        }
    }

    if ($action === 'add_gallery') {
      $title = trim($_POST['title'] ?? '');
      $category = trim($_POST['category'] ?? 'Campus');
      $image_path = '';

      // Handle uploaded file if provided
      if (!empty($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../images/uploads';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $tmp = $_FILES['image_file']['tmp_name'];
        $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['image_file']['name']));
        $destName = 'gallery_' . time() . '_' . $name;
        $dest = $uploadDir . '/' . $destName;
        if (move_uploaded_file($tmp, $dest)) {
          $image_path = 'images/uploads/' . $destName;
        }
      }

      // Fallback to manual path input
      if (!$image_path) {
        $image_path = trim($_POST['image_path'] ?? 'images/hero1.jpeg');
      }

      if (!$title || !$image_path) {
        $error = 'Gallery title and image are required.';
      } else {
        $stmt = $conn->prepare('INSERT INTO gallery (title, image_path, category) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $title, $image_path, $category);
        if ($stmt->execute()) {
          $messages[] = 'Gallery item added successfully.';
        } else {
          $error = 'Unable to add gallery item: ' . $conn->error;
        }
      }
    }

    if ($action === 'edit_student') {
      $id = intval($_POST['id'] ?? 0);
      $student_id = trim($_POST['student_id'] ?? '');
      $old_student_id = trim($_POST['old_identifier'] ?? '');
      $full_name = trim($_POST['full_name'] ?? '');
      $email = trim($_POST['email'] ?? '');
      $class = trim($_POST['class'] ?? '');
      if ($id && $student_id && $full_name) {
        $stmt = $conn->prepare('UPDATE students SET student_id = ?, full_name = ?, email = ?, class = ? WHERE id = ?');
        $stmt->bind_param('ssssi', $student_id, $full_name, $email, $class, $id);
        if ($stmt->execute()) {
          $stmtU = $conn->prepare('UPDATE users SET identifier = ?, full_name = ?, email = ? WHERE role = ? AND identifier = ?');
          $role = 'student';
          $oldIdentifier = $old_student_id ?: $student_id;
          $stmtU->bind_param('sssss', $student_id, $full_name, $email, $role, $oldIdentifier);
          $stmtU->execute();
          $messages[] = 'Student record updated.';
        } else {
          $error = 'Unable to update student: ' . $conn->error;
        }
      } else {
        $error = 'Missing student fields for update.';
      }
    }

    if ($action === 'edit_teacher') {
      $id = intval($_POST['id'] ?? 0);
      $teacher_id = trim($_POST['teacher_id'] ?? '');
      $old_teacher_id = trim($_POST['old_identifier'] ?? '');
      $full_name = trim($_POST['full_name'] ?? '');
      $email = trim($_POST['email'] ?? '');
      $department = trim($_POST['department'] ?? '');
      $qualification = trim($_POST['qualification'] ?? '');
      if ($id && $teacher_id && $full_name) {
        $stmt = $conn->prepare('UPDATE teachers SET teacher_id = ?, full_name = ?, email = ?, department = ?, qualification = ? WHERE id = ?');
        $stmt->bind_param('sssssi', $teacher_id, $full_name, $email, $department, $qualification, $id);
        if ($stmt->execute()) {
          $stmtU = $conn->prepare('UPDATE users SET identifier = ?, full_name = ?, email = ? WHERE role = ? AND identifier = ?');
          $role = 'teacher';
          $oldIdentifier = $old_teacher_id ?: $teacher_id;
          $stmtU->bind_param('sssss', $teacher_id, $full_name, $email, $role, $oldIdentifier);
          $stmtU->execute();
          $messages[] = 'Teacher record updated.';
        } else {
          $error = 'Unable to update teacher: ' . $conn->error;
        }
      } else {
        $error = 'Missing teacher fields for update.';
      }
    }

    if ($action === 'update_admission') {
      $id = intval($_POST['id'] ?? 0);
      $status = trim($_POST['status'] ?? 'Pending');
      if ($id) {
        $stmt = $conn->prepare('UPDATE admissions SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $id);
        if ($stmt->execute()) {
          $messages[] = 'Admission status updated.';
        } else {
          $error = 'Unable to update admission: ' . $conn->error;
        }
      }
    }

    if ($action === 'add_admission') {
        $applicant_name = trim($_POST['applicant_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $status = trim($_POST['status'] ?? 'Pending');
        $notes = trim($_POST['notes'] ?? '');
        if (!$applicant_name || !$email) {
            $error = 'Applicant name and email are required.';
        } else {
            $stmt = $conn->prepare('INSERT INTO admissions (applicant_name, email, status, notes) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $applicant_name, $email, $status, $notes);
            if ($stmt->execute()) {
                $messages[] = 'Admission record saved successfully.';
            } else {
                $error = 'Unable to save admission record: ' . $conn->error;
            }
        }
    }

    if ($action === 'backup') {
        $data = [];
        foreach (['users','students','teachers','subjects','classes','grades','attendance','gallery','news','admissions'] as $table) {
            $result = $conn->query("SELECT * FROM {$table}");
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $data[$table] = $rows;
        }
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="fiba_backup_' . date('Ymd_His') . '.json"');
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }
}

$students = $conn->query('SELECT * FROM students ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
$teachers = $conn->query('SELECT * FROM teachers ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
$newsItems = $conn->query('SELECT * FROM news ORDER BY published_at DESC')->fetch_all(MYSQLI_ASSOC);
$galleryItems = $conn->query('SELECT * FROM gallery ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
$admissions = $conn->query('SELECT * FROM admissions ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard — FIBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
  </head>
  <body>
    <div class="d-flex admin-page">
      <aside class="dashboard-sidebar bg-deepblue text-white p-4">
        <div class="mb-4">
          <h3>FIBA Admin</h3>
          <p class="small">Manage school records</p>
        </div>
        <nav class="nav flex-column gap-2">
          <a class="nav-link text-white" href="#students">Students</a>
          <a class="nav-link text-white" href="#teachers">Teachers</a>
          <a class="nav-link text-white" href="#news">News</a>
          <a class="nav-link text-white" href="#gallery">Gallery</a>
          <a class="nav-link text-white" href="#admissions">Admissions</a>
          <a class="nav-link text-white" href="#backup">Backup</a>
        </nav>
        <div class="mt-auto pt-4 border-top border-white/10">
          <a class="btn btn-outline-light w-100" href="logout.php">Logout</a>
        </div>
      </aside>
      <main class="dashboard-content p-4 bg-light flex-grow-1">
        <div class="container-fluid">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
              <h1>Admin Dashboard</h1>
              <p class="text-muted">Add students, teachers, gallery images, news and admissions quickly.</p>
            </div>
          </div>
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>
          <?php foreach ($messages as $message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
          <?php endforeach; ?>

          <section id="students" class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2>Students</h2>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#studentForm">Add Student</button>
            </div>
            <div class="collapse mb-4" id="studentForm">
              <div class="card p-4 shadow-sm">
                <form method="post">
                  <input type="hidden" name="action" value="add_student">
                  <div class="row g-3">
                    <div class="col-md-6"><input name="student_id" class="form-control" placeholder="Student ID (e.g. STU-1002)" required></div>
                    <div class="col-md-6"><input name="full_name" class="form-control" placeholder="Full name" required></div>
                    <div class="col-md-6"><input name="email" type="email" class="form-control" placeholder="Email" required></div>
                    <div class="col-md-6"><input name="class" class="form-control" placeholder="Class (e.g. Grade 10)"></div>
                    <div class="col-md-6"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
                    <div class="col-12"><button class="btn btn-success">Create Student Account</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="table-responsive shadow-sm rounded">
              <table class="table table-striped bg-white mb-0">
                <thead><tr><th>ID</th><th>Student ID</th><th>Name</th><th>Email</th><th>Class</th></tr></thead>
                <tbody>
                  <?php foreach ($students as $student): ?>
                    <tr><td><?php echo $student['id']; ?></td><td><?php echo htmlspecialchars($student['student_id']); ?></td><td><?php echo htmlspecialchars($student['full_name']); ?></td><td><?php echo htmlspecialchars($student['email']); ?></td><td><?php echo htmlspecialchars($student['class']); ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section id="teachers" class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2>Teachers</h2>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#teacherForm">Add Teacher</button>
            </div>
            <div class="collapse mb-4" id="teacherForm">
              <div class="card p-4 shadow-sm">
                <form method="post">
                  <input type="hidden" name="action" value="add_teacher">
                  <div class="row g-3">
                    <div class="col-md-6"><input name="teacher_id" class="form-control" placeholder="Teacher ID (e.g. TCH-1002)" required></div>
                    <div class="col-md-6"><input name="full_name" class="form-control" placeholder="Full name" required></div>
                    <div class="col-md-6"><input name="email" type="email" class="form-control" placeholder="Email" required></div>
                    <div class="col-md-6"><input name="department" class="form-control" placeholder="Department"></div>
                    <div class="col-md-6"><input name="qualification" class="form-control" placeholder="Qualification"></div>
                    <div class="col-md-6"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
                    <div class="col-12"><button class="btn btn-success">Create Teacher Account</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="table-responsive shadow-sm rounded">
              <table class="table table-striped bg-white mb-0">
                <thead><tr><th>ID</th><th>Teacher ID</th><th>Name</th><th>Email</th><th>Department</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($teachers as $teacher): ?>
                    <tr>
                      <td><?php echo $teacher['id']; ?></td>
                      <td><?php echo htmlspecialchars($teacher['teacher_id']); ?></td>
                      <td><?php echo htmlspecialchars($teacher['full_name']); ?></td>
                      <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                      <td><?php echo htmlspecialchars($teacher['department']); ?></td>
                      <td>
                        <details class="p-2">
                          <summary class="btn btn-sm btn-outline-secondary">Edit</summary>
                          <form method="post" class="mt-3">
                            <input type="hidden" name="action" value="edit_teacher">
                            <input type="hidden" name="id" value="<?php echo $teacher['id']; ?>">
                            <input type="hidden" name="old_identifier" value="<?php echo htmlspecialchars($teacher['teacher_id']); ?>">
                            <div class="row g-2">
                              <div class="col-12"><input name="teacher_id" value="<?php echo htmlspecialchars($teacher['teacher_id']); ?>" class="form-control form-control-sm" required></div>
                              <div class="col-12"><input name="full_name" value="<?php echo htmlspecialchars($teacher['full_name']); ?>" class="form-control form-control-sm" required></div>
                              <div class="col-12"><input name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" class="form-control form-control-sm"></div>
                              <div class="col-12"><input name="department" value="<?php echo htmlspecialchars($teacher['department']); ?>" class="form-control form-control-sm"></div>
                              <div class="col-12"><input name="qualification" value="<?php echo htmlspecialchars($teacher['qualification']); ?>" class="form-control form-control-sm"></div>
                              <div class="col-12"><button class="btn btn-sm btn-primary w-100">Save</button></div>
                            </div>
                          </form>
                        </details>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section id="news" class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2>News & Events</h2>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newsForm">Publish News</button>
            </div>
            <div class="collapse mb-4" id="newsForm">
              <div class="card p-4 shadow-sm">
                <form method="post">
                  <input type="hidden" name="action" value="add_news">
                  <div class="row g-3">
                    <div class="col-md-6"><input name="title" class="form-control" placeholder="News title" required></div>
                    <div class="col-md-6"><input name="published_at" type="date" class="form-control" value="<?php echo date('Y-m-d'); ?>"></div>
                    <div class="col-12"><textarea name="content" class="form-control" rows="4" placeholder="News content" required></textarea></div>
                    <div class="col-12"><button class="btn btn-success">Publish News</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="row g-3">
              <?php foreach ($newsItems as $news): ?>
                <div class="col-md-6"><div class="card p-3 shadow-sm"><h6><?php echo htmlspecialchars($news['title']); ?></h6><p class="small text-muted"><?php echo htmlspecialchars($news['published_at']); ?></p><p><?php echo htmlspecialchars($news['content']); ?></p></div></div>
              <?php endforeach; ?>
            </div>
          </section>

          <section id="gallery" class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2>Gallery</h2>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#galleryForm">Add Gallery Item</button>
            </div>
            <div class="collapse mb-4" id="galleryForm">
              <div class="card p-4 shadow-sm">
                <form method="post" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="add_gallery">
                  <div class="row g-3">
                    <div class="col-md-6"><input name="title" class="form-control" placeholder="Gallery title" required></div>
                    <div class="col-md-6"><input name="image_path" class="form-control" placeholder="Image path (e.g. images/hero1.jpeg)"></div>
                    <div class="col-md-6"><input type="file" name="image_file" class="form-control" accept="image/*"></div>
                    <div class="col-md-6"><input name="category" class="form-control" placeholder="Category"></div>
                    <div class="col-12"><button class="btn btn-success">Add Gallery Item</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="row g-3">
              <?php foreach ($galleryItems as $item): ?>
                <div class="col-sm-6 col-lg-4"><div class="card card-img-cover"><img src="../<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>"></div></div>
              <?php endforeach; ?>
            </div>
          </section>

          <section id="admissions" class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2>Admissions</h2>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#admissionForm">Add Admission</button>
            </div>
            <div class="collapse mb-4" id="admissionForm">
              <div class="card p-4 shadow-sm">
                <form method="post">
                  <input type="hidden" name="action" value="add_admission">
                  <div class="row g-3">
                    <div class="col-md-6"><input name="applicant_name" class="form-control" placeholder="Applicant name" required></div>
                    <div class="col-md-6"><input name="email" type="email" class="form-control" placeholder="Email" required></div>
                    <div class="col-md-6"><input name="status" class="form-control" placeholder="Status (Pending, Accepted)"></div>
                    <div class="col-12"><textarea name="notes" class="form-control" rows="3" placeholder="Notes"></textarea></div>
                    <div class="col-12"><button class="btn btn-success">Save Admission</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="table-responsive shadow-sm rounded">
              <table class="table table-striped bg-white mb-0">
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>Notes</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($admissions as $admission): ?>
                    <tr>
                      <td><?php echo $admission['id']; ?></td>
                      <td><?php echo htmlspecialchars($admission['applicant_name']); ?></td>
                      <td><?php echo htmlspecialchars($admission['email']); ?></td>
                      <td><?php echo htmlspecialchars($admission['status']); ?></td>
                      <td><?php echo htmlspecialchars($admission['notes']); ?></td>
                      <td>
                        <form method="post" class="d-flex gap-2 flex-wrap">
                          <input type="hidden" name="action" value="update_admission">
                          <input type="hidden" name="id" value="<?php echo $admission['id']; ?>">
                          <select name="status" class="form-select form-select-sm w-auto">
                            <option value="Pending" <?php echo $admission['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Accepted" <?php echo $admission['status'] === 'Accepted' ? 'selected' : ''; ?>>Accepted</option>
                            <option value="Rejected" <?php echo $admission['status'] === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                          </select>
                          <button class="btn btn-sm btn-primary">Save</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section id="backup" class="mb-5">
            <div class="card p-4 shadow-sm">
              <h2>Backup Database</h2>
              <p class="text-muted">Download a JSON backup of your current school data.</p>
              <form method="post"><input type="hidden" name="action" value="backup"><button class="btn btn-outline-primary">Download Backup</button></form>
            </div>
          </section>
        </div>
      </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
