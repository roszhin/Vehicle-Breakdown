<?php
// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_type = $is_logged_in ? $_SESSION['user_type'] : '';
$username = $is_logged_in ? $_SESSION['username'] : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-car-crash"></i> Breakdown Assistance
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <?php if ($is_logged_in): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $user_type; ?>/dashboard.php">Dashboard</a>
                </li>
                <?php if ($user_type == 'user'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="user/request-assistance.php">Request Assistance</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="user/history.php">History</a>
                </li>
		 <li class="nav-item">
                    <a class="nav-link" href="user/feedback.php">feedback</a>
                </li>
                <?php elseif ($user_type == 'mechanic'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="mechanic/requests.php">Service Requests</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="mechanic/earnings.php">Earnings</a>
                </li>
                <?php elseif ($user_type == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="admin/users.php">Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin/requests.php">Requests</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin/reports.php">Reports</a>
                </li>
                <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($is_logged_in): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle"></i> <?php echo $username; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="<?php echo $user_type; ?>/profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../auth/logout.php">Logout</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="auth/login.php">Login</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="auth/register.php">Register</a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>