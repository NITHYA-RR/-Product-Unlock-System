<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';

// Form processing: runs BEFORE HTML output
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Basic validation (add more for production)
    if ($username && $email && $password) {
        $stmt = $conn->prepare("INSERT INTO users (email, username, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $username, $password);
        if ($stmt->execute()) {
            // Optionally unlock the first product
            $user_id = $stmt->insert_id;
            $result = $conn->query("SELECT id FROM products ORDER BY id ASC LIMIT 1");
            $row = $result->fetch_assoc();
            $first_product_id = $row['id'] ?? null;
            if ($first_product_id) {
                $conn->query("INSERT INTO user_unlocked_products (user_id, product_id) VALUES ($user_id, $first_product_id)");
            }
            header("Location: login.php?registered=1");
            exit;
        } else {
            echo "<div class='alert alert-danger'>Signup failed. Try again.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>All fields are required.</div>";
    }
}
?>
<!-- Keep your form HTML here -->
<!DOCTYPE html>
<html>
<head>
    <title>Sign Up</title>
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
          <h3 class="mb-4 text-center text-primary"><i class="bi bi-person-plus-fill"></i> Create Account</h3>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" name="username" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" class="form-control" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-check-circle"></i> Sign Up
            </button>
          </form>
          <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none text-muted">
              <i class="bi bi-box-arrow-in-right"></i> Already have an account? Login
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
