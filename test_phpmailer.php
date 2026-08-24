<?php
// =========================================================
// PHPMailer Test – Enhanced Dashboard-Style UI
// =========================================================

// Load PHPMailer
$phpmailer_loaded = false;
if (file_exists(__DIR__ . '/src/PHPMailer.php')) {
    require_once __DIR__ . '/src/PHPMailer.php';
    require_once __DIR__ . '/src/SMTP.php';
    require_once __DIR__ . '/src/Exception.php';
    $phpmailer_loaded = true;
} else {
    die('<div style="font-family: Arial; max-width: 700px; margin: 50px auto; padding: 30px; background: #fff3cd; border-radius: 12px; border-left: 6px solid #ffc107;">
            <h2 style="color: #856404;">⚠️ PHPMailer Not Found</h2>
            <p>Please download the <code>src</code> folder from <a href="https://github.com/PHPMailer/PHPMailer/archive/refs/heads/master.zip" target="_blank">PHPMailer GitHub</a> and place it in your project root.</p>
            <p><strong>Expected path:</strong> <code>' . __DIR__ . '/src/PHPMailer.php</code></p>
         </div>');
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ===========================
// Test Configuration
// ===========================
$smtp_host     = 'smtp.gmail.com';
$smtp_port     = 587;
$smtp_username = 'sheshankdugale0@gmail.com';
$smtp_password = 'ubnwylbnhneftoqt';   // App Password
$from_email    = 'sheshankdugale0@gmail.com';
$from_name     = 'Fino Crete';
$to_email      = 'dugalepatil286@gmail.com';
$to_name       = 'Joe User';

$test_subject  = 'Test Email from Fino Crete – ' . date('Y-m-d H:i:s');

// ===========================
// Send Test Email
// ===========================
$send_result = false;
$error_msg   = '';
$debug_html  = '';

try {
    $mail = new PHPMailer(true);
    
    // Capture debug output
    ob_start();
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;
    $mail->Debugoutput = function($str, $level) {
        echo htmlspecialchars($str) . "<br>\n";
    };
    
    $mail->isSMTP();
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_username;
    $mail->Password   = $smtp_password;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $smtp_port;
    
    // Disable SSL verification (for testing only – remove in production)
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];
    
    $mail->setFrom($from_email, $from_name);
    $mail->addAddress($to_email, $to_name);
    $mail->addReplyTo($from_email, $from_name);
    $mail->isHTML(true);
    $mail->Subject = $test_subject;
    
    // Beautiful HTML email body (for the recipient)
    $mail->Body = '
    <!DOCTYPE html>
    <html>
    <head><style>
        body { font-family: "Segoe UI", Arial, sans-serif; padding: 20px; background: #f4f7fc; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); }
        .header { text-align: center; border-bottom: 2px solid #6c5ce7; padding-bottom: 20px; }
        .header h1 { color: #6c5ce7; font-size: 28px; margin: 0; }
        .content { padding: 20px 0; }
        .success-icon { font-size: 48px; text-align: center; color: #00b894; }
        .footer { text-align: center; padding-top: 20px; color: #94a3b8; font-size: 14px; border-top: 1px solid #e2e8f0; }
        .btn { display: inline-block; padding: 10px 24px; background: #6c5ce7; color: #fff; text-decoration: none; border-radius: 8px; }
    </style></head>
    <body>
        <div class="container">
            <div class="header">
                <h1>📧 Fino Crete</h1>
                <p style="color:#94a3b8;">Smart Expense Tracker</p>
            </div>
            <div class="content">
                <div class="success-icon">✅</div>
                <h2 style="text-align:center;">Test Email Successful!</h2>
                <p>This is a test email sent from <strong>Fino Crete</strong> using PHPMailer.</p>
                <p>Your SMTP configuration is working perfectly.</p>
                <p style="text-align:center; margin-top: 25px;">
                    <a href="http://localhost/fino/dashboard.php" class="btn">Go to Dashboard</a>
                </p>
            </div>
            <div class="footer">
                <p>Sent at: ' . date('Y-m-d H:i:s') . '</p>
                <p>© ' . date('Y') . ' Fino Crete. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
    
    $mail->AltBody = "Test email from Fino Crete. Sent at: " . date('Y-m-d H:i:s');
    
    $mail->send();
    $send_result = true;
    
} catch (Exception $e) {
    $send_result = false;
    $error_msg = $mail->ErrorInfo;
}

// Capture debug output
$debug_html = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHPMailer Test – Fino Crete</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #f0f4ff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .test-card {
            max-width: 820px;
            width: 100%;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 12px 48px rgba(0,0,0,0.08);
            padding: 30px 35px;
            transition: all 0.3s ease;
        }
        .test-card:hover {
            box-shadow: 0 20px 60px rgba(108, 92, 231, 0.12);
        }
        .header {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 18px;
            margin-bottom: 24px;
        }
        .header i {
            font-size: 2.2rem;
            color: #6c5ce7;
            background: rgba(108,92,231,0.1);
            padding: 12px;
            border-radius: 14px;
        }
        .header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a2332;
            margin: 0;
        }
        .header .sub {
            font-size: 0.9rem;
            color: #94a3b8;
            margin-top: 2px;
        }
        .status-box {
            padding: 20px 24px;
            border-radius: 14px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .status-box.success {
            background: #e6f9f1;
            border-left: 6px solid #00b894;
        }
        .status-box.error {
            background: #fde8e4;
            border-left: 6px solid #e17055;
        }
        .status-box i {
            font-size: 2.2rem;
        }
        .status-box .msg {
            flex: 1;
        }
        .status-box .msg h3 {
            font-size: 1.2rem;
            margin-bottom: 4px;
        }
        .status-box .msg p {
            color: #555;
            font-size: 0.95rem;
        }
        .badge {
            display: inline-block;
            background: #6c5ce7;
            color: #fff;
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .settings-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0 25px;
            font-size: 0.95rem;
        }
        .settings-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        .settings-table td:first-child {
            font-weight: 600;
            color: #1a2332;
            width: 40%;
        }
        .settings-table td:last-child {
            color: #475569;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        .settings-table tr:last-child td {
            border-bottom: none;
        }
        .debug-box {
            background: #1a2332;
            color: #e2e8f0;
            padding: 18px 20px;
            border-radius: 12px;
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            line-height: 1.6;
            overflow-x: auto;
            max-height: 300px;
            overflow-y: auto;
            margin-top: 15px;
        }
        .debug-box .label {
            color: #94a3b8;
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .debug-box .content {
            white-space: pre-wrap;
            word-break: break-all;
        }
        .actions {
            display: flex;
            gap: 14px;
            margin-top: 22px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
        }
        .btn-primary {
            background: #6c5ce7;
            color: #fff;
        }
        .btn-primary:hover {
            background: #5a4bd1;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
        }
        .btn-outline {
            background: transparent;
            color: #1a2332;
            border: 2px solid #e2e8f0;
        }
        .btn-outline:hover {
            border-color: #6c5ce7;
            color: #6c5ce7;
        }
        @media (max-width: 600px) {
            .test-card { padding: 20px; }
            .header h1 { font-size: 1.4rem; }
            .settings-table td { display: block; width: 100%; padding: 6px 0; }
            .settings-table td:first-child { font-weight: 600; }
            .settings-table tr { display: block; margin-bottom: 8px; border-bottom: 1px solid #e2e8f0; }
            .settings-table tr:last-child { border-bottom: none; }
        }
    </style>
</head>
<body>

<div class="test-card">
    <!-- Header -->
    <div class="header">
        <i class="fas fa-envelope"></i>
        <div>
            <h1>Email Test</h1>
            <div class="sub">PHPMailer SMTP Diagnostic</div>
        </div>
        <span class="badge" style="margin-left:auto;">v<?php echo PHPMailer::VERSION ?? 'N/A'; ?></span>
    </div>

    <!-- Status -->
    <?php if ($send_result): ?>
        <div class="status-box success">
            <i class="fas fa-check-circle" style="color:#00b894;"></i>
            <div class="msg">
                <h3 style="color:#00b894;">✅ Email Sent Successfully</h3>
                <p>The test email was delivered to <strong><?php echo htmlspecialchars($to_email); ?></strong>. Check your inbox (and spam folder).</p>
            </div>
        </div>
    <?php else: ?>
        <div class="status-box error">
            <i class="fas fa-times-circle" style="color:#e17055;"></i>
            <div class="msg">
                <h3 style="color:#e17055;">❌ Email Failed</h3>
                <p>Error: <?php echo htmlspecialchars($error_msg); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- SMTP Settings Summary -->
    <h3 style="font-size:1rem; margin: 18px 0 8px;"><i class="fas fa-cog" style="color:#6c5ce7;"></i> SMTP Configuration</h3>
    <table class="settings-table">
        <tr><td>Host</td><td><?php echo htmlspecialchars($smtp_host); ?></td></tr>
        <tr><td>Port</td><td><?php echo htmlspecialchars($smtp_port); ?></td></tr>
        <tr><td>Username</td><td><?php echo htmlspecialchars($smtp_username); ?></td></tr>
        <tr><td>Password</td><td><?php echo str_repeat('•', 12); ?></td></tr>
        <tr><td>From</td><td><?php echo htmlspecialchars($from_email); ?> (<?php echo htmlspecialchars($from_name); ?>)</td></tr>
        <tr><td>To</td><td><?php echo htmlspecialchars($to_email); ?> (<?php echo htmlspecialchars($to_name); ?>)</td></tr>
        <tr><td>Encryption</td><td>TLS</td></tr>
    </table>

    <!-- Debug Output (collapsible or always visible if error) -->
    <?php if ($debug_html || !$send_result): ?>
        <div class="debug-box">
            <span class="label"><i class="fas fa-terminal"></i> Debug Output</span>
            <div class="content"><?php echo $debug_html ?: '<span style="color:#94a3b8;">No debug output available.</span>'; ?></div>
        </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="actions">
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-primary"><i class="fas fa-redo"></i> Run Again</a>
        <a href="dashboard.php" class="btn btn-outline"><i class="fas fa-chart-pie"></i> Go to Dashboard</a>
    </div>

    <p style="margin-top: 18px; font-size: 0.8rem; color: #94a3b8; text-align:center;">
        <i class="fas fa-shield-alt"></i> 
        For security, use App Passwords and disable debug output in production.
    </p>
</div>

</body>
</html>