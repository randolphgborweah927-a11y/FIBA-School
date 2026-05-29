<?php
require_once __DIR__ . '/../includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please fill in both email and password.';
    } else {
        $user = get_user_by_email($email);
        if ($user && $user['role'] === 'admin' && password_verify($password, $user['password'])) {
            login_user($user);
            redirect('dashboard.php');
        }
        $error = 'Invalid admin email or password.';
    }
}
?><!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — FIBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
          <div class="card shadow-sm border-0 p-4">
            <h2 class="mb-3">Admin Login</h2>
            <p class="text-muted mb-4">Use your admin email and password to manage the school system.</p>
            <?php if ($error): ?>
              <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
              <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
              </div>
              <button class="btn btn-primary w-100">Login</button>
            </form>
            <p class="small text-muted mt-3 mb-0">Default admin: admin@fiba.edu.lr / admin123</p>
          </div>
          <div class="text-center mt-3"><a href="../index.html" class="text-decoration-none">Return to home</a></div>
        </div>
      </div>
    </div>
  </body>
</html>
