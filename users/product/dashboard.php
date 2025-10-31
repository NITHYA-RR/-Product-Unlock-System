<?php
session_start();
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

$error_invite = "";
$message_invite = "";

// Fetch user info: username and referral_code count
$stmt = $conn->prepare("SELECT username, referral_code FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $referral_code);
$stmt->fetch();
$stmt->close();

// Handle invite form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invitee_email'])) {
    $invitee_email = filter_var(trim($_POST['invitee_email']), FILTER_VALIDATE_EMAIL);

    if (!$invitee_email) {
        $error_invite = "Please enter a valid email address.";
    } else {
        // Prevent inviting oneself
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($current_user_email);
        $stmt->fetch();
        $stmt->close();

        if (strcasecmp($invitee_email, $current_user_email) === 0) {
            $error_invite = "You cannot invite yourself.";
        } else {
            // Check if email already registered
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $invitee_email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error_invite = "This email is already registered.";
            }
            $stmt->close();

            if (!$error_invite) {
                // Check if already invited
                $stmt = $conn->prepare("SELECT id, referral_count FROM referrals WHERE inviter_user_id = ? AND invitee_email = ?");
                $stmt->bind_param("is", $user_id, $invitee_email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    // Increment referral_count for existing referral
                    $stmt->bind_result($referral_id, $referral_count);
                    $stmt->fetch();
                    $stmt->close();

                    $new_count = $referral_count + 1;
                    $stmt = $conn->prepare("UPDATE referrals SET referral_count = ? WHERE id = ?");
                    $stmt->bind_param("ii", $new_count, $referral_id);
                    if ($stmt->execute()) {
                        $message_invite = "Referral count incremented for existing invite.";

                        // Increment referral_code in users table
                        $referral_code++;
                        $stmt->close();
                        $stmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
                        $stmt->bind_param("ii", $referral_code, $user_id);
                        $stmt->execute();
                    } else {
                        $error_invite = "Error updating referral count: " . htmlspecialchars($conn->error);
                    }
                    $stmt->close();
                } else {
                    $stmt->close();
                    // Insert new referral with referral_count=1
                    $stmt = $conn->prepare("INSERT INTO referrals (inviter_user_id, invitee_email, referral_count, status, created_at) VALUES (?, ?, 1, 'pending', NOW())");
                    $stmt->bind_param("is", $user_id, $invitee_email);
                    if ($stmt->execute()) {
                        $message_invite = "Invite sent successfully.";

                        // Increment referral_code in users table
                        $referral_code++;
                        $stmt->close();
                        $stmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
                        $stmt->bind_param("ii", $referral_code, $user_id);
                        $stmt->execute();
                    } else {
                        $error_invite = "Error sending invite: " . htmlspecialchars($conn->error);
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// Fetch all products
$sql = "SELECT p.id, p.name, c.category_name AS category_name, p.description, p.amount,
        p.created_date, p.validity_days, p.referral
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.created_date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"/>
</head>
<body>
<div class="container py-5">
    <h1 class="mb-4">Welcome, <?= htmlspecialchars($username) ?></h1>

    <!-- Referral Info -->
    <div class="mb-3">
        <p><strong>Your Referral Count: </strong><?= $referral_code ?></p>
    </div>

    <!-- Invite Form -->
    <div class="mb-4">
        <form method="POST" novalidate>
            <?php if ($error_invite): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_invite) ?></div>
            <?php elseif ($message_invite): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message_invite) ?></div>
            <?php endif; ?>
            <div class="input-group">
                <input type="email" name="invitee_email" class="form-control" placeholder="Friend's email" required />
                <button class="btn btn-primary" type="submit">Send Invite</button>
            </div>
        </form>
    </div>

    <div class="card-body">
    <?php if (empty($products)): ?>
        <p>No products yet.</p>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
            <?php foreach ($products as $product):
                // Determine if product is locked
                $is_locked = $referral_code < (int)$product['referral'];
            ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                        <?php if ($is_locked): ?>
                            <!-- Locked: only show referral with lock -->
                            <p>
                                <small class="text-muted">
                                    <strong><i class="bi bi-lock me-1 text-dark"></i></strong>
                                    Required Referrals: <?= (int)$product['referral'] ?>
                                </small>
                            </p>
                        <?php else: ?>
                            <!-- Unlocked: show full product details -->
                            <h6 class="card-subtitle mb-2 text-muted">
                                Category: <?= htmlspecialchars($product['category_name'] ?? 'N/A') ?>
                            </h6>
                            <p class="card-text"><?= htmlspecialchars($product['description']) ?></p>
                            <p><strong>Amount:</strong> $<?= number_format($product['amount'], 2) ?></p>
                            <p><small class="text-muted mt-auto d-block">
                                Created on: <?= htmlspecialchars(date("F j, Y, g:i a", strtotime($product['created_date']))) ?>
                            </small></p>
                            <p>
                                <small class="text-muted">
                                    Validity Days: <?= htmlspecialchars($product['validity_days'] ?? 'N/A') ?><br />
                                    <strong>Required Referrals:</strong> <?= (int)$product['referral'] ?>
                                </small>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

