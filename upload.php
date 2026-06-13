<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get application
$stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ?");
$stmt->execute([$user_id]);
$application = $stmt->fetch();

if (!$application) {
    header("Location: /emba-application/applicant/dashboard.php");
    exit();
}

$app_id = $application['id'];
$success = '';
$error = '';

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $max_size = 5 * 1024 * 1024; // 5MB
    $file_type_label = $_POST['file_type'];

    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== 0) {
        $error = "Please select a file to upload.";
    } elseif (!in_array($_FILES['document']['type'], $allowed_types)) {
        $error = "Only PDF, JPG, and PNG files are allowed.";
    } elseif ($_FILES['document']['size'] > $max_size) {
        $error = "File size must not exceed 5MB.";
    } else {
        // Create uploads directory if not exists
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/emba-application/uploads/' . $app_id . '/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Rename file to prevent conflicts
        $ext = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
        $new_name = $file_type_label . '_' . time() . '.' . $ext;
        $file_path = 'uploads/' . $app_id . '/' . $new_name;
        $full_path = $upload_dir . $new_name;

        if (move_uploaded_file($_FILES['document']['tmp_name'], $full_path)) {
            // Check if this doc type already uploaded — replace it
            $stmt = $pdo->prepare("SELECT id FROM documents WHERE application_id = ? AND file_type = ?");
            $stmt->execute([$app_id, $file_type_label]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE documents SET file_name=?, file_path=?, uploaded_at=NOW() WHERE application_id=? AND file_type=?");
                $stmt->execute([$new_name, $file_path, $app_id, $file_type_label]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO documents (application_id, file_name, file_path, file_type) VALUES (?,?,?,?)");
                $stmt->execute([$app_id, $new_name, $file_path, $file_type_label]);
            }
            $success = "Document uploaded successfully!";
        } else {
            $error = "Upload failed. Please try again.";
        }
    }
}

// Get uploaded documents
$docs = $pdo->prepare("SELECT * FROM documents WHERE application_id = ?");
$docs->execute([$app_id]);
$documents = $docs->fetchAll();
$uploaded_types = array_column($documents, 'file_type');
?>

<h1 class="page-title">Upload Documents</h1>
<a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back to Dashboard</a>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Required Documents Checklist -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:25px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;">Required Documents</h3>
    <?php
    $required_docs = [
        'cv' => 'CV / Resume',
        'transcript' => 'Academic Transcripts',
        'national_id' => 'National ID',
        'reference_letter' => 'Reference Letter'
    ];
    foreach ($required_docs as $key => $label):
        $uploaded = in_array($key, $uploaded_types);
    ?>
    <div style="display:flex;align-items:center;padding:10px 0;border-bottom:1px solid #eee;">
        <span style="font-size:20px;margin-right:10px;"><?php echo $uploaded ? '✅' : '⬜'; ?></span>
        <span style="flex:1;"><?php echo $label; ?></span>
        <span style="font-size:13px;color:<?php echo $uploaded ? '#28a745' : '#dc3545'; ?>;">
            <?php echo $uploaded ? 'Uploaded' : 'Not uploaded'; ?>
        </span>
    </div>
    <?php endforeach; ?>
</div>

<!-- Upload Form -->
<div class="form-card" style="max-width:600px;">
    <h2 style="margin-bottom:20px;">Upload a Document</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Document Type</label>
            <select name="file_type" required>
                <option value="">Select document type</option>
                <option value="cv">CV / Resume</option>
                <option value="transcript">Academic Transcripts</option>
                <option value="national_id">National ID</option>
                <option value="reference_letter">Reference Letter</option>
            </select>
        </div>
        <div class="form-group">
            <label>Select File (PDF, JPG, PNG — max 5MB)</label>
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload Document</button>
    </form>
</div>

<!-- Uploaded Documents Table -->
<?php if (!empty($documents)): ?>
<div style="margin-top:30px;">
    <h3 style="color:#1a3c5e;margin-bottom:15px;">Uploaded Documents</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Document Type</th>
                <th>File Name</th>
                <th>Uploaded At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documents as $doc): ?>
            <tr>
                <td><?php echo ucfirst(str_replace('_', ' ', $doc['file_type'])); ?></td>
                <td><?php echo htmlspecialchars($doc['file_name']); ?></td>
                <td><?php echo $doc['uploaded_at']; ?></td>
                <td>
                    <a href="/emba-application/<?php echo $doc['file_path']; ?>" target="_blank" class="btn btn-secondary" style="padding:5px 12px;font-size:12px;">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>