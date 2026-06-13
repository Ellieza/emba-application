<?php
require_once '../includes/header.php';
require_once '../config/db.php';
require_once '../includes/mail.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get application
$stmt = $pdo->prepare("SELECT a.*, u.name, u.email FROM applications a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
$stmt->execute([$id]);
$app = $stmt->fetch();

if (!$app) {
    echo "Application not found.";
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = $_POST['decision'];
    $allowed = ['submitted', 'under_review', 'reviewed', 'approved', 'rejected'];

    if (in_array($decision, $allowed)) {
        $stmt = $pdo->prepare("UPDATE applications SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$decision, $id]);

        // Save notification for applicant
        $messages = [
            'under_review' => 'Your application is now under review.',
            'reviewed' => 'Your application has been reviewed by the committee.',
            'approved' => 'Congratulations! Your application has been approved.',
            'rejected' => 'We regret to inform you that your application has been rejected.'
        ];

        if (isset($messages[$decision])) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->execute([$app['user_id'], $messages[$decision]]);
}

// Send email notification
$emailSent = sendStatusEmail($app['email'], $app['name'], $decision);

$success = "Application status updated to: " . ucfirst(str_replace('_', ' ', $decision));
if ($emailSent) {
    $success .= " — Email notification sent! ✅";
} else {
    $success .= " — (Email could not be sent)";
}

        // Refresh app data
        $stmt = $pdo->prepare("SELECT a.*, u.name, u.email FROM applications a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
        $stmt->execute([$id]);
        $app = $stmt->fetch();
    } else {
        $error = "Invalid decision selected.";
    }
}
?>

<h1 class="page-title">Make Decision — Application #<?php echo $id; ?></h1>

<a href="view_application.php?id=<?php echo $id; ?>" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back to Application</a>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="form-card" style="max-width:600px;">
    <h2 style="margin-bottom:5px;">Application #<?php echo $id; ?></h2>
    <p style="color:#666;margin-bottom:20px;">Applicant: <strong><?php echo htmlspecialchars($app['name']); ?></strong> (<?php echo htmlspecialchars($app['email']); ?>)</p>

    <div style="margin-bottom:20px;">
        <strong>Current Status:</strong>
        <span class="badge badge-<?php echo $app['status']; ?>" style="margin-left:10px;">
            <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
        </span>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Update Status To:</label>
            <select name="decision" required>
                <option value="">Select a decision</option>
                <option value="under_review">Under Review</option>
                <option value="reviewed">Reviewed</option>
                <option value="approved">Approved ✅</option>
                <option value="rejected">Rejected ❌</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Apply Decision</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>