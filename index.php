<?php
require_once 'includes/header.php';
?>

<!-- Top Announcement Bar -->
<div style="background:#102840;color:#D4A843;text-align:center;padding:10px;font-size:13px;letter-spacing:1px;font-weight:500;">
    Digital Admissions Portal • Higher Education Application System
</div>

<!-- Hero Section -->
<div style="background:linear-gradient(135deg, #102840 0%, #123458 50%, #1E4E79 100%);min-height:90vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:60px 20px;position:relative;overflow:hidden;">
    
    <!-- Background pattern -->
    <div style="position:absolute;inset:0;opacity:0.05;background-image:radial-gradient(circle, white 1px, transparent 1px);background-size:30px 30px;"></div>
    
    <div style="position:relative;max-width:800px;">
        <!-- Badge -->
        <div style="display:inline-block;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:white;padding:8px 20px;border-radius:30px;font-size:12px;letter-spacing:2px;text-transform:uppercase;margin-bottom:25px;">
            Now Accepting Applications
        </div>
        
        <h1 style="font-size:56px;font-weight:800;color:white;margin-bottom:20px;line-height:1.1;">
            Online University<br>Application Portal
        </h1>
        
        <p style="font-size:18px;color:rgba(255,255,255,0.85);margin-bottom:10px;">
           Secure • Flexible • Institution Ready
        </p>
        <p style="font-size:15px;color:rgba(255,255,255,0.7);margin-bottom:40px;">
            A modern admissions management platform designed for universities, colleges, and higher education institutions.
        </p>
        
        <?php if (!isset($_SESSION['user_id'])): ?>
        <div style="display:flex;gap:15px;justify-content:center;flex-wrap:wrap;">
            <a href="auth/register.php" style="background:#D4A843;color:#102840;padding:16px 35px;border-radius:8px;font-weight:700;font-size:15px;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:all 0.2s;">
                    Apply Now →
                </a>
            <a href="auth/login.php" style="background:rgba(255,255,255,0.15);color:white;padding:16px 35px;border-radius:8px;font-weight:600;font-size:15px;text-decoration:none;border:1px solid rgba(255,255,255,0.3);">
                Check Application Status
            </a>
        </div>
        <?php else: ?>
        <div style="display:flex;gap:15px;justify-content:center;flex-wrap:wrap;">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="admin/dashboard.php" style="background:#D4A843;color:#102840;padding:16px 35px;border-radius:8px;font-weight:700;font-size:15px;text-decoration:none;">Go to Dashboard →</a>
            <?php elseif ($_SESSION['role'] === 'committee'): ?>
                <a href="committee/dashboard.php" style="background:#D4A843;color:#102840;padding:16px 35px;border-radius:8px;font-weight:700;font-size:15px;text-decoration:none;">Go to Dashboard →</a>
            <?php else: ?>
                <a href="applicant/dashboard.php" style="background:#D4A843;color:#102840;padding:16px 35px;border-radius:8px;font-weight:700;font-size:15px;text-decoration:none;">My Dashboard →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Stats Bar -->
<div style="background:#fff;border-bottom:1px solid #eee;padding:25px 20px;">
    <div style="max-width:900px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:20px;text-align:center;">
        <div>
            <div style="font-size:28px;font-weight:800;color:#123458;">2026</div>
            <div style="font-size:13px;color:#666;">Intake Year</div>
        </div>
        <div>
            <div style="font-size:28px;font-weight:800;color:#123458;">24</div>
            <div style="font-size:13px;color:#666;">Months Duration</div>
        </div>
        <div>
            <div style="font-size:28px;font-weight:800;color:#123458;">Part-Time</div>
            <div style="font-size:13px;color:#666;">Study Mode</div>
        </div>
        <div>
            <div style="font-size:28px;font-weight:800;color:#123458;">PNG</div>
            <div style="font-size:13px;color:#666;">No.1 Technical University</div>
        </div>
    </div>
</div>

