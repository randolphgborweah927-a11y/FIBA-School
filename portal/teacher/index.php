<?php
require_once __DIR__ . '/../../includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = trim($_POST['teacher_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($teacher_id === '' || $password === '') {
        $error = 'Please enter your teacher ID and password.';
    } else {
        $user = get_user_by_identifier('teacher', $teacher_id);
        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            redirect('dashboard.php');
        }
        $error = 'Invalid teacher ID or password.';
    }
}
?><!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Login — FIBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../css/style.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
          <div class="card shadow-sm border-0 p-4">
            <h2 class="mb-3">Teacher Login</h2>
            <p class="text-muted mb-4">Use your teacher ID to access your class list, schedules and announcements.</p>
            <?php if ($error): ?>
              <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
              <div class="mb-3"><label class="form-label">Teacher ID</label><input type="text" name="teacher_id" class="form-control" placeholder="TCH-1001" required></div>
              <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" placeholder="Password" required></div>
              <button class="btn btn-primary w-100">Login</button>
            </form>
            <p class="small text-muted mt-3 mb-0">Default teacher: TCH-1001 / teacher123</p>
          </div>
          <div class="text-center mt-3"><a href="../../index.html" class="text-decoration-none">Return to home</a></div>
        </div>
      </div>
    </div>
  </body>
</html>
