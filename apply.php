<?php
require_once '../includes/header.php';
require_once '../config/db.php';

// No login required — public form
$error = '';
$success = '';

// Get or create application using session
if (!isset($_SESSION['app_id'])) {
    // Use user_id = NULL since this is a public form
    $stmt = $pdo->prepare("INSERT INTO applications (user_id, status) VALUES (NULL, 'draft')");
    $stmt->execute();
    $_SESSION['app_id'] = $pdo->lastInsertId();
}
$app_id = $_SESSION['app_id'];

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Load faculties, schools, programs for dropdowns
$faculties = $pdo->query("SELECT * FROM faculties ORDER BY name")->fetchAll();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($step === 1) {
        // Declaration + Admission + Payment
        $pdo->prepare("UPDATE applications SET 
            admission_type=?, mode_of_study=?, sponsor=?, 
            payment_method=?, payment_date=?, receipt_number=?
            WHERE id=?")->execute([
            $_POST['admission_type'],
            $_POST['mode_of_study'],
            $_POST['sponsor'],
            $_POST['payment_method'],
            $_POST['payment_date'],
            $_POST['receipt_number'],
            $app_id
        ]);
        header("Location: apply.php?step=2"); exit();

    } elseif ($step === 2) {
        // Personal Details
        $stmt = $pdo->prepare("SELECT id FROM app_personal WHERE application_id=?");
        $stmt->execute([$app_id]);
        if ($stmt->fetch()) {
            $pdo->prepare("UPDATE app_personal SET 
                first_name=?, middle_name=?, last_name=?, full_name=?,
                dob=?, gender=?, religion=?, nationality=?,
                home_province=?, address=?, postal_address=?,
                phone=?, mobile=?, organization=?, org_email=?, landline=?,
                kin_name=?, kin_mobile=?, kin_email=?, kin_relation=?,
                kin_country=?, kin_city=?, kin_province=?, kin_postal=?, kin_organization=?
                WHERE application_id=?")->execute([
                $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'],
                $_POST['first_name'].' '.$_POST['last_name'],
                $_POST['dob'], $_POST['gender'], $_POST['religion'], $_POST['nationality'],
                $_POST['home_province'], $_POST['address'], $_POST['postal_address'],
                $_POST['phone'], $_POST['mobile'], $_POST['organization'],
                $_POST['org_email'], $_POST['landline'],
                $_POST['kin_name'], $_POST['kin_mobile'], $_POST['kin_email'],
                $_POST['kin_relation'], $_POST['kin_country'], $_POST['kin_city'],
                $_POST['kin_province'], $_POST['kin_postal'], $_POST['kin_organization'],
                $app_id
            ]);
        } else {
            $pdo->prepare("INSERT INTO app_personal 
                (application_id, first_name, middle_name, last_name, full_name,
                dob, gender, religion, nationality, home_province, address, postal_address,
                phone, mobile, organization, org_email, landline,
                kin_name, kin_mobile, kin_email, kin_relation,
                kin_country, kin_city, kin_province, kin_postal, kin_organization)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $app_id,
                $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'],
                $_POST['first_name'].' '.$_POST['last_name'],
                $_POST['dob'], $_POST['gender'], $_POST['religion'], $_POST['nationality'],
                $_POST['home_province'], $_POST['address'], $_POST['postal_address'],
                $_POST['phone'], $_POST['mobile'], $_POST['organization'],
                $_POST['org_email'], $_POST['landline'],
                $_POST['kin_name'], $_POST['kin_mobile'], $_POST['kin_email'],
                $_POST['kin_relation'], $_POST['kin_country'], $_POST['kin_city'],
                $_POST['kin_province'], $_POST['kin_postal'], $_POST['kin_organization']
            ]);
        }
        // Store employment status for conditional rendering in step 4
        $_SESSION['is_employed'] = !empty($_POST['organization']);
        header("Location: apply.php?step=3"); exit();

    } elseif ($step === 3) {
        // Course Information
        $pdo->prepare("UPDATE applications SET program_id=? WHERE id=?")
            ->execute([$_POST['program_id'], $app_id]);
        // Store selected faculty id in session for conditional logic
        $_SESSION['selected_faculty_id'] = $_POST['faculty_id'] ?? '';

        $stmt = $pdo->prepare("SELECT id FROM app_academic WHERE application_id=?");
        $stmt->execute([$app_id]);
        if ($stmt->fetch()) {
            $pdo->prepare("UPDATE app_academic SET 
                degree=?, qualification_attained=?, institution=?,
                graduation_year=?, gpa=?, research_title=?
                WHERE application_id=?")->execute([
                $_POST['highest_qualification'], $_POST['qualification_attained'],
                $_POST['institution'], $_POST['completion_year'],
                $_POST['gpa'], $_POST['research_title'] ?? '', $app_id
            ]);
        } else {
            $pdo->prepare("INSERT INTO app_academic 
                (application_id, degree, qualification_attained, institution,
                graduation_year, gpa, research_title)
                VALUES (?,?,?,?,?,?,?)")->execute([
                $app_id, $_POST['highest_qualification'],
                $_POST['qualification_attained'], $_POST['institution'],
                $_POST['completion_year'], $_POST['gpa'],
                $_POST['research_title'] ?? ''
            ]);
        }
        header("Location: apply.php?step=4"); exit();

    } elseif ($step === 4) {
        // Employment — only save if employed
        $is_employed = $_SESSION['is_employed'] ?? false;
        $is_returning = ($app['admission_type'] ?? '') === 'Returning Student';

        $stmt = $pdo->prepare("SELECT id FROM app_work WHERE application_id=?");
        $stmt->execute([$app_id]);
        if ($stmt->fetch()) {
            $pdo->prepare("UPDATE app_work SET 
                employer=?, job_title=?, employer_address=?,
                employment_start=?, employment_end=?,
                years_experience=?, summary=?,
                previously_accepted=?, reason_not_registered=?, prev_acceptance_year=?
                WHERE application_id=?")->execute([
                $is_employed ? ($_POST['employer'] ?? '') : null,
                $is_employed ? ($_POST['position'] ?? '') : null,
                $is_employed ? ($_POST['employer_address'] ?? '') : null,
                $is_employed ? ($_POST['employment_start'] ?? null) : null,
                $is_employed ? ($_POST['employment_end'] ?? null) : null,
                $is_employed ? ($_POST['years_experience'] ?? null) : null,
                $is_employed ? ($_POST['summary'] ?? '') : null,
                $is_returning ? ($_POST['previously_accepted'] ?? '') : null,
                $is_returning ? ($_POST['reason_not_registered'] ?? '') : null,
                $is_returning ? ($_POST['prev_year'] ?? '') : null,
                $app_id
            ]);
        } else {
            $pdo->prepare("INSERT INTO app_work 
                (application_id, employer, job_title, employer_address,
                employment_start, employment_end, years_experience, summary,
                previously_accepted, reason_not_registered, prev_acceptance_year)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $app_id,
                $is_employed ? ($_POST['employer'] ?? '') : null,
                $is_employed ? ($_POST['position'] ?? '') : null,
                $is_employed ? ($_POST['employer_address'] ?? '') : null,
                $is_employed ? ($_POST['employment_start'] ?? null) : null,
                $is_employed ? ($_POST['employment_end'] ?? null) : null,
                $is_employed ? ($_POST['years_experience'] ?? null) : null,
                $is_employed ? ($_POST['summary'] ?? '') : null,
                $is_returning ? ($_POST['previously_accepted'] ?? '') : null,
                $is_returning ? ($_POST['reason_not_registered'] ?? '') : null,
                $is_returning ? ($_POST['prev_year'] ?? '') : null
            ]);
        }
        header("Location: apply.php?step=5"); exit();

    } elseif ($step === 5) {
        // Document Upload
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $max_size = 5 * 1024 * 1024;
        $upload_dir = __DIR__ . '/../uploads/' . $app_id . '/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        // Determine which doc types are expected based on program type
        $faculty_id = $_SESSION['selected_faculty_id'] ?? '';
        $is_postgrad_faculty = false;
        if ($faculty_id) {
            $frow = $pdo->prepare("SELECT name FROM faculties WHERE id=?");
            $frow->execute([$faculty_id]);
            $fname = strtolower($frow->fetchColumn() ?? '');
            $is_postgrad_faculty = strpos($fname, 'postgraduate') !== false || strpos($fname, 'masters') !== false || strpos($fname, 'graduate') !== false;
        }
        $admission_type = $app['admission_type'] ?? '';
        $is_returning = $admission_type === 'Returning Student';

        if ($is_postgrad_faculty) {
            $doc_types = ['fee_receipt', 'national_id', 'cv', 'transcript', 'reference_letter', 'employer_letter'];
        } elseif ($is_returning) {
            $doc_types = ['transcript', 'reference_letter', 'cover_letter', 'id_photo', 'fee_receipt'];
        } else {
            // New / Transfer degree student
            $doc_types = ['grade12_cert', 'reference_letter', 'fee_receipt', 'id_photo'];
        }

        foreach ($doc_types as $doc_type) {
            if (isset($_FILES[$doc_type]) && $_FILES[$doc_type]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$doc_type];
                // Re-check mime via finfo for security
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $real_type = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (in_array($real_type, $allowed_types) && $file['size'] <= $max_size) {
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $new_name = $doc_type . '_' . time() . '.' . $ext;
                    $file_path = 'uploads/' . $app_id . '/' . $new_name;
                    if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_name)) {
                        $stmt = $pdo->prepare("SELECT id FROM documents WHERE application_id=? AND file_type=?");
                        $stmt->execute([$app_id, $doc_type]);
                        if ($stmt->fetch()) {
                            $pdo->prepare("UPDATE documents SET file_name=?, file_path=?, uploaded_at=NOW() WHERE application_id=? AND file_type=?")
                                ->execute([$new_name, $file_path, $app_id, $doc_type]);
                        } else {
                            $pdo->prepare("INSERT INTO documents (application_id, file_name, file_path, file_type) VALUES (?,?,?,?)")
                                ->execute([$app_id, $new_name, $file_path, $doc_type]);
                        }
                    }
                }
            }
        }
        header("Location: apply.php?step=6"); exit();

    } elseif ($step === 6) {
        // Final Submit or Save to Dashboard
        $personal = $pdo->prepare("SELECT * FROM app_personal WHERE application_id=?");
        $personal->execute([$app_id]);
        $personal_row = $personal->fetch();
        $email = $personal_row['phone'] ?? ''; // email stored in phone field
        $full_name = trim(($personal_row['first_name']??'').' '.($personal_row['last_name']??''));

        // Save to dashboard (link application to logged-in user if they are in session)
        if (isset($_POST['save_to_dashboard']) && isset($_SESSION['user_id'])) {
            $pdo->prepare("UPDATE applications SET user_id=? WHERE id=?")
                ->execute([$_SESSION['user_id'], $app_id]);
            // Also update notification
            $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?,?,0,NOW())")
                ->execute([$_SESSION['user_id'], "Your application #$app_id has been saved to your dashboard for reference."]);
            header("Location: /emba-application/applicant/dashboard.php"); exit();
        }

        $pdo->prepare("UPDATE applications SET status='submitted', submitted_at=NOW() WHERE id=?")
            ->execute([$app_id]);

        // Send confirmation email using PHP mail()
        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subject = "Higher Education Online Application System (emba) Received – PNG University of Technology";
            $body = "Dear $full_name,\r\n\r\n"
                . "Thank you for submitting your application to PNG University of Technology.\r\n\r\n"
                . "Your Application ID is: #$app_id\r\n\r\n"
                . "Our admissions team will review your application and contact you regarding the next steps. "
                . "You may also log in to the applicant portal to track your application status.\r\n\r\n"
                . "If you have any questions, please contact the Admissions Office.\r\n\r\n"
                . "Kind regards,\r\n"
                . "Admissions Office\r\n"
                . "PNG University of Technology\r\n"
                . "Lae, Morobe Province, Papua New Guinea";
            $headers  = "From: noreply@pnguot.ac.pg\r\n";
            $headers .= "Reply-To: admissions@pnguot.ac.pg\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            @mail($email, $subject, $body, $headers);

            // Also email admin
            @mail('admissions@pnguot.ac.pg',
                "New Application Received – #$app_id",
                "A new application has been submitted by $full_name ($email).\n\nApplication ID: #$app_id\n\nPlease log in to the admin portal to review.",
                "From: noreply@pnguot.ac.pg\r\n"
            );
        }

        unset($_SESSION['app_id'], $_SESSION['selected_faculty_id'], $_SESSION['is_employed']);
        header("Location: apply.php?submitted=1"); exit();
    }
}

