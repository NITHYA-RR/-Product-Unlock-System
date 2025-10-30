<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($user_id, $hashed_password);

    if ($stmt->num_rows > 0 && $stmt->fetch()) {
        if (password_verify($password, $hashed_password)) {
            // Successful login: set session and redirect
            $_SESSION['user_id'] = $user_id;
            header("Location: product/dashboard.php");
            exit;
        } else {
            // Wrong password
            $error = "Invalid email or password.";
        }
    } else {
        // User not found
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <!-- Head includes (from universal) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
</head>
<body style="background: #f8fafc;">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
      <div class="card shadow border-0">
        <div class="card-body p-4">
          <h3 class="mb-4 text-center text-primary"><i class="bi bi-box-arrow-in-right"></i> Login</h3>
          <!-- Display error if there is one -->
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" class="form-control" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-box-arrow-in-right"></i> Login
            </button>
          </form>
          <div class="text-center mt-3">
            <a href="signup.php" class="text-decoration-none text-muted">
              <i class="bi bi-person-plus"></i> New user? Sign up
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
