<?php
/**
 * PCRAS - User Login
 * Authenticates a user with password_verify() and starts a secure session.
 */
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(BASE_URL . (is_admin() ? '/admin/dashboard.php' : '/student/dashboard.php'));
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = strtolower(clean_input($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!is_valid_email($email) || $password === '') {
        $errors[] = 'Please enter a valid email and password.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            'SELECT id, fullname, email, password, role FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        // Use a generic message to avoid revealing which field was wrong.
        if ($user && password_verify($password, $user['password'])) {
            // Re-hash if the algorithm/cost has changed.
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                $up->bind_param('si', $newHash, $user['id']);
                $up->execute();
                $up->close();
            }

            login_user($user);
            log_action((int) $user['id'], 'Logged in');
            redirect(BASE_URL . ($user['role'] === 'admin'
                ? '/admin/dashboard.php'
                : '/student/dashboard.php'));
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrapper">
    <div class="card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-right-to-bracket fa-2x text-primary mb-2"></i>
                <h1 class="h4 fw-bold mb-0">Welcome back</h1>
                <p class="text-muted small">Log in to continue to <?= e(APP_NAME) ?></p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger mb-3">
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($email) ?>" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary fw-semibold">Log in</button>
                </div>
            </form>

            <p class="text-center mt-3 mb-0 small">
                Don't have an account?
                <a href="<?= e(BASE_URL) ?>/auth/register.php">Register here</a>
            </p>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-body small text-muted">
            <strong>Demo accounts</strong><br>
            Admin: <code>admin@pcras.test</code> / <code>Admin@123</code><br>
            Student: <code>student@pcras.test</code> / <code>Student@123</code>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