// Load existing data
$app = $pdo->prepare("SELECT * FROM applications WHERE id=?");
$app->execute([$app_id]);
$app = $app->fetch();

$personal = $pdo->prepare("SELECT * FROM app_personal WHERE application_id=?");
$personal->execute([$app_id]);
$personal = $personal->fetch();

$academic = $pdo->prepare("SELECT * FROM app_academic WHERE application_id=?");
$academic->execute([$app_id]);
$academic = $academic->fetch();

$work = $pdo->prepare("SELECT * FROM app_work WHERE application_id=?");
$work->execute([$app_id]);
$work = $work->fetch();

$docs = $pdo->prepare("SELECT * FROM documents WHERE application_id=?");
$docs->execute([$app_id]);
$documents = $docs->fetchAll();
$uploaded_types = array_column($documents, 'file_type');

$provinces = ['Central','Chimbu','Eastern Highlands','East New Britain','East Sepik',
    'Enga','Gulf','Hela','Jiwaka','Madang','Manus','Milne Bay','Morobe','National Capital District',
    'New Ireland','Northern','Southern Highlands','West New Britain','West Sepik',
    'Western','Western Highlands','Bougainville'];
?>

<div class="main-content">

<?php if (isset($_GET['submitted'])): ?>
<!-- Success Page -->
<div style="min-height:80vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;">
    <div style="background:white;padding:60px;border-radius:16px;box-shadow:0 4px 30px rgba(0,0,0,0.1);text-align:center;max-width:600px;">
        <div style="font-size:70px;margin-bottom:20px;">🎉</div>
        <h2 style="color: #0F2D4A;font-size:28px;margin-bottom:15px;">Application Submitted!</h2>
        <p style="color:#555;font-size:15px;margin-bottom:10px;">Your application has been successfully submitted to PNG University of Technology.</p>
        <p style="color:#555;font-size:15px;margin-bottom:30px;">You will receive email notifications regarding the status of your application.</p>
        <div style="background:#fff5f5;border:1px solid #ffcccc;padding:20px;border-radius:8px;margin-bottom:25px;">
            <p style="color: #0F2D4A;font-weight:600;margin:0;">📧 Check your email for confirmation and updates.</p>
        </div>
        <a href="/emba-application/" style="background: #0F2D4A;color:white;padding:13px 30px;border-radius:8px;text-decoration:none;font-weight:700;">Back to Home</a>
    </div>
