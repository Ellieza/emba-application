<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Online Application Portal</title>

    <link rel="stylesheet" href="/emba-application/assets/css/style.css">
    <link rel="icon" type="image/png" href="/emba-application/assets/images/favicon.jpg">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

<nav class="navbar">

    <!-- LEFT SIDE -->
    <div class="nav-brand">

        <div class="brand-logo">
             <img src="/emba-application/assets/images/logo.jpg" alt="System Logo">
        </div>

        <div class="brand-text">
            Online Application Portal
            <span> Higher Education Application System</span>
        </div>

    </div>

    <!-- RIGHT SIDE -->
    <div class="nav-links">

        <?php if (isset($_SESSION['user_id'])): ?>

            <?php if ($_SESSION['role'] === 'admin'): ?>

                <a href="/emba-application/admin/dashboard.php">
                    Dashboard
                </a>

                <a href="/emba-application/admin/reports.php">
                    Reports
                </a>

            <?php elseif ($_SESSION['role'] === 'committee'): ?>

                <a href="/emba-application/committee/dashboard.php">
                    Review Panel
                </a>

            <?php else: ?>

                <a href="/emba-application/applicant/dashboard.php">
                    Dashboard
                </a>

                <a href="/emba-application/applicant/status.php">
                    Application Status
                </a>

            <?php endif; ?>

            <span class="nav-welcome">
                👤 <?php echo htmlspecialchars($_SESSION['name']); ?>
            </span>

            <a href="/emba-application/auth/logout.php" class="btn-nav-logout">
                Logout
            </a>

        <?php else: ?>

            <a href="/emba-application/index.php">
                Home
            </a>

            <a href="/emba-application/applicant/apply.php">
                Apply
            </a>

            <a href="/emba-application/auth/login.php" class="nav-login">
                Login
            </a>

        <?php endif; ?>

    </div>

</nav>

<div class="main-content"></div>