<?php
/**
 * PCRAS - Student Profile
 * Allows the student to update their name, email and password.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

$userId = current_user_id();
$errors = [];

// Load the current user record.
$stmt = $conn->prepare('SELECT fullname, email FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$fullname = $user['fullname'];
$email    = $user['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullname = clean_input($_POST['fullname'] ?? '');
    $email    = strtolower(clean_input($_POST['email'] ?? ''));
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($fullname === '' || mb_strlen($fullname) < 3) {
        $errors[] = 'Please enter your full name (at least 3 characters).';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Email uniqueness (excluding self).
    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $email, $userId);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'That email is already used by another account.';
        }
        $stmt->close();
    }

    // Optional password change.
    $changePassword = ($new !== '' || $confirm !== '' || $current !== '');
    if ($changePassword) {
        // Verify current password first.
        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!password_verify($current, $row['password'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        $errors = array_merge($errors, password_errors($new));
        if ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        }
    }

    if (empty($errors)) {
        if ($changePassword) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET fullname = ?, email = ?, password = ? WHERE id = ?');
            $stmt->bind_param('sssi', $fullname, $email, $hash, $userId);
        } else {
            $stmt = $conn->prepare('UPDATE users SET fullname = ?, email = ? WHERE id = ?');
            $stmt->bind_param('ssi', $fullname, $email, $userId);
        }
        $stmt->execute();
        $stmt->close();

        $_SESSION['fullname'] = $fullname;
        $_SESSION['email']    = $email;
        log_action($userId, 'Updated profile');
        set_flash('success', 'Your profile has been updated.');
        redirect(BASE_URL . '/student/profile.php');
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrapper">
    <h1 class="h3 fw-bold mb-3">My Profile</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header">Account Details</div>
        <div class="card-body">
            <form method="post" action="">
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

                <hr>
                <p class="fw-semibold mb-2">Change password <span class="text-muted small">(optional)</span></p>
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password">
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">New password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password"
                           data-password-strength>
                    <div id="passwordStrength" class="mt-1"></div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm new password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary fw-semibold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