</div>

<?php else: ?>

<!-- Form Header -->
<div style="background:linear-gradient(135deg,  #123458 50%, #1E4E79 100%);padding:30px 40px;color:white;">
    <div style="max-width:900px;margin:0 auto;">
        <h1 style="font-size:26px;font-weight:800;margin-bottom:5px;">Online Application Form</h1>
        <p style="opacity:0.8;font-size:14px;">UNIVERSITY </p>
    </div>
</div>

<!-- Progress Bar -->
<div style="background:white;border-bottom:1px solid #eee;padding:20px 40px;">
    <div style="max-width:900px;margin:0 auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <span style="font-size:13px;color:#666;">Step <?php echo $step; ?> of 6</span>
            <span style="font-size:13px;color: #0f2d4a;font-weight:600;"><?php echo round(($step/6)*100); ?>% Complete</span>
        </div>
        <div style="background:#e9ecef;border-radius:10px;height:8px;">
            <div style="width:<?php echo round(($step/6)*100); ?>%;background:linear-gradient(135deg, #2d8ed9);height:8px;border-radius:10px;transition:width 0.3s;"></div>
        </div>
        <!-- Step Labels -->
        <div style="display:flex;justify-content:space-between;margin-top:12px;">
            <?php
            $step_labels = ['Declaration', 'Personal Details', 'Course Info', 'Employment', 'Documents', 'Submit'];
            foreach ($step_labels as $i => $label):
                $num = $i + 1;
                $active = $step === $num;
                $done = $step > $num;
            ?>
            <div style="text-align:center;flex:1;">
                <div style="width:30px;height:30px;border-radius:50%;
                    background:<?php echo $done ? '#28a745' : ($active ? ' #163d63' : '#e9ecef'); ?>;
                    color:<?php echo ($done||$active) ? 'white' : '#aaa'; ?>;
                    display:inline-flex;align-items:center;justify-content:center;
                    font-size:12px;font-weight:700;margin-bottom:4px;">
                    <?php echo $done ? '✓' : $num; ?>
                </div>
                <div style="font-size:10px;color:<?php echo $active ? ' #163d63' : '#999'; ?>;font-weight:<?php echo $active ? '700':'400'; ?>;">
                    <?php echo $label; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Form Content -->
<div style="max-width:900px;margin:30px auto;padding:0 20px;">
<form method="POST" enctype="multipart/form-data">

