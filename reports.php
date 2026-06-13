<?php
require_once '../includes/header.php';
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /emba-application/auth/login.php");
    exit();
}

// Stats
$total = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$draft = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='draft'")->fetchColumn();
$submitted = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='submitted'")->fetchColumn();
$under_review = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='under_review'")->fetchColumn();
$reviewed = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='reviewed'")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='approved'")->fetchColumn();
$rejected = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='rejected'")->fetchColumn();

// Applications per month
$monthly = $pdo->query("
    SELECT DATE_FORMAT(submitted_at, '%M %Y') as month, COUNT(*) as total
    FROM applications
    WHERE submitted_at IS NOT NULL
    GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')
    ORDER BY submitted_at DESC
    LIMIT 12
")->fetchAll();

// All applications for export
$applications = $pdo->query("
    SELECT a.id, u.name, u.email, a.status, a.submitted_at
    FROM applications a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
")->fetchAll();

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="emba_applications_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Applicant Name', 'Email', 'Status', 'Submitted At']);
    foreach ($applications as $app) {
        fputcsv($output, [$app['id'], $app['name'], $app['email'], $app['status'], $app['submitted_at']]);
    }
    fclose($output);
    exit();
}
?>

<h1 class="page-title">Reports</h1>
<a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:20px;display:inline-block;">← Back to Dashboard</a>

<!-- Summary Stats -->
<div class="dashboard-cards" style="margin-bottom:30px;">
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
        <h3><?php echo $reviewed; ?></h3>
        <p>Reviewed</p>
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

<!-- Status Breakdown -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;margin-bottom:30px;">

    <!-- Status Bar Chart -->
    <div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
        <h3 style="color:#1a3c5e;margin-bottom:20px;">Status Breakdown</h3>
        <?php
        $statuses = [
            'Draft' => ['count' => $draft, 'color' => '#6c757d'],
            'Submitted' => ['count' => $submitted, 'color' => '#007bff'],
            'Under Review' => ['count' => $under_review, 'color' => '#ffc107'],
            'Reviewed' => ['count' => $reviewed, 'color' => '#17a2b8'],
            'Approved' => ['count' => $approved, 'color' => '#28a745'],
            'Rejected' => ['count' => $rejected, 'color' => '#dc3545'],
        ];
        foreach ($statuses as $label => $data):
            $percent = $total > 0 ? round(($data['count'] / $total) * 100) : 0;
        ?>
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                <span style="font-size:13px;"><?php echo $label; ?></span>
                <span style="font-size:13px;font-weight:bold;"><?php echo $data['count']; ?> (<?php echo $percent; ?>%)</span>
            </div>
            <div style="background:#e9ecef;border-radius:10px;height:12px;">
                <div style="width:<?php echo $percent; ?>%;background:<?php echo $data['color']; ?>;height:12px;border-radius:10px;transition:width 0.3s;"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Monthly Applications -->
    <div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
        <h3 style="color:#1a3c5e;margin-bottom:20px;">Applications by Month</h3>
        <?php if (empty($monthly)): ?>
            <p style="color:#666;">No data available yet.</p>
        <?php else: ?>
            <table style="width:100%;font-size:14px;">
                <thead>
                    <tr style="border-bottom:2px solid #eee;">
                        <th style="padding:8px 0;text-align:left;">Month</th>
                        <th style="padding:8px 0;text-align:right;">Applications</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly as $row): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:8px 0;"><?php echo $row['month']; ?></td>
                        <td style="padding:8px 0;text-align:right;font-weight:bold;"><?php echo $row['total']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Export & Full Table -->
<div style="background:white;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
        <h3 style="color:#1a3c5e;">All Applications</h3>
        <a href="reports.php?export=csv" class="btn btn-success" style="padding:8px 20px;">⬇ Export CSV</a>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Applicant Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Submitted At</th>
            </tr>
        </thead>
        <tbody>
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
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>