<!-- Program Highlights -->
<div style="padding:70px 20px;background:#fafafa;">
    <div style="max-width:1100px;margin:0 auto;">
        <h2 style="text-align:center;font-size:36px;color:#123458;margin-bottom:10px;">Platform Features</h2>
        <p style="text-align:center;color:#666;margin-bottom:50px;font-size:15px;">A configurable online admission system designed for modern higher education institutions.</p>
        
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:25px;">
            <?php
           $highlights = [
    ['icon' => '🛡️', 'title' => 'Secure Application System', 'desc' => 'Built with secure authentication and protected applicant data management.'],
    
    ['icon' => '🏫', 'title' => 'Multi-Institution Ready', 'desc' => 'Adaptable for universities, colleges, and training institutions.'],
    
    ['icon' => '📄', 'title' => 'Digital Document Submission', 'desc' => 'Applicants can upload transcripts, IDs, certificates, and references online.'],
    
    ['icon' => '📊', 'title' => 'Application Tracking', 'desc' => 'Real-time application monitoring for applicants and administrators.'],
];
            foreach ($highlights as $h): ?>
            <div style="background:white;padding:30px;border-radius:12px;box-shadow:0 2px 15px rgba(0,0,0,0.06);border:1px solid #f0f0f0;transition:transform 0.2s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width:50px;height:50px;background:#fff0f0;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:24px;margin-bottom:15px;">
                    <?php echo $h['icon']; ?>
                </div>
                <h3 style="font-size:17px;color:#222;margin-bottom:10px;"><?php echo $h['title']; ?></h3>
                <p style="font-size:14px;color:#666;line-height:1.6;"><?php echo $h['desc']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- How to Apply -->
<div style="padding:70px 20px;background:white;">
    <div style="max-width:900px;margin:0 auto;">
        <h2 style="text-align:center;font-size:36px;color:#123458;margin-bottom:10px;">Application Process</h2>
        <p style="text-align:center;color:#666;margin-bottom:50px;">Complete your application in 4 simple steps</p>
        
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;text-align:center;">
            <?php
            $steps = [
                ['num' => '1', 'title' => 'Create Account', 'desc' => 'Register with your email and password'],
                ['num' => '2', 'title' => 'Fill Application', 'desc' => 'Complete personal, academic & work details'],
                ['num' => '3', 'title' => 'Upload Documents', 'desc' => 'Upload CV, transcripts, ID & references'],
                ['num' => '4', 'title' => 'Track Status', 'desc' => 'Monitor your application in real time'],
            ];
            foreach ($steps as $s): ?>
            <div style="padding:25px 15px;">
                <div style="width:55px;height:55px;background:#123458;color:white;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;margin-bottom:15px;">
                    <?php echo $s['num']; ?>
                </div>
                <h3 style="font-size:16px;color:#222;margin-bottom:8px;"><?php echo $s['title']; ?></h3>
                <p style="font-size:13px;color:#666;line-height:1.6;"><?php echo $s['desc']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- System Capabilities -->
<div style="padding:70px 20px;background:#fafafa;">
    <div style="max-width:900px;margin:0 auto;">
        <h2 style="text-align:center;font-size:36px;color:#123458;margin-bottom:50px;">System Capabilities</h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;">
            <div style="background:white;padding:30px;border-radius:12px;box-shadow:0 2px 15px rgba(0,0,0,0.06);">
                <h4 style="color:#123458;margin-bottom:15px;font-size:16px;">⚙️ Applicant Features</h4>
                <ul style="color:#555;line-height:2.2;padding-left:20px;font-size:14px;">
                    <li>Online account registration</li>
                    <li>Digital application submission</li>
                     <li>Document uploads and verification</li>
                    <li>Real-time application status tracking</li>
                </ul>
            </div>
            <div style="background:white;padding:30px;border-radius:12px;box-shadow:0 2px 15px rgba(0,0,0,0.06);">
              <h4 style="color:#123458;margin-bottom:15px;font-size:16px;">🖥️ Administrative Features</h4>
                <ul style="color:#555;line-height:2.2;padding-left:20px;font-size:14px;">
                    <li>Application review dashboard</li>
                    <li>Admission workflow management</li>
                    <li>Applicant record management</li>
                    <li>Institution branding customization</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- CTA Section -->
<div style="padding:80px 20px;background:linear-gradient(135deg, #f0f4f8, #e8eef5);text-align:center;">
    <h2 style="font-size:38px;color:#123458;margin-bottom:15px;">Ready to Modernize Admissions</h2>
    <p style="color:#666;margin-bottom:35px;font-size:15px;">Streamline admission workflows with a secure and scalable online application management platform.</p>
    <?php if (!isset($_SESSION['user_id'])): ?>
   <a href="auth/register.php" style="background:#1a3a5c;color:white;padding:16px 40px;border-radius:8px;font-weight:700;font-size:16px;text-decoration:none;display:inline-block;">
    Start Your Application →
</a>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>