<?php if ($step === 1): ?>
<!-- STEP 1: Declaration + Admission Type + Payment -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:5px;">⚠️ ZERO TOLERANCE FOR FRAUD/DISHONESTY</h2>
    <div style="background:#fff5f5;border:1px solid #ffcccc;padding:20px;border-radius:8px;margin-bottom:20px;font-size:14px;color:#555;line-height:1.8;">
        Applicants who provide false, fraudulent or misleading information of any kind on this application or its attachments are <strong>banned for life</strong> from ever being able to study at the PNG University of Technology. Fraud includes ANY alteration of school records or grades, falsified or misleading employment information, false referee contact address/phone numbers, signature witnesses, etc. By proceeding you agree to permit that the university keep records of personal information provided through this medium of application.
    </div>
    <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="checkbox" name="final_confirm" style="width:18px;height:18px;accent-color: #0F2D4A;">
            <span style="font-weight:600;color:#333;">I Agree to the above declaration *</span>
        </label>
    </div>
</div>

<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:18px;margin-bottom:20px;">Admission Information</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Please select admission type *</label>
            <select name="admission_type" >
                <option value="">Select...</option>
                <option value="New Student" <?php echo ($app['admission_type']??'')==='New Student'?'selected':''; ?>>New Student</option>
                <option value="Returning Student" <?php echo ($app['admission_type']??'')==='Returning Student'?'selected':''; ?>>Returning Student</option>
                <option value="Transfer Student" <?php echo ($app['admission_type']??'')==='Transfer Student'?'selected':''; ?>>Transfer Student</option>
            </select>
        </div>
        <div class="form-group">
            <label>Mode of Study *</label>
            <select name="mode_of_study" >
                <option value="">Select...</option>
                <option value="Full-Time" <?php echo ($app['mode_of_study']??'')==='Full-Time'?'selected':''; ?>>Full-Time</option>
                <option value="Part-Time" <?php echo ($app['mode_of_study']??'')==='Part-Time'?'selected':''; ?>>Part-Time</option>
                <option value="Distance/Online" <?php echo ($app['mode_of_study']??'')==='Distance/Online'?'selected':''; ?>>Distance / Online</option>
            </select>
        </div>
    </div>

    <!-- Checklist -->
    <div style="background:#f8f9fa;padding:20px;border-radius:8px;margin:15px 0;">
        <h4 style="color: #0F2D4A;margin-bottom:12px;">PGS Admission Checklist — New Students *</h4>
        <p style="font-size:13px;color:#666;margin-bottom:12px;">Ensure to have all documents in place and check boxes before you proceed:</p>
        <?php
        $checklist = ['Application Fee Receipt','Valid ID Card','Confirmation Letter From Employer','Reference Letter','Academic Transcripts'];
        foreach ($checklist as $item): ?>
        <label style="display:flex;align-items:center;gap:10px;margin-bottom:8px;cursor:pointer;">
            <input type="checkbox" name="checklist[]" value="<?php echo $item; ?>" style="accent-color: #0F2D4A;width:16px;height:16px;">
            <span style="font-size:14px;"><?php echo $item; ?></span>
        </label>
        <?php endforeach; ?>
    </div>
</div>

<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:18px;margin-bottom:20px;">Application Processing Fee Payment Details</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Sponsor(s) *</label>
            <select name="sponsor" >
                <option value="">Select...</option>
                <option value="Self Sponsor">Self Sponsor</option>
                <option value="LNSDC">LNSDC</option>
                <option value="Corporate">Corporate</option>
                <option value="GAP">GAP</option>
                <option value="Others">Others</option>
            </select>
        </div>
        <div class="form-group">
            <label>Select Payment Method *</label>
            <select name="payment_method" >
                <option value="">Select...</option>
                <option value="Bank Deposit">Bank Deposit</option>
                <option value="Mobile Banking Transfer">Mobile Banking Transfer</option>
                <option value="Internet Banking Transfer">Internet Banking Transfer</option>
                <option value="BSP Pay">BSP Pay</option>
                <option value="EftPoS">EftPoS</option>
            </select>
        </div>
        <div class="form-group">
            <label>Payment Date *</label>
            <input type="date" name="payment_date" value="<?php echo $app['payment_date']??''; ?>" >
        </div>
        <div class="form-group">
            <label>Receipt Number *</label>
            <input type="text" name="receipt_number" value="<?php echo htmlspecialchars($app['receipt_number']??''); ?>" placeholder="Enter receipt number" >
        </div>
    </div>
</div>

<?php elseif ($step === 2): ?>
<!-- STEP 2: Personal Details -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:5px;">Personal Details</h2>
    <p style="color:#666;font-size:13px;margin-bottom:25px;">Your full name indicated here should be the name shown on your academic Certificate, transcripts etc.</p>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;margin-bottom:20px;">
        <div class="form-group">
            <label>First Name *</label>
            <input type="text" name="first_name" value="<?php echo htmlspecialchars($personal['first_name']??''); ?>" placeholder="First Name" >
        </div>
        <div class="form-group">
            <label>Middle Name</label>
            <input type="text" name="middle_name" value="<?php echo htmlspecialchars($personal['middle_name']??''); ?>" placeholder="Middle Name (optional)">
        </div>
        <div class="form-group">
            <label>Last Name *</label>
            <input type="text" name="last_name" value="<?php echo htmlspecialchars($personal['last_name']??''); ?>" placeholder="Last Name" >
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;margin-bottom:20px;">
        <div class="form-group">
            <label>Date of Birth *</label>
            <input type="date" name="dob" value="<?php echo $personal['dob']??''; ?>" >
        </div>
        <div class="form-group">
            <label>Religion *</label>
            <input type="text" name="religion" value="<?php echo htmlspecialchars($personal['religion']??''); ?>" placeholder="e.g. Christian" >
        </div>
        <div class="form-group">
            <label>Country of Citizenship *</label>
            <input type="text" name="nationality" value="<?php echo htmlspecialchars($personal['nationality']??'PNG'); ?>" >
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
        <div class="form-group">
            <label>Gender *</label>
            <select name="gender" >
                <option value="">Select...</option>
                <option value="Male" <?php echo ($personal['gender']??'')==='Male'?'selected':''; ?>>Male</option>
                <option value="Female" <?php echo ($personal['gender']??'')==='Female'?'selected':''; ?>>Female</option>
            </select>
        </div>
        <div class="form-group">
            <label>Home Province *</label>
            <select name="home_province" >
                <option value="">Select Province...</option>
                <?php foreach ($provinces as $p): ?>
                <option value="<?php echo $p; ?>" <?php echo ($personal['home_province']??'')===$p?'selected':''; ?>><?php echo $p; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>Current Residential Address *</label>
        <input type="text" name="address" value="<?php echo htmlspecialchars($personal['address']??''); ?>" placeholder="Street, City, Province" >
    </div>
