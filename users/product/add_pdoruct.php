<?php
session_start();
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

$error_add_product = "";
$message_add_product = "";

// Fetch categories
$categories = [];
$cat_result = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
if ($cat_result) {
    while ($cat = $cat_result->fetch_assoc()) {
        $categories[] = $cat;
    }
    $cat_result->free();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use null coalescing operator to safely retrieve POST values
    $product_name = trim($_POST['product_name'] ?? '');
    $product_category = intval($_POST['product_category'] ?? 0);
    $product_desc = trim($_POST['product_desc'] ?? '');
    $product_amount = floatval($_POST['product_amount'] ?? 0);
    $validity_days = intval($_POST['validity_days'] ?? 0);
    $referral = floatval($_POST['referral'] ?? 0);

    if (!$product_name || !$product_desc || !$product_category || $product_amount <= 0 || $validity_days <= 0 || $referral <= 0) {
        $error_add_product = "All product fields are required, and amount/validity days/referral must be positive.";
    } else {
        $stmt = $conn->prepare("INSERT INTO products (name, category_id, description, amount, validity_days, referral, created_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sisdis", $product_name, $product_category, $product_desc, $product_amount, $validity_days, $referral);
        if ($stmt->execute()) {
            $message_add_product = "Product added successfully.";
        } else {
            $error_add_product = "Error adding product: " . htmlspecialchars($conn->error);
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
        }
        .form-container {
            max-width: 600px;
            padding: 30px;
            margin: 5vh auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .form-control, .form-select, textarea {
            height: 38px;
            font-size: 14px;
        }
        textarea {
            height: 80px;
        }
        h1 {
            font-size: 1.75rem;
            margin-bottom: 1.5rem;
        }
        button {
            padding: 6px 18px;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h1>Add New Product</h1>

    <?php if (!empty($error_add_product)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_add_product) ?></div>
    <?php elseif (!empty($message_add_product)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message_add_product) ?></div>
    <?php endif; ?>

    <form method="POST" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" class="form-control" name="product_name" id="product_name" required autocomplete="off"/>
            <div class="invalid-feedback">Please enter the product name.</div>
        </div>

        <div class="mb-3">
            <label for="product_category" class="form-label">Product Category</label>
            <select id="product_category" name="product_category" class="form-select" required>
                <option value="" disabled selected>Select category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['category_name'] ?? 'Unknown') ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Please choose a category.</div>
        </div>

        <div class="mb-3">
            <label for="product_desc" class="form-label">Description</label>
            <textarea class="form-control" name="product_desc" id="product_desc" required autocomplete="off"></textarea>
            <div class="invalid-feedback">Please enter the product description.</div>
        </div>

        <div class="mb-3">
            <label for="product_amount" class="form-label">Amount</label>
            <input type="number" step="0.01" min="0" class="form-control" name="product_amount" id="product_amount" required autocomplete="off"/>
            <div class="invalid-feedback">Please enter a valid product amount.</div>
        </div>

        <div class="mb-3">
            <label for="validity_days" class="form-label">Validity Days</label>
            <input type="number" min="1" class="form-control" name="validity_days" id="validity_days" required autocomplete="off"/>
            <div class="invalid-feedback">Please enter validity in days (must be at least 1).</div>
        </div>

        <div class="mb-3">
            <label for="referral" class="form-label">Referral</label>
            <input type="number" step="0.01" min="0" class="form-control" name="referral" id="referral" required autocomplete="off"/>
            <div class="invalid-feedback">Please enter Referral.</div>
        </div>

        <button type="submit" class="btn btn-success">Add Product</button>
        <a href="dashboard.php" class="btn btn-secondary ms-2">Back</a>
    </form>
</div>

<script>
    (function () {
        'use strict';
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
