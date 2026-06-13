<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'committee') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

// Get applications assigned for review (submitted or under_review)
$applications = $pdo->query("
    SELECT a.*, u.name, u.email 
    FROM applications a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.status IN ('submitted', 'under_review', 'reviewed')
    ORDER BY a.submitted_at DESC
")->fetchAll();
?>

<h1 class="page-title">Committee Dashboard</h1>

<div class="dashboard-cards">
    <div class="card">
        <h3><?php echo count($applications); ?></h3>
        <p>Applications to Review</p>
    </div>
    <div class="card">
        <h3>
            <?php 
            $reviewed = array_filter($applications, fn($a) => $a['status'] === 'reviewed');
            echo count($reviewed); 
            ?>
        </h3>
        <p>Reviewed</p>
    </div>
</div>

<h2 style="margin-bottom:15px;color:#1a3c5e;">Applications for Review</h2>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Applicant Name</th>
            <th>Email</th>
            <th>Status</th>
            <th>Submitted At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($applications)): ?>
            <tr><td colspan="6" style="text-align:center;">No applications assigned for review.</td></tr>
        <?php else: ?>
            <?php foreach ($applications as $app): ?>
            <tr>
                <td>#<?php echo $app['id']; ?></td>
                <td><?php echo htmlspecialchars($app['name']); ?></td>
                <td><?php echo htmlspecialchars($app['email']); ?></td>
                <td>
                    <span class="badge badge-<?php echo $app['status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
                    </span>
                </td>
                <td><?php echo $app['submitted_at'] ?? 'N/A'; ?></td>
                <td>
                    <a href="review.php?id=<?php echo $app['id']; ?>" class="btn btn-primary" style="width:auto;padding:6px 14px;font-size:12px;">Review</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>