</div>

<!-- Contact Details -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:18px;margin-bottom:20px;">Contact Details</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div class="form-group">
            <label>Email Address * <small style="color:#dc3545;">(make no errors)</small></label>
            <input type="email" name="phone" value="<?php echo htmlspecialchars($personal['phone']??''); ?>" placeholder="your@email.com" >
        </div>
        <div class="form-group">
            <label>Mobile Number *</label>
            <input type="text" name="mobile" value="<?php echo htmlspecialchars($personal['mobile']??''); ?>" placeholder="+675 7xxx xxxx" >
        </div>
        <div class="form-group">
            <label>Postal Address *</label>
            <textarea name="postal_address" rows="2"><?php echo htmlspecialchars($personal['postal_address']??''); ?></textarea>
        </div>
        <div class="form-group">
            <label>Organization (If Employed)</label>
            <input type="text" name="organization" value="<?php echo htmlspecialchars($personal['organization']??''); ?>">
        </div>
        <div class="form-group">
            <label>Organization Email <small style="color:#dc3545;">(make no errors)</small></label>
            <input type="email" name="org_email" value="<?php echo htmlspecialchars($personal['org_email']??''); ?>">
        </div>
        <div class="form-group">
            <label>Landline</label>
            <input type="text" name="landline" value="<?php echo htmlspecialchars($personal['landline']??''); ?>" placeholder="+675 xxx xxxx">
        </div>
    </div>
</div>

<!-- Next of Kin -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:18px;margin-bottom:20px;">Next of Kin Details (Emergency Contact)</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div class="form-group">
            <label>Full Name of Kin *</label>
            <input type="text" name="kin_name" value="<?php echo htmlspecialchars($personal['kin_name']??''); ?>" >
        </div>
        <div class="form-group">
            <label>Mobile Number of Kin *</label>
            <input type="text" name="kin_mobile" value="<?php echo htmlspecialchars($personal['kin_mobile']??''); ?>" >
        </div>
        <div class="form-group">
            <label>Email of Kin <small style="color:#dc3545;">(make no errors)</small></label>
            <input type="email" name="kin_email" value="<?php echo htmlspecialchars($personal['kin_email']??''); ?>">
        </div>
        <div class="form-group">
            <label>Relation to Next of Kin *</label>
            <input type="text" name="kin_relation" value="<?php echo htmlspecialchars($personal['kin_relation']??''); ?>" placeholder="e.g. Spouse, Parent" >
        </div>
        <div class="form-group">
            <label>Country of Kin *</label>
            <input type="text" name="kin_country" value="<?php echo htmlspecialchars($personal['kin_country']??'PNG'); ?>" >
        </div>
        <div class="form-group">
            <label>Postal Address of Kin</label>
            <textarea name="kin_postal" rows="2"><?php echo htmlspecialchars($personal['kin_postal']??''); ?></textarea>
        </div>
        <div class="form-group">
            <label>City / Town of Kin *</label>
            <input type="text" name="kin_city" value="<?php echo htmlspecialchars($personal['kin_city']??''); ?>" >
        </div>
        <div class="form-group">
            <label>Province of Kin *</label>
            <select name="kin_province" >
                <option value="">Select Province...</option>
                <?php foreach ($provinces as $p): ?>
                <option value="<?php echo $p; ?>" <?php echo ($personal['kin_province']??'')===$p?'selected':''; ?>><?php echo $p; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Organization of Kin (If Employed)</label>
            <input type="text" name="kin_organization" value="<?php echo htmlspecialchars($personal['kin_organization']??''); ?>">
        </div>
    </div>
</div>

