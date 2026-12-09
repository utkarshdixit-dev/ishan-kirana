<?php
/**
 * Customer Registration Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

// If already logged in, redirect
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Customer Registration';
$errors = [];
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'city' => 'Lucknow',
    'pincode' => '226001'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();

    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $formData['address'] = trim($_POST['address'] ?? '');
    $formData['city'] = trim($_POST['city'] ?? 'Lucknow');
    $formData['pincode'] = trim($_POST['pincode'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (empty($formData['phone']) || !preg_match('/^[0-9]{10}$/', $formData['phone'])) {
        $errors[] = 'A valid 10-digit mobile number is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Check duplicate email
    if (empty($errors)) {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$formData['email']]);
        if ($checkStmt->fetch()) {
            $errors[] = 'An account with this email address already exists. Please log in or use another email.';
        }
    }

    // Insert user into database
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $insertStmt = $pdo->prepare("
            INSERT INTO users (name, email, phone, password_hash, address, city, pincode, role, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'customer', 'active')
        ");
        
        try {
            $insertStmt->execute([
                $formData['name'],
                $formData['email'],
                $formData['phone'],
                $passwordHash,
                $formData['address'],
                $formData['city'],
                $formData['pincode']
            ]);

            $newUserId = (int)$pdo->lastInsertId();

            // Auto-login registered user
            $userRecord = [
                'id' => $newUserId,
                'name' => $formData['name'],
                'email' => $formData['email'],
                'phone' => $formData['phone'],
                'address' => $formData['address'],
                'role' => 'customer'
            ];
            loginUser($userRecord);

            // Sync any guest cart items into MySQL
            syncGuestCartToDatabase($pdo, $newUserId);

            setFlash('success', 'Welcome to Ishan Kirana! Your customer account has been created successfully.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = 'Could not complete registration due to a database error. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="text-center mb-4">
                <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center p-3 mb-2">
                    <i class="bi bi-person-plus text-kirana fs-2"></i>
                </div>
                <h3 class="fw-bold text-dark">Create Customer Account</h3>
                <p class="text-muted small">Join Ishan Kirana for instant online grocery delivery in Lucknow</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= escape($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" id="registerForm" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="name" name="name" value="<?= escape($formData['name']) ?>" placeholder="e.g. Rahul Sharma" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="email" class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?= escape($formData['email']) ?>" placeholder="name@example.com" required>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label for="phone" class="form-label fw-semibold small">10-Digit Mobile <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= escape($formData['phone']) ?>" placeholder="98XXXXXXXX" pattern="[0-9]{10}" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label fw-semibold small">Delivery Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2" placeholder="House/Flat No, Apartment/Street, Colony"><?= escape($formData['address']) ?></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="city" class="form-label fw-semibold small">City</label>
                        <input type="text" class="form-control" id="city" name="city" value="<?= escape($formData['city']) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label for="pincode" class="form-label fw-semibold small">Pincode</label>
                        <input type="text" class="form-control" id="pincode" name="pincode" value="<?= escape($formData['pincode']) ?>" placeholder="e.g. 226001">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label for="password" class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                            <input type="password" class="form-control" id="password" name="password" minlength="6" placeholder="Min 6 characters" required>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label for="confirm_password" class="form-label fw-semibold small">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-key-fill"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" placeholder="Repeat password" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-kirana btn-lg w-100 rounded-pill shadow-sm mb-3">
                    <i class="bi bi-person-check me-1"></i> Register Account
                </button>

                <div class="text-center small text-muted">
                    Already registered? <a href="login.php" class="text-kirana fw-bold text-decoration-none">Sign In here</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
