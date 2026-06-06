<?php
/**
 * PCRAS - Navigation Bar
 * -----------------------------------------------------------------------------
 * Responsive Bootstrap navbar. Links shown depend on whether a user is logged
 * in and on their role (student / admin).
 */
?>
<nav class="navbar navbar-expand-lg navbar-dark pcras-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/index.php">
            <i class="fa-solid fa-shield-halved me-2"></i><?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <?php if (!is_logged_in()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(BASE_URL) ?>/index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(BASE_URL) ?>/auth/login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-light btn-sm fw-semibold"
                           href="<?= e(BASE_URL) ?>/auth/register.php">Register</a>
                    </li>

                <?php elseif (is_admin()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/users.php">Users</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/questions.php">Questions</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/assessments.php">Assessments</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/recommendations.php">Recommendations</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/admin/reports.php">Reports</a></li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle" href="#" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user-shield me-1"></i><?= e(current_user_name()) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/statistics.php">Statistics</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e(BASE_URL) ?>/auth/logout.php">
                                <i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a></li>
                        </ul>
                    </li>

                <?php else: /* student */ ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/student/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/student/questionnaire.php">Take Assessment</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/student/history.php">History</a></li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle" href="#" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user me-1"></i><?= e(current_user_name()) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/student/profile.php">My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e(BASE_URL) ?>/auth/logout.php">
                                <i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