<?php elseif ($step === 3): ?>
<!-- STEP 3: Course Information -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:20px;">Course Information</h2>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
        <div class="form-group">
            <label>Faculty *</label>
            <select name="faculty_id" id="faculty_select" required onchange="loadSchools(this.value); checkPostgradFaculty(this);">
                <option value="">Select Faculty...</option>
                <?php foreach ($faculties as $f): ?>
                <option value="<?php echo $f['id']; ?>" data-name="<?php echo htmlspecialchars(strtolower($f['name'])); ?>"><?php echo htmlspecialchars($f['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>School *</label>
            <select name="school_id" id="school_select" required onchange="loadPrograms(this.value)">
                <option value="">Select School...</option>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>Program / Course *</label>
        <select name="program_id" id="program_select" >
            <option value="">Select Program...</option>
        </select>
    </div>

    <div class="form-group">
        <label>Research Title (if applicable)</label>
        <input type="text" name="research_title" value="<?php echo htmlspecialchars($academic['research_title']??''); ?>" placeholder="Enter your proposed research title">
    </div>
</div>

<!-- Education History — only shown for Postgraduate/Masters faculty -->
<div id="education_history_section" style="display:none;">
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:5px;">Education History</h2>
    <h3 style="color: #0F2D4A;font-size:16px;margin-bottom:20px;">Tertiary Qualification</h3>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div class="form-group">
            <label>Highest Qualification</label>
            <select name="highest_qualification">
                <option value="">Select...</option>
                <option value="Bachelor's Degree" <?php echo ($academic['degree']??'')==="Bachelor's Degree"?'selected':''; ?>>Bachelor's Degree</option>
                <option value="Master's Degree" <?php echo ($academic['degree']??'')==="Master's Degree"?'selected':''; ?>>Master's Degree</option>
                <option value="PhD" <?php echo ($academic['degree']??'')==='PhD'?'selected':''; ?>>PhD</option>
                <option value="Diploma" <?php echo ($academic['degree']??'')==='Diploma'?'selected':''; ?>>Diploma</option>
                <option value="Certificate" <?php echo ($academic['degree']??'')==='Certificate'?'selected':''; ?>>Certificate</option>
            </select>
        </div>
        <div class="form-group">
            <label>Qualification Attained</label>
            <input type="text" name="qualification_attained" value="<?php echo htmlspecialchars($academic['qualification_attained']??''); ?>" placeholder="e.g. Degree in Business">
        </div>
        <div class="form-group">
            <label>Name of Institution</label>
            <input type="text" name="institution" value="<?php echo htmlspecialchars($academic['institution']??''); ?>">
        </div>
        <div class="form-group">
            <label>Year of Completion</label>
            <input type="number" name="completion_year" min="1980" max="2026" value="<?php echo $academic['graduation_year']??''; ?>">
        </div>
        <div class="form-group">
            <label>GPA / Grade</label>
            <input type="text" name="gpa" value="<?php echo htmlspecialchars($academic['gpa']??''); ?>" placeholder="e.g. 3.50 or Credit">
        </div>
    </div>
</div>
</div>

<script>
function checkPostgradFaculty(sel) {
    const name = sel.options[sel.selectedIndex]?.getAttribute('data-name') || '';
    const isPostgrad = name.includes('postgraduate') || name.includes('graduate') || name.includes('masters') || name.includes('master');
    document.getElementById('education_history_section').style.display = isPostgrad ? 'block' : 'none';
}
function loadSchools(facultyId) {
    const schoolSelect = document.getElementById('school_select');
    schoolSelect.innerHTML = '<option value="">Loading...</option>';
    if (!facultyId) { schoolSelect.innerHTML = '<option value="">Select School...</option>'; return; }
    fetch(`/emba-application/applicant/get_schools.php?faculty_id=${facultyId}`)
        .then(r => r.json())
        .then(data => {
            schoolSelect.innerHTML = '<option value="">Select School...</option>';
            data.forEach(s => schoolSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`);
        });
}
function loadPrograms(schoolId) {
    const programSelect = document.getElementById('program_select');
    programSelect.innerHTML = '<option value="">Loading...</option>';
    if (!schoolId) { programSelect.innerHTML = '<option value="">Select Program...</option>'; return; }
    fetch(`/emba-application/applicant/get_programs.php?school_id=${schoolId}`)
        .then(r => r.json())
        .then(data => {
            programSelect.innerHTML = '<option value="">Select Program...</option>';
            data.forEach(p => programSelect.innerHTML += `<option value="${p.id}">${p.name}</option>`);
        });
}
// Restore state on page load if faculty was already selected
window.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('faculty_select');
    if (sel && sel.value) checkPostgradFaculty(sel);
});
</script>

<?php elseif ($step === 4): ?>
<!-- STEP 4: Employment -->
<?php
$show_employment = $_SESSION['is_employed'] ?? (!empty($personal['organization']));
$is_returning_step4 = ($app['admission_type'] ?? '') === 'Returning Student';
?>

<?php if ($show_employment): ?>
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:20px;">Employment Records</h2>
    <p style="color:#666;font-size:13px;margin-bottom:20px;">Since you indicated you are employed, please fill in your employment details below.</p>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div class="form-group">
            <label>Employer Name *</label>
            <input type="text" name="employer" value="<?php echo htmlspecialchars($work['employer']??''); ?>" >
        </div>
        <div class="form-group">
            <label>Position *</label>
            <input type="text" name="position" value="<?php echo htmlspecialchars($work['job_title']??''); ?>" >
        </div>
        <div class="form-group">
            <label>Years of Experience *</label>
            <input type="number" name="years_experience" min="0" value="<?php echo $work['years_experience']??''; ?>" >
        </div>
        <div class="form-group" style="grid-column:span 3;">
            <label>Employer Address *</label>
            <textarea name="employer_address" rows="2"><?php echo htmlspecialchars($work['employer_address']??''); ?></textarea>
        </div>
        <div class="form-group">
            <label>Date of Employment (Start) *</label>
            <input type="date" name="employment_start" value="<?php echo $work['employment_start']??''; ?>" >
        </div>
        <div class="form-group">
            <label>Date of Employment (End)</label>
            <input type="date" name="employment_end" value="<?php echo $work['employment_end']??''; ?>">
        </div>
        <div class="form-group">
            <label>Work Summary</label>
            <textarea name="summary" rows="2"><?php echo htmlspecialchars($work['summary']??''); ?></textarea>
        </div>
    </div>
</div>
<?php else: ?>
<div style="background:white;border-radius:12px;padding:25px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <p style="color:#666;font-size:14px;">ℹ️ You indicated you are not currently employed. Employment details are not required. Proceed to the next step.</p>
</div>
<?php endif; ?>

<?php if ($is_returning_step4): ?>
<!-- Previous Acceptance — only for Returning Students -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:18px;margin-bottom:20px;">Previous Acceptance</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
        <div class="form-group">
            <label>Have you been previously accepted to do postgraduate studies at PNGUoT? *</label>
            <select name="previously_accepted" id="prev_accepted_select" onchange="togglePrevAcceptance(this.value)">
                <option value="">Select...</option>
                <option value="yes" <?php echo ($work['previously_accepted']??'')==='yes'?'selected':''; ?>>Yes</option>
                <option value="no" <?php echo ($work['previously_accepted']??'')==='no'?'selected':''; ?>>No</option>
            </select>
        </div>
        <div class="form-group" id="prev_reason_group" style="display:<?php echo ($work['previously_accepted']??'')==='yes' ? 'block' : 'none'; ?>;">
            <label>Reason for not registering</label>
            <select name="reason_not_registered">
                <option value="">Select...</option>
                <option value="Financial constraints" <?php echo ($work['reason_not_registered']??'')==='Financial constraints'?'selected':''; ?>>Financial constraints</option>
                <option value="Personal reasons" <?php echo ($work['reason_not_registered']??'')==='Personal reasons'?'selected':''; ?>>Personal reasons</option>
                <option value="Work commitments" <?php echo ($work['reason_not_registered']??'')==='Work commitments'?'selected':''; ?>>Work commitments</option>
                <option value="Other" <?php echo ($work['reason_not_registered']??'')==='Other'?'selected':''; ?>>Other</option>
            </select>
        </div>
        <div class="form-group" id="prev_year_group" style="display:<?php echo ($work['previously_accepted']??'')==='yes' ? 'block' : 'none'; ?>;">
            <label>Year</label>
            <input type="text" name="prev_year" value="<?php echo htmlspecialchars($work['prev_acceptance_year']??''); ?>" placeholder="e.g. 2023">
        </div>
    </div>
</div>
<script>
function togglePrevAcceptance(val) {
    const show = val === 'yes';
    document.getElementById('prev_reason_group').style.display = show ? 'block' : 'none';
    document.getElementById('prev_year_group').style.display = show ? 'block' : 'none';
}
</script>
<?php endif; ?>

<?php elseif ($step === 5): ?>
<!-- STEP 5: Documents -->
<?php
// Determine program/faculty type
$faculty_id_session = $_SESSION['selected_faculty_id'] ?? '';
$is_postgrad_upload = false;
if ($faculty_id_session) {
    $frow2 = $pdo->prepare("SELECT name FROM faculties WHERE id=?");
    $frow2->execute([$faculty_id_session]);
    $fname2 = strtolower($frow2->fetchColumn() ?? '');
    $is_postgrad_upload = strpos($fname2, 'postgraduate') !== false || strpos($fname2, 'graduate') !== false || strpos($fname2, 'master') !== false;
}
$admission_type_upload = $app['admission_type'] ?? '';
$is_returning_upload = $admission_type_upload === 'Returning Student';

if ($is_postgrad_upload) {
    $doc_fields = [
        'fee_receipt'     => 'Application Fee Receipt',
        'national_id'     => 'ID Card Copy',
        'cv'              => 'CV / Resume',
        'transcript'      => 'Latest Certification Copy (Degree/Masters/PhD)',
        'reference_letter'=> 'Reference Letter',
        'employer_letter' => 'Confirmation Letter From Employer',
    ];
    $doc_note = 'Postgraduate / Masters program documents required.';
} elseif ($is_returning_upload) {
    $doc_fields = [
        'transcript'      => 'Recent Academic Transcript',
        'reference_letter'=> 'Character Reference Letter',
        'cover_letter'    => 'Cover Letter',
        'id_photo'        => 'ID Size Photo',
        'fee_receipt'     => 'Application Fee Receipt',
    ];
    $doc_note = 'Returning student documents required.';
} else {
    // New / Transfer student — degree program
    $doc_fields = [
        'grade12_cert'    => 'Grade 12 Certificate',
        'reference_letter'=> 'Character Reference Letter',
        'fee_receipt'     => 'Application Fee Receipt',
        'id_photo'        => 'ID Size Photo',
    ];
    $doc_note = 'New student (degree program) documents required.';
}
?>
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:5px;">Documents to Upload</h2>
    <p style="color:#666;font-size:13px;margin-bottom:5px;">PDF, JPG or PNG formats only. Maximum 5MB per file.</p>
    <p style="color:#1a3c5e;font-size:13px;font-weight:600;margin-bottom:25px;">📋 <?php echo $doc_note; ?></p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;">
        <?php foreach ($doc_fields as $key => $label):
            $uploaded = in_array($key, $uploaded_types);
        ?>
        <div style="border:2px dashed <?php echo $uploaded ? '#28a745' : '#ddd'; ?>;border-radius:10px;padding:20px;text-align:center;background:<?php echo $uploaded ? '#f0fff4' : '#fafafa'; ?>;">
            <div style="font-size:30px;margin-bottom:10px;"><?php echo $uploaded ? '✅' : '📎'; ?></div>
            <p style="font-size:13px;font-weight:600;color:#333;margin-bottom:10px;"><?php echo $label; ?></p>
            <?php if ($uploaded): ?>
                <p style="font-size:12px;color:#28a745;margin-bottom:8px;">Uploaded ✓</p>
            <?php endif; ?>
            <label style="display:block;background: #0F2D4A;color:white;padding:8px 15px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">
                <?php echo $uploaded ? 'Replace File' : 'Choose File'; ?>
                <input type="file" name="<?php echo $key; ?>" accept=".pdf,.jpg,.jpeg,.png" style="display:none;" onchange="showFileName(this, '<?php echo $key; ?>')">
            </label>
            <p id="fname_<?php echo $key; ?>" style="font-size:11px;color:#555;margin-top:6px;word-break:break-all;"></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="margin-top:20px;padding:15px;background:#fff3cd;border-radius:8px;">
        <p style="font-size:13px;color:#856404;margin:0;">⚠️ After selecting files, click <strong>Next Step</strong> to upload them. Do not leave the page before clicking Next.</p>
    </div>
</div>
<script>
function showFileName(input, key) {
    const el = document.getElementById('fname_' + key);
    if (el && input.files.length > 0) el.textContent = '📄 ' + input.files[0].name;
}
</script>

<?php elseif ($step === 6): ?>
<!-- STEP 6: Review & Submit -->
<div style="background:white;border-radius:12px;padding:35px;box-shadow:0 2px 15px rgba(0,0,0,0.07);margin-bottom:25px;">
    <h2 style="color: #0F2D4A;font-size:20px;margin-bottom:20px;">Review Your Application</h2>

    <?php
    $personal_data = $pdo->prepare("SELECT * FROM app_personal WHERE application_id=?");
    $personal_data->execute([$app_id]);
    $pd = $personal_data->fetch();

    $academic_data = $pdo->prepare("SELECT * FROM app_academic WHERE application_id=?");
    $academic_data->execute([$app_id]);
    $ad = $academic_data->fetch();

    $work_data = $pdo->prepare("SELECT * FROM app_work WHERE application_id=?");
    $work_data->execute([$app_id]);
    $wd = $work_data->fetch();

    $prog_data = null;
    if ($app['program_id']) {
        $prog_stmt = $pdo->prepare("SELECT p.name, s.name as school, f.name as faculty FROM programs p JOIN schools s ON p.school_id=s.id JOIN faculties f ON s.faculty_id=f.id WHERE p.id=?");
        $prog_stmt->execute([$app['program_id']]);
        $prog_data = $prog_stmt->fetch();
    }
    ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div style="background:#f8f9fa;padding:20px;border-radius:8px;">
            <h4 style="color: #0F2D4A;margin-bottom:12px;">Personal Details</h4>
            <p style="font-size:13px;color:#555;line-height:2;">
                <strong>Name:</strong> <?php echo htmlspecialchars(($pd['first_name']??'').' '.($pd['last_name']??'')); ?><br>
                <strong>DOB:</strong> <?php echo $pd['dob']??'N/A'; ?><br>
                <strong>Gender:</strong> <?php echo $pd['gender']??'N/A'; ?><br>
                <strong>Email:</strong> <?php echo htmlspecialchars($pd['phone']??'N/A'); ?><br>
                <strong>Mobile:</strong> <?php echo htmlspecialchars($pd['mobile']??'N/A'); ?>
            </p>
        </div>
        <div style="background:#f8f9fa;padding:20px;border-radius:8px;">
            <h4 style="color: #0F2D4A;margin-bottom:12px;">Course Selected</h4>
            <p style="font-size:13px;color:#555;line-height:2;">
                <strong>Faculty:</strong> <?php echo htmlspecialchars($prog_data['faculty']??'N/A'); ?><br>
                <strong>School:</strong> <?php echo htmlspecialchars($prog_data['school']??'N/A'); ?><br>
                <strong>Program:</strong> <?php echo htmlspecialchars($prog_data['name']??'N/A'); ?><br>
                <strong>Mode:</strong> <?php echo htmlspecialchars($app['mode_of_study']??'N/A'); ?>
            </p>
        </div>
        <div style="background:#f8f9fa;padding:20px;border-radius:8px;">
            <h4 style="color: #0F2D4A;margin-bottom:12px;">Academic Background</h4>
            <p style="font-size:13px;color:#555;line-height:2;">
                <strong>Qualification:</strong> <?php echo htmlspecialchars($ad['degree']??'N/A'); ?><br>
                <strong>Institution:</strong> <?php echo htmlspecialchars($ad['institution']??'N/A'); ?><br>
                <strong>Year:</strong> <?php echo $ad['graduation_year']??'N/A'; ?><br>
                <strong>GPA:</strong> <?php echo htmlspecialchars($ad['gpa']??'N/A'); ?>
            </p>
        </div>
        <div style="background:#f8f9fa;padding:20px;border-radius:8px;">
            <h4 style="color: #0F2D4A;margin-bottom:12px;">Employment</h4>
            <p style="font-size:13px;color:#555;line-height:2;">
                <strong>Employer:</strong> <?php echo htmlspecialchars($wd['employer']??'N/A'); ?><br>
                <strong>Position:</strong> <?php echo htmlspecialchars($wd['job_title']??'N/A'); ?><br>
                <strong>Experience:</strong> <?php echo ($wd['years_experience']??'N/A'); ?> years
            </p>
        </div>
    </div>

    <div style="background:#fff5f5;border:1px solid #ffcccc;padding:20px;border-radius:8px;margin-top:20px;">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="checkbox" name="final_confirm" style="width:18px;height:18px;accent-color: #0F2D4A;">
            <span style="font-size:14px;font-weight:600;color:#333;">I confirm that all information provided is true and accurate. I understand that false information will result in disqualification.</span>
        </label>
    </div>

    <div style="margin-top:15px;padding:15px;background:#fff3cd;border-radius:8px;">
        <p style="font-size:13px;color:#856404;margin:0;">⚠️ Make sure to click the submit button <strong>once</strong> and not twice if it is slow. After clicking submit it will take a few seconds to confirm submission.</p>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
    <div style="margin-top:15px;padding:15px;background:#e8f4f8;border:1px solid #b8d8e8;border-radius:8px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div>
            <p style="font-size:14px;color:#1a3c5e;font-weight:600;margin:0;">📌 Save Application to Dashboard</p>
            <p style="font-size:13px;color:#555;margin:4px 0 0;">Save a copy to your dashboard to view later for reference before submitting.</p>
        </div>
        <button type="submit" name="save_to_dashboard" value="1" style="background:#1a3c5e;color:white;padding:10px 20px;border-radius:8px;border:none;font-weight:600;font-size:13px;cursor:pointer;white-space:nowrap;">
            💾 Save to Dashboard
        </button>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<!-- Navigation Buttons -->
<div style="display:flex;justify-content:space-between;margin-top:10px;margin-bottom:40px;">
    <?php if ($step > 1): ?>
        <a href="apply.php?step=<?php echo $step-1; ?>" style="background:#6c757d;color:white;padding:12px 25px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;">← Previous</a>
    <?php else: ?>
        <a href="/emba-application/" style="background:#6c757d;color:white;padding:12px 25px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;">← Back to Home</a>
    <?php endif; ?>

    <button type="submit" style="background:linear-gradient(135deg, #0F2D4A);color:white;padding:12px 35px;border-radius:8px;border:none;font-weight:700;font-size:14px;cursor:pointer;">
        <?php echo $step === 6 ? '🎓 Submit Application' : 'Next Step →'; ?>
    </button>
</div>

</form>
</div>
<?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>