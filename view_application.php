<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get application with user info
$stmt = $pdo->prepare("
    SELECT a.*, 
        COALESCE(u.name, CONCAT(p2.first_name, ' ', p2.last_name)) as name,
        COALESCE(u.email, p2.phone) as email,
        pr.name as program_name,
        f.name as faculty_name,
        s.name as school_name
    FROM applications a 
    LEFT JOIN users u ON a.user_id = u.id 
    LEFT JOIN app_personal p2 ON a.id = p2.application_id
    LEFT JOIN programs pr ON a.program_id = pr.id
    LEFT JOIN schools s ON pr.school_id = s.id
    LEFT JOIN faculties f ON s.faculty_id = f.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$app = $stmt->fetch();

if (!$app) {
    echo "Application not found.";
    exit();
}

// Get all details
$personal = $pdo->prepare("SELECT * FROM app_personal WHERE application_id = ?");
$personal->execute([$id]);
$personal = $personal->fetch();

$academic = $pdo->prepare("SELECT * FROM app_academic WHERE application_id = ?");
$academic->execute([$id]);
$academic = $academic->fetch();

$work = $pdo->prepare("SELECT * FROM app_work WHERE application_id = ?");
$work->execute([$id]);
$work = $work->fetch();

$refs = $pdo->prepare("SELECT * FROM app_refs WHERE application_id = ?");
$refs->execute([$id]);
$refs = $refs->fetch();

// Get review if exists
$review = $pdo->prepare("SELECT r.*, u.name as reviewer FROM reviews r JOIN users u ON r.committee_id = u.id WHERE r.application_id = ?");
$review->execute([$id]);
$review = $review->fetch();
?>

<h1 class="page-title">Application #<?php echo $id; ?> — <?php echo htmlspecialchars($app['name']); ?></h1>

<a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back to Dashboard</a>

<!-- Status Badge -->
<div style="margin-bottom:25px;">
    <span class="badge badge-<?php echo $app['status']; ?>" style="font-size:14px;padding:8px 16px;">
        Status: <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
    </span>
    <span style="margin-left:15px;color:#666;font-size:14px;">Submitted: <?php echo $app['submitted_at'] ?? 'N/A'; ?></span>
</div>

<!-- Personal Info -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color: #163D63;margin-bottom:15px;border-bottom:1px solid #eee;padding-bottom:10px;">Personal Information</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div><strong>Full Name:</strong> <?php echo htmlspecialchars(($personal['first_name']??'').' '.($personal['middle_name']??'').' '.($personal['last_name']??'')); ?></div>
        <div><strong>Email:</strong> <?php echo htmlspecialchars($personal['phone'] ?? 'N/A'); ?></div>
        <div><strong>Mobile:</strong> <?php echo htmlspecialchars($personal['mobile'] ?? 'N/A'); ?></div>
        <div><strong>Date of Birth:</strong> <?php echo htmlspecialchars($personal['dob'] ?? 'N/A'); ?></div>
        <div><strong>Gender:</strong> <?php echo htmlspecialchars($personal['gender'] ?? 'N/A'); ?></div>
        <div><strong>Religion:</strong> <?php echo htmlspecialchars($personal['religion'] ?? 'N/A'); ?></div>
        <div><strong>Nationality:</strong> <?php echo htmlspecialchars($personal['nationality'] ?? 'N/A'); ?></div>
        <div><strong>Home Province:</strong> <?php echo htmlspecialchars($personal['home_province'] ?? 'N/A'); ?></div>
        <div><strong>Landline:</strong> <?php echo htmlspecialchars($personal['landline'] ?? 'N/A'); ?></div>
        <div><strong>Organization:</strong> <?php echo htmlspecialchars($personal['organization'] ?? 'N/A'); ?></div>
        <div><strong>Org Email:</strong> <?php echo htmlspecialchars($personal['org_email'] ?? 'N/A'); ?></div>
        <div style="grid-column:span 3;"><strong>Address:</strong> <?php echo htmlspecialchars($personal['address'] ?? 'N/A'); ?></div>
        <div style="grid-column:span 3;"><strong>Postal Address:</strong> <?php echo htmlspecialchars($personal['postal_address'] ?? 'N/A'); ?></div>
    </div>

    <!-- Next of Kin -->
    <h4 style="color: #163D63;margin:20px 0 12px;padding-top:15px;border-top:1px solid #eee;">Next of Kin / Emergency Contact</h4>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div><strong>Name:</strong> <?php echo htmlspecialchars($personal['kin_name'] ?? 'N/A'); ?></div>
        <div><strong>Relation:</strong> <?php echo htmlspecialchars($personal['kin_relation'] ?? 'N/A'); ?></div>
        <div><strong>Mobile:</strong> <?php echo htmlspecialchars($personal['kin_mobile'] ?? 'N/A'); ?></div>
        <div><strong>Email:</strong> <?php echo htmlspecialchars($personal['kin_email'] ?? 'N/A'); ?></div>
        <div><strong>City:</strong> <?php echo htmlspecialchars($personal['kin_city'] ?? 'N/A'); ?></div>
        <div><strong>Province:</strong> <?php echo htmlspecialchars($personal['kin_province'] ?? 'N/A'); ?></div>
        <div><strong>Country:</strong> <?php echo htmlspecialchars($personal['kin_country'] ?? 'N/A'); ?></div>
        <div><strong>Organization:</strong> <?php echo htmlspecialchars($personal['kin_organization'] ?? 'N/A'); ?></div>
    </div>
</div>

<!-- Academic Info -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color: #163D63;margin-bottom:15px;border-bottom:1px solid #eee;padding-bottom:10px;">Academic Background</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div><strong>Highest Degree:</strong> <?php echo htmlspecialchars($academic['degree'] ?? 'N/A'); ?></div>
        <div><strong>Qualification Attained:</strong> <?php echo htmlspecialchars($academic['qualification_attained'] ?? 'N/A'); ?></div>
        <div><strong>Institution:</strong> <?php echo htmlspecialchars($academic['institution'] ?? 'N/A'); ?></div>
        <div><strong>Graduation Year:</strong> <?php echo htmlspecialchars($academic['graduation_year'] ?? 'N/A'); ?></div>
        <div><strong>GPA:</strong> <?php echo htmlspecialchars($academic['gpa'] ?? 'N/A'); ?></div>
        <div><strong>Research Title:</strong> <?php echo htmlspecialchars($academic['research_title'] ?? 'N/A'); ?></div>
    </div>
</div>

<!-- Work Experience -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color: #163D63;margin-bottom:15px;border-bottom:1px solid #eee;padding-bottom:10px;">Employment Records</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div><strong>Employer:</strong> <?php echo htmlspecialchars($work['employer'] ?? 'N/A'); ?></div>
        <div><strong>Position:</strong> <?php echo htmlspecialchars($work['job_title'] ?? 'N/A'); ?></div>
        <div><strong>Years of Experience:</strong> <?php echo htmlspecialchars($work['years_experience'] ?? 'N/A'); ?></div>
        <div style="grid-column:span 3;"><strong>Employer Address:</strong> <?php echo htmlspecialchars($work['employer_address'] ?? 'N/A'); ?></div>
        <div><strong>Employment Start:</strong> <?php echo htmlspecialchars($work['employment_start'] ?? 'N/A'); ?></div>
        <div><strong>Employment End:</strong> <?php echo htmlspecialchars($work['employment_end'] ?? 'N/A'); ?></div>
        <div><strong>Previously Accepted at PNGUoT:</strong> <?php echo ucfirst($work['previously_accepted'] ?? 'N/A'); ?></div>
        <div><strong>Reason Not Registered:</strong> <?php echo htmlspecialchars($work['reason_not_registered'] ?? 'N/A'); ?></div>
        <div><strong>Year:</strong> <?php echo htmlspecialchars($work['prev_acceptance_year'] ?? 'N/A'); ?></div>
        <div style="grid-column:span 3;"><strong>Work Summary:</strong> <?php echo htmlspecialchars($work['summary'] ?? 'N/A'); ?></div>
    </div>
</div>

<!-- References -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;border-bottom:1px solid #eee;padding-bottom:10px;">References</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div><strong>Referee Name:</strong> <?php echo htmlspecialchars($refs['referee_name'] ?? 'N/A'); ?></div>
        <div><strong>Referee Title:</strong> <?php echo htmlspecialchars($refs['referee_title'] ?? 'N/A'); ?></div>
        <div><strong>Referee Email:</strong> <?php echo htmlspecialchars($refs['referee_email'] ?? 'N/A'); ?></div>
        <div><strong>Referee Phone:</strong> <?php echo htmlspecialchars($refs['referee_phone'] ?? 'N/A'); ?></div>
    </div>
</div>

<!-- Committee Review (if exists) -->
<?php if ($review): ?>
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;border-bottom:1px solid #eee;padding-bottom:10px;">Committee Review</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div><strong>Reviewed By:</strong> <?php echo htmlspecialchars($review['reviewer']); ?></div>
        <div><strong>Score:</strong> <?php echo $review['score']; ?>/10</div>
        <div><strong>Recommendation:</strong> <?php echo ucfirst(str_replace('_', ' ', $review['recommendation'])); ?></div>
        <div style="grid-column:span 2;"><strong>Comments:</strong> <?php echo htmlspecialchars($review['comments']); ?></div>
    </div>
</div>
<?php endif; ?>

<div style="margin-top:10px;">
    <a href="decision.php?id=<?php echo $id; ?>" class="btn btn-primary" style="width:auto;padding:10px 25px;">Make Decision</a>
</div>

<?php require_once '../includes/footer.php'; ?>