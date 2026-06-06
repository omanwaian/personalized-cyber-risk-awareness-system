<?php
/**
 * PCRAS - User Registration
 * Creates a new student account with validation and secure password hashing.
 */
require_once __DIR__ . '/../includes/functions.php';

// Logged-in users do not need to register.
if (is_logged_in()) {
    redirect(BASE_URL . (is_admin() ? '/admin/dashboard.php' : '/student/dashboard.php'));
}

$errors = [];
$fullname = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullname = clean_input($_POST['fullname'] ?? '');
    $email    = strtolower(clean_input($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // --- Validation ---
    if ($fullname === '' || mb_strlen($fullname) < 3) {
        $errors[] = 'Please enter your full name (at least 3 characters).';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    $errors = array_merge($errors, password_errors($password));
    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    // --- Email uniqueness check (prepared statement) ---
    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'An account with that email already exists.';
        }
        $stmt->close();
    }

    // --- Create account ---
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'student';
        $stmt = $conn->prepare(
            'INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('ssss', $fullname, $email, $hash, $role);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_action($newId, 'Registered a new account');
        set_flash('success', 'Account created successfully. Please log in.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrapper">
    <div class="card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-user-plus fa-2x text-primary mb-2"></i>
                <h1 class="h4 fw-bold mb-0">Create your account</h1>
                <p class="text-muted small">Start your cyber risk self-assessment</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="fullname" class="form-label">Full name</label>
                    <input type="text" class="form-control" id="fullname" name="fullname"
                           value="<?= e($fullname) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($email) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           data-password-strength required>
                    <div id="passwordStrength" class="mt-1"></div>
                    <div class="form-text">Minimum <?= e(PASSWORD_MIN_LENGTH) ?> characters, with letters and numbers.</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm password</label>
                    <input type="password" class="form-control" id="confirm_password"
                           name="confirm_password" required>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary fw-semibold">Register</button>
                </div>
            </form>

            <p class="text-center mt-3 mb-0 small">
                Already have an account?
                <a href="<?= e(BASE_URL) ?>/auth/login.php">Log in here</a>
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
