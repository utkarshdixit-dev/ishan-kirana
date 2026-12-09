<?php
/**
 * Customer & Admin Login Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$redirect = $_GET['redirect'] ?? 'index.php';

// If already logged in, redirect based on role
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header("Location: {$redirect}");
    }
    exit;
}

$pageTitle = 'Sign In';
$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();

    $emailInput = trim($_POST['email'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if (empty($emailInput) || empty($passwordInput)) {
        $error = 'Please enter both your email address and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($passwordInput, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = 'Your account has been deactivated. Please contact store management.';
            } else {
                loginUser($user);

                // If customer, sync guest cart into database
                if ($user['role'] === 'customer') {
                    syncGuestCartToDatabase($pdo, (int)$user['id']);
                }

                setFlash('success', 'Welcome back, ' . $user['name'] . '!');

                if ($user['role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    $target = !empty($_POST['redirect']) ? $_POST['redirect'] : 'index.php';
                    header("Location: {$target}");
                }
                exit;
            }
        } else {
            $error = 'Invalid email address or password. Please verify your credentials.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="text-center mb-4">
                <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center p-3 mb-2">
                    <i class="bi bi-box-arrow-in-right text-kirana fs-2"></i>
                </div>
                <h3 class="fw-bold text-dark">Welcome Back</h3>
                <p class="text-muted small">Sign in to Ishan Kirana to manage your cart and orders</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger shadow-sm d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div><?= escape($error) ?></div>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="redirect" value="<?= escape($redirect) ?>">

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" value="<?= escape($emailInput) ?>" placeholder="customer@gmail.com" required>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label fw-semibold small mb-0">Password</label>
                    </div>
                    <div class="input-group mt-1">
                        <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-kirana btn-lg w-100 rounded-pill shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                </button>

                <div class="text-center small text-muted mb-4">
                    Don't have an account yet? <a href="register.php" class="text-kirana fw-bold text-decoration-none">Register as Customer</a>
                </div>

                <!-- Academic Testing & Demo Quick Fill Credentials Hint -->
                <div class="card bg-light border-0 p-3 rounded-3 small">
                    <div class="fw-bold text-dark mb-2"><i class="bi bi-info-circle-fill text-primary me-1"></i> Demo Credentials (College Testing):</div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span><strong>Customer:</strong> <code>customer@gmail.com</code> / <code>Customer@123</code></span>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="document.getElementById('email').value='customer@gmail.com'; document.getElementById('password').value='Customer@123';">Fill</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span><strong>Admin:</strong> <code>admin@ishankirana.com</code> / <code>Admin@123</code></span>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="document.getElementById('email').value='admin@ishankirana.com'; document.getElementById('password').value='Admin@123';">Fill</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
