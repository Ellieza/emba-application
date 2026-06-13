<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once $_SERVER['DOCUMENT_ROOT'] . '/emba-application/vendor/autoload.php';

function sendStatusEmail($to_email, $to_name, $status) {
    $mail = new PHPMailer(true);

    $messages = [
        'submitted'    => 'Your emba application has been received and is under review.',
        'under_review' => 'Your application is now being reviewed by our admissions committee.',
        'reviewed'     => 'Your application has been reviewed. A final decision will be made shortly.',
        'approved'     => 'Congratulations! Your emba application has been approved. Welcome aboard!',
        'rejected'     => 'We regret to inform you that your application was not successful this time.'
    ];

    $subjects = [
        'submitted'    => 'Application Received — emba Programme',
        'under_review' => 'Application Under Review — emba Programme',
        'reviewed'     => 'Application Reviewed — emba Programme',
        'approved'     => 'Application Approved — emba Programme',
        'rejected'     => 'Application Decision — emba Programme'
    ];

    $message = $messages[$status] ?? 'Your application status has been updated.';
    $subject = $subjects[$status] ?? 'Application Update — emba Programme';

    try {
        // SMTP Configuration — using Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'resiskufilo@gmail.com'; // ← Change this
        $mail->Password   = 'guho hfsb nmen tddh';     // ← Change this
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('resiskufilo@gmail.com', 'emba Admissions');
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
                <div style='background:#1a3c5e;padding:20px;text-align:center;'>
                    <h2 style='color:white;margin:0;'>emba Application System</h2>
                    <p style='color:#a8c7e8;margin:5px 0 0;'>School of Business</p>
                </div>
                <div style='padding:30px;background:#f9f9f9;'>
                    <p>Dear <strong>{$to_name}</strong>,</p>
                    <p>{$message}</p>
                    <p>Please log in to your account to view your full application status.</p>
                    <div style='text-align:center;margin:25px 0;'>
                        <a href='http://localhost/emba-application/' 
                           style='background:#1a3c5e;color:white;padding:12px 30px;text-decoration:none;border-radius:5px;'>
                            View Application
                        </a>
                    </div>
                    <p style='color:#666;font-size:13px;'>If you have any questions, please contact the admissions office.</p>
                </div>
                <div style='background:#1a3c5e;padding:15px;text-align:center;'>
                    <p style='color:#a8c7e8;margin:0;font-size:12px;'>© 2026 School of Business — emba Programme</p>
                </div>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>