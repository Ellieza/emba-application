<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get application
$stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id]);
$application = $stmt->fetch();

// Get unread notifications count
$notif_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_count->execute([$user_id]);
$unread = $notif_count->fetchColumn();
?>

<h1 class="page-title">My Dashboard</h1>

<div class="dashboard-cards">
    <div class="card">
        <h3><?php echo $application ? ucfirst(str_replace('_', ' ', $application['status'])) : 'No Application'; ?></h3>
        <p>Application Status</p>
    </div>
    <div class="card">
        <h3><?php echo $unread; ?></h3>
        <p>Unread Notifications</p>
    </div>
</div>

<?php if ($application): ?>
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:25px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;">Application #<?php echo $application['id']; ?></h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div><strong>Status:</strong>
            <span class="badge badge-<?php echo $application['status']; ?>" style="margin-left:8px;">
                <?php echo ucfirst(str_replace('_', ' ', $application['status'])); ?>
            </span>
        </div>
        <div><strong>Submitted:</strong> <?php echo $application['submitted_at'] ?? 'Not yet submitted'; ?></div>
    </div>
    <div style="margin-top:15px;display:flex;gap:10px;flex-wrap:wrap;">
        <a href="status.php" class="btn btn-primary" style="width:auto;padding:8px 20px;">View Status</a>
        <a href="upload.php" class="btn btn-secondary" style="width:auto;padding:8px 20px;">Upload Documents</a>
        <?php if ($application['status'] === 'draft'): ?>
        <a href="apply.php" class="btn btn-secondary" style="width:auto;padding:8px 20px;">Continue Application</a>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div style="background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);text-align:center;">
    <p style="color:#666;margin-bottom:20px;">You have not started an application yet.</p>
    <a href="apply.php" class="btn btn-primary" style="width:auto;padding:12px 30px;">Start Application</a>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
