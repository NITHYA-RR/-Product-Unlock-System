<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = null;

// Handle new product insert form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['product_name']);
    $desc = trim($_POST['product_desc']);
    $category_id = intval($_POST['category_id']);
    $amount = floatval($_POST['amount']);
    $validity_days = intval($_POST['validity_days']);


    if ($name && $desc && $category_id && $amount && $validity_days) {
        $stmt = $conn->prepare("INSERT INTO products (name, category_id, description, amount, validity_days, created_date) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sisdi", $name, $category_id, $desc, $amount, $validity_days);
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => 'Product added successfully!'];
        } else {
            $message = ['type' => 'danger', 'text' => "Error: " . htmlspecialchars($conn->error)];
        }
    } else {
        $message = ['type' => 'warning', 'text' => 'Please fill in all fields correctly.'];
    }
}

$categories_result = $conn->query("SELECT id, category_name FROM categories");


$unlocked_products = [];
$unlock_res = $conn->query("SELECT product_id FROM user_unlocked_products WHERE user_id = $user_id");
if ($unlock_res) {
    while ($row = $unlock_res->fetch_assoc()) {
        $unlocked_products[] = $row['product_id'];
    }
}

// Include created_date in SELECT
$products_result = $conn->query("SELECT p.id, p.name, p.description, p.amount, p.validity_days, p.created_date, c.category_name 
                                FROM products p JOIN categories c ON p.category_id = c.id");
if (!$products_result) {
    die("Failed to load products: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Dashboard - Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" rel="stylesheet" />
<style>
  .toast-container {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 1080;
  }
  .card-title {
    font-size: 1.1rem;
  }
  .card-text, .card-subtitle {
    font-size: 0.9rem;
  }
  .created-date {
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
  }
</style>
</head>
<body style="background: #f8fafc;">


<div class="toast-container">
<?php if ($message): ?>
  <div id="liveToast" class="toast align-items-center text-bg-<?= htmlspecialchars($message['type']) ?> border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
    <div class="d-flex">
      <div class="toast-body"><?= htmlspecialchars($message['text']) ?></div>
      <button type="button" id="toastCloseBtn" class="btn btn-sm btn-light me-2 m-auto" aria-label="Close">OK</button>
    </div>
  </div>
<?php endif; ?>
</div>

<div class="container py-4">
  <h2 class="mb-4 text-center text-primary"><i class="bi bi-box-seam"></i> My Products</h2>

  <div class="text-center my-3">
    <button type="button" id="openModalBtn" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">
      <i class="bi bi-plus-circle"></i> Add Product
    </button>
  </div>


  <!-- Product list -->
  <div class="row g-3">
    <?php while ($product = $products_result->fetch_assoc()): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="card shadow-sm h-100">
          <div class="card-body d-flex flex-column">
            <h5 class="card-title d-flex align-items-center justify-content-between">
              <?= htmlspecialchars($product['name']) ?>
              <?php if (in_array($product['id'], $unlocked_products)): ?>
                <span class="badge bg-success" title="Unlocked"><i class="bi bi-unlock-fill"></i> Unlock</span>
              <?php else: ?>
                <span class="badge bg-secondary" title="Locked"><i class="bi bi-lock-fill"></i> Locked</span>
              <?php endif; ?>
            </h5>
            <h6 class="card-subtitle mb-2 text-muted"><?= htmlspecialchars($product['category_name']) ?></h6>
            <p class="card-text"><?= htmlspecialchars($product['description']) ?></p>

            <!-- Created date display -->
            <p class="created-date">
              Created: 
              <?= !empty($product['created_date']) ? date('F j, Y, g:i a', strtotime($product['created_date'])) : 'Unknown'; ?>
            </p>

            <div class="mt-auto">
              <p class="mb-1"><strong>Price:</strong> $<?= number_format($product['amount'], 2) ?></p>
              <p class="mb-0"><strong>Validity:</strong> <?= $product['validity_days'] ?> days</p>
            </div>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>


<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" class="needs-validation" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="addProductModalLabel"><i class="bi bi-plus-circle"></i> Add New Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="product_name_modal" class="form-label">Product Name</label>
              <input id="product_name_modal" name="product_name" type="text" class="form-control" required />
              <div class="invalid-feedback">Please enter the product name.</div>
            </div>

            <div class="col-md-6">
              <label for="category_id_modal" class="form-label">Category</label>
              <select id="category_id_modal" name="category_id" class="form-select" required>
                <option value="" selected disabled>Select Category</option>
                <?php $categories_result->data_seek(0); ?>
                <?php while ($cat = $categories_result->fetch_assoc()): ?>
                  <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                <?php endwhile; ?>
              </select>
              <div class="invalid-feedback">Please select a category.</div>
            </div>

            <div class="col-md-4">
              <label for="amount_modal" class="form-label">Amount ($)</label>
              <input id="amount_modal" name="amount" type="number" min="0" step="0.01" class="form-control" required />
              <div class="invalid-feedback">Please enter a valid amount.</div>
            </div>

            <div class="col-md-4">
              <label for="validity_days_modal" class="form-label">Validity (Days)</label>
              <input id="validity_days_modal" name="validity_days" type="number" min="1" class="form-control" required />
              <div class="invalid-feedback">Please enter the validity in days.</div>
            </div>

            <div class="col-md-4">
              <label for="product_desc_modal" class="form-label">Description</label>
              <input id="product_desc_modal" name="product_desc" type="text" class="form-control" required />
              <div class="invalid-feedback">Please enter product description.</div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  (() => {
    // Bootstrap form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
      form.addEventListener('submit', e => {
        if (!form.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });

    // Auto hide modal after successful product add
    <?php if ($message && $message['type'] === 'success'): ?>
      const modalEl = document.getElementById('addProductModal');
      const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
      modalInstance.hide();
      // Optionally reload page to show updated products list:
      // window.location.reload();
    <?php endif; ?>
  })();
</script>

</body>
</html>
