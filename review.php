<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'committee') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$committee_id = $_SESSION['user_id'];

// Get application
$stmt = $pdo->prepare("SELECT a.*, u.name, u.email FROM applications a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
$stmt->execute([$id]);
$app = $stmt->fetch();

if (!$app) {
    echo "Application not found.";
    exit();
}

// Get application details
$personal = $pdo->prepare("SELECT * FROM app_personal WHERE application_id = ?");
$personal->execute([$id]);
$personal = $personal->fetch();

$academic = $pdo->prepare("SELECT * FROM app_academic WHERE application_id = ?");
$academic->execute([$id]);
$academic = $academic->fetch();

$work = $pdo->prepare("SELECT * FROM app_work WHERE application_id = ?");
$work->execute([$id]);
$work = $work->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $score = (int)$_POST['score'];
    $comments = trim($_POST['comments']);
    $recommendation = $_POST['recommendation'];

    if ($score < 1 || $score > 10) {
        $error = "Score must be between 1 and 10.";
    } elseif (empty($comments)) {
        $error = "Comments are required.";
    } else {
        // Check if review already exists
        $stmt = $pdo->prepare("SELECT id FROM reviews WHERE application_id = ? AND committee_id = ?");
        $stmt->execute([$id, $committee_id]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE reviews SET score=?, comments=?, recommendation=?, reviewed_at=NOW() WHERE application_id=? AND committee_id=?");
            $stmt->execute([$score, $comments, $recommendation, $id, $committee_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (application_id, committee_id, score, comments, recommendation) VALUES (?,?,?,?,?)");
            $stmt->execute([$id, $committee_id, $score, $comments, $recommendation]);
        }

        // Update application status to reviewed
        $stmt = $pdo->prepare("UPDATE applications SET status='reviewed' WHERE id=?");
        $stmt->execute([$id]);

        $success = "Review submitted successfully!";
    }
}

// Get existing review
$existing = $pdo->prepare("SELECT * FROM reviews WHERE application_id = ? AND committee_id = ?");
$existing->execute([$id, $committee_id]);
$existing = $existing->fetch();
?>

<h1 class="page-title">Review Application #<?php echo $id; ?></h1>
<a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back</a>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Applicant Summary -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;">Applicant Summary</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div><strong>Name:</strong> <?php echo htmlspecialchars($app['name']); ?></div>
        <div><strong>Email:</strong> <?php echo htmlspecialchars($app['email']); ?></div>
        <div><strong>Degree:</strong> <?php echo htmlspecialchars($academic['degree'] ?? 'N/A'); ?></div>
        <div><strong>Institution:</strong> <?php echo htmlspecialchars($academic['institution'] ?? 'N/A'); ?></div>
        <div><strong>GPA:</strong> <?php echo htmlspecialchars($academic['gpa'] ?? 'N/A'); ?></div>
        <div><strong>Years Experience:</strong> <?php echo htmlspecialchars($work['years_experience'] ?? 'N/A'); ?></div>
        <div><strong>Employer:</strong> <?php echo htmlspecialchars($work['employer'] ?? 'N/A'); ?></div>
        <div><strong>Job Title:</strong> <?php echo htmlspecialchars($work['job_title'] ?? 'N/A'); ?></div>
    </div>
</div>

<!-- Review Form -->
<div class="form-card" style="max-width:650px;">
    <h2 style="margin-bottom:20px;">Submit Your Review</h2>
    <form method="POST">
        <div class="form-group">
            <label>Score (1-10)</label>
            <input type="number" name="score" min="1" max="10" value="<?php echo $existing['score'] ?? ''; ?>" required>
        </div>
        <div class="form-group">
            <label>Comments</label>
            <textarea name="comments" rows="5" placeholder="Write your assessment comments here..." required><?php echo htmlspecialchars($existing['comments'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label>Recommendation</label>
            <select name="recommendation" required>
                <option value="">Select recommendation</option>
                <option value="approve" <?php echo ($existing['recommendation'] ?? '') === 'approve' ? 'selected' : ''; ?>>Approve ✅</option>
                <option value="request_more_info" <?php echo ($existing['recommendation'] ?? '') === 'request_more_info' ? 'selected' : ''; ?>>Request More Info ℹ️</option>
                <option value="reject" <?php echo ($existing['recommendation'] ?? '') === 'reject' ? 'selected' : ''; ?>>Reject ❌</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Submit Review</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>