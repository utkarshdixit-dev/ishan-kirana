<?php
/**
 * Customer Profile Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

requireLogin('login.php');

$userId = getCurrentUserId();
$pageTitle = 'My Profile';
$errors = [];
$successMsg = '';

// Fetch current user details from DB
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');

        if (empty($name)) {
            $errors[] = 'Full Name is required.';
        }
        if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = 'A valid 10-digit phone number is required.';
        }

        if (empty($errors)) {
            $upStmt = $pdo->prepare("
                UPDATE users 
                SET name = ?, phone = ?, address = ?, city = ?, pincode = ? 
                WHERE id = ?
            ");
            $upStmt->execute([$name, $phone, $address, $city, $pincode, $userId]);
            
            $_SESSION['user_name'] = $name;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['user_address'] = $address;

            // Refresh user
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            setFlash('success', 'Profile information updated successfully.');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPass, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPass !== $confirmPass) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $pwdStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $pwdStmt->execute([$newHash, $userId]);

            setFlash('success', 'Your password has been changed successfully.');
            header('Location: profile.php');
            exit;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 my-2">
    <!-- User Overview Card -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4 text-center rounded-3 bg-white mb-4">
            <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center p-4 mx-auto mb-3" style="width: 90px; height: 90px;">
                <i class="bi bi-person-fill text-kirana display-5"></i>
            </div>
            <h4 class="fw-bold mb-1"><?= escape($user['name']) ?></h4>
            <span class="badge bg-light text-secondary border px-3 py-1 rounded-pill mb-2"><?= strtoupper(escape($user['role'])) ?></span>
            <p class="text-muted small mb-0"><i class="bi bi-envelope me-1"></i> <?= escape($user['email']) ?></p>
            <p class="text-muted small"><i class="bi bi-calendar3 me-1"></i> Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>

            <hr class="my-3">

            <div class="d-grid gap-2 text-start">
                <a href="my-orders.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bag-check me-2"></i> View My Orders</a>
                <a href="track-order.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-truck me-2"></i> Track Recent Order</a>
            </div>
        </div>
    </div>

    <!-- Edit Profile and Password Form -->
    <div class="col-lg-8">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $e): ?>
                        <li><?= escape($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Contact & Delivery Address -->
        <div class="card border-0 shadow-sm p-4 rounded-3 bg-white mb-4">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-person-gear text-kirana me-2"></i> Personal &amp; Delivery Details</h5>
            <form action="profile.php" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= escape($user['name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email Address (Immutable)</label>
                        <input type="email" class="form-control bg-light" value="<?= escape($user['email']) ?>" readonly disabled>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mobile Phone (10 Digits)</label>
                        <input type="tel" name="phone" class="form-control" value="<?= escape($user['phone']) ?>" pattern="[0-9]{10}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" class="form-control" value="<?= escape($user['city'] ?? 'Lucknow') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pincode</label>
                        <input type="text" name="pincode" class="form-control" value="<?= escape($user['pincode'] ?? '226001') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Default Delivery Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Full street address, flat/house number..."><?= escape($user['address'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-kirana rounded-pill px-4">
                    <i class="bi bi-save me-1"></i> Save Profile Details
                </button>
            </form>
        </div>

        <!-- Change Password Card -->
        <div class="card border-0 shadow-sm p-4 rounded-3 bg-white">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-shield-lock text-kirana me-2"></i> Change Security Password</h5>
            <form action="profile.php" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-outline-dark rounded-pill px-4">
                    <i class="bi bi-key me-1"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
