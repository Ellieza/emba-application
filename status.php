<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$application = $stmt->fetch();

if (!$application) {
    header("Location: /emba-application/applicant/dashboard.php");
    exit();
}

$app_id = $application['id'];

// Get notifications
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$notifs->execute([$_SESSION['user_id']]);
$notifications = $notifs->fetchAll();

// Mark notifications as read
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);

// Status steps
$statuses = ['draft', 'submitted', 'under_review', 'reviewed', 'approved'];
$current = $application['status'];
$rejected = $current === 'rejected';
?>

<h1 class="page-title">Application Status</h1>
<a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back to Dashboard</a>

<!-- Status Timeline -->
<div style="background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:25px;">
    <h3 style="color:#1a3c5e;margin-bottom:25px;">Application #<?php echo $app_id; ?> — Progress</h3>

    <?php if ($rejected): ?>
        <div class="alert alert-error" style="margin-bottom:20px;">
            ❌ Your application has been <strong>rejected</strong>. Please contact the admissions office for more information.
        </div>
    <?php else: ?>

    <div style="display:flex;justify-content:space-between;align-items:center;position:relative;margin-bottom:10px;">
        <!-- Progress Line -->
        <div style="position:absolute;top:20px;left:0;right:0;height:4px;background:#e9ecef;z-index:0;"></div>

        <?php
        $steps = [
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'under_review' => 'Under Review',
            'reviewed' => 'Reviewed',
            'approved' => 'Approved'
        ];
        $reached = false;
        foreach ($steps as $key => $label):
            $done = false;
            $active = false;
            foreach (array_keys($steps) as $i => $s) {
                if ($s === $current) {
                    $currentIndex = $i;
                }
                if ($s === $key) {
                    $keyIndex = $i;
                }
            }
            $done = $keyIndex < $currentIndex;
            $active = $key === $current;
        ?>
        <div style="text-align:center;flex:1;position:relative;z-index:1;">
            <div style="width:40px;height:40px;border-radius:50%;
                background:<?php echo $done ? '#28a745' : ($active ? '#1a3c5e' : '#e9ecef'); ?>;
                color:<?php echo ($done || $active) ? 'white' : '#666'; ?>;
                display:inline-flex;align-items:center;justify-content:center;
                font-weight:bold;font-size:16px;margin-bottom:8px;">
                <?php echo $done ? '✓' : ($active ? '●' : '○'); ?>
            </div>
            <div style="font-size:12px;color:<?php echo $active ? '#1a3c5e' : '#666'; ?>;font-weight:<?php echo $active ? 'bold' : 'normal'; ?>;">
                <?php echo $label; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Notifications -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
    <h3 style="color:#1a3c5e;margin-bottom:15px;">Notifications</h3>
    <?php if (empty($notifications)): ?>
        <p style="color:#666;">No notifications yet.</p>
    <?php else: ?>
        <?php foreach ($notifications as $notif): ?>
        <div style="padding:12px 15px;border-left:4px solid #1a3c5e;background:#f8f9fa;margin-bottom:10px;border-radius:0 5px 5px 0;">
            <p style="margin:0;"><?php echo htmlspecialchars($notif['message']); ?></p>
            <small style="color:#666;"><?php echo $notif['created_at']; ?></small>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>