<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';

// Form processing before HTML output
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if ($username && $email && $password) {
        $stmt = $conn->prepare("INSERT INTO users (email, username, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $username, $password);
        if ($stmt->execute()) {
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
            $error = "Signup failed. Try again.";
        }
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sign Up</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
</head>
<body style="background: #f8fafc;">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <h3 class="mb-4 text-center text-primary"><i class="bi bi-person-plus-fill"></i> Create Account</h3>

                    <!-- Show error message if any -->
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <!-- Add autocomplete off on form plus hidden dummy field -->
                    <form method="POST" autocomplete="off" novalidate>
                        <!-- Hidden dummy input to trick browsers -->
                        <input type="text" name="prevent_autofill" id="prevent_autofill" style="display:none" autocomplete="off">

                        <div class="mb-3">
                            <label class="form-label" for="usernameField">Username</label>
                            <input type="text" class="form-control" id="usernameField" name="username" required autocomplete="off" autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="emailField">Email</label>
                            <input type="email" class="form-control" id="emailField" name="email" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="passwordField">Password</label>
                            <input type="password" class="form-control" id="passwordField" name="password" required autocomplete="new-password">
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
