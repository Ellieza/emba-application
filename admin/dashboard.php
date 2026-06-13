<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

// Get stats
$total = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$submitted = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='submitted'")->fetchColumn();
$under_review = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='under_review'")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='approved'")->fetchColumn();
$rejected = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='rejected'")->fetchColumn();

// Get all applications
$applications = $pdo->query("
    SELECT a.id, u.name, u.email, a.status, a.submitted_at
    FROM applications a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
")->fetchAll();
?>

<h1 class="page-title">Admin Dashboard</h1>

<div class="dashboard-cards">
    <div class="card">
        <h3><?php echo $total; ?></h3>
        <p>Total Applications</p>
    </div>
    <div class="card">
        <h3><?php echo $submitted; ?></h3>
        <p>Submitted</p>
    </div>
    <div class="card">
        <h3><?php echo $under_review; ?></h3>
        <p>Under Review</p>
    </div>
    <div class="card">
        <h3><?php echo $approved; ?></h3>
        <p>Approved</p>
    </div>
    <div class="card">
        <h3><?php echo $rejected; ?></h3>
        <p>Rejected</p>
    </div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
    <h2 style="color:#1a3c5e;">All Applications</h2>
    <a href="reports.php" class="btn btn-secondary" style="width:auto;padding:8px 20px;">View Reports</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Applicant Name</th>
            <th>Email</th>
            <th>Status</th>
            <th>Submitted At</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($applications)): ?>
            <tr><td colspan="6" style="text-align:center;">No applications yet.</td></tr>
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
                    <a href="view_application.php?id=<?php echo $app['id']; ?>" class="btn btn-primary" style="width:auto;padding:6px 14px;font-size:12px;">View</a>
                    <a href="decision.php?id=<?php echo $app['id']; ?>" class="btn btn-secondary" style="width:auto;padding:6px 14px;font-size:12px;">Decision</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>
