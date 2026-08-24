<?php
/**
 * Email Helper Functions
 * All email-related functions for Fino Crete
 */

// =============================================
// LOAD PHPMailer – CORRECTED PATHS
// =============================================

// =============================================
// LOAD PHPMailer – CORRECTED PATH
// =============================================

// Try 1: src/ folder in the same directory (root folder)
if (file_exists(__DIR__ . '/src/PHPMailer.php')) {
    require_once __DIR__ . '/src/PHPMailer.php';
    require_once __DIR__ . '/src/SMTP.php';
    require_once __DIR__ . '/src/Exception.php';
}
// Try 2: src/ folder one level up (if email_helper.php is inside includes/)
elseif (file_exists(__DIR__ . '/../src/PHPMailer.php')) {
    require_once __DIR__ . '/../src/PHPMailer.php';
    require_once __DIR__ . '/../src/SMTP.php';
    require_once __DIR__ . '/../src/Exception.php';
}
// Try 3: Composer autoload (if installed)
elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
// If none exists, show error
else {
    die('❌ PHPMailer not found. Please install it via Composer or manually.');
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load configuration
require_once __DIR__ . '/email_config.php';

// =============================================
// CORE EMAIL FUNCTION
// =============================================

function sendEmail($to, $subject, $body, $isHTML = true) {
    try {
        $mail = new PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);

        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        
        if (!$isHTML) {
            $mail->AltBody = strip_tags($body);
        }

        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Email failed: " . $mail->ErrorInfo);
        return false;
    }
}

// =============================================
// OTP EMAIL
// =============================================

function sendOTPEmail($email, $otp, $purpose = 'registration') {
    $purpose_labels = [
        'registration' => 'Registration',
        'login' => 'Login',
        'password_reset' => 'Password Reset'
    ];
    
    $label = $purpose_labels[$purpose] ?? 'Verification';
    
    $subject = "🔐 $label OTP - Fino Crete";
    
    $body = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background: #f4f7fc; padding: 20px; }
            .container { max-width: 500px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); }
            .header { text-align: center; border-bottom: 2px solid #6c5ce7; padding-bottom: 20px; }
            .header h1 { color: #6c5ce7; font-size: 24px; margin: 0; }
            .otp-box { background: #f0f4ff; padding: 20px; text-align: center; border-radius: 12px; margin: 20px 0; }
            .otp-code { font-size: 36px; font-weight: 700; color: #6c5ce7; letter-spacing: 8px; }
            .footer { text-align: center; padding-top: 20px; color: #94a3b8; font-size: 14px; border-top: 1px solid #e2e8f0; }
            .warning { color: #e17055; font-size: 13px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🔐 Fino Crete</h1>
                <p style="color:#94a3b8;">' . $label . ' Verification</p>
            </div>
            <p>Hello,</p>
            <p>Use the following OTP to complete your ' . strtolower($label) . ' process:</p>
            <div class="otp-box">
                <div class="otp-code">' . $otp . '</div>
                <p style="margin: 0; color: #94a3b8; font-size: 14px;">This OTP is valid for 5 minutes</p>
            </div>
            <p>If you didn\'t request this, please ignore this email.</p>
            <div class="footer">
                <p>© ' . date('Y') . ' Fino Crete. All rights reserved.</p>
                <p class="warning">⚠️ Never share this OTP with anyone</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    return sendEmail($email, $subject, $body);
}

// =============================================
// WELCOME EMAIL
// =============================================

function sendWelcomeEmail($userName, $userEmail) {
    $subject = "🎉 Welcome to Fino Crete, " . htmlspecialchars($userName) . "!";
    
    $body = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #6c5ce7, #a29bfe); padding: 20px; text-align: center; color: #fff; border-radius: 10px 10px 0 0; }
            .header h1 { margin: 0; font-size: 28px; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .btn { display: inline-block; padding: 12px 24px; background: #6c5ce7; color: #fff; text-decoration: none; border-radius: 8px; margin-top: 15px; }
            .footer { text-align: center; padding: 20px; color: #888; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🏦 Fino Crete</h1>
                <p style="margin: 5px 0 0; opacity: 0.9;">Smart Expense Tracker</p>
            </div>
            <div class="content">
                <h2>Welcome, ' . htmlspecialchars($userName) . '! 👋</h2>
                <p>We\'re thrilled to have you on board!</p>
                <p>With Fino Crete, you can:</p>
                <ul>
                    <li>📊 Track your expenses in real-time</li>
                    <li>💰 Manage your budget effortlessly</li>
                    <li>📈 Get detailed reports and insights</li>
                </ul>
                <a href="http://localhost/fino/dashboard.php" class="btn">Go to Dashboard →</a>
                <p style="margin-top: 20px; color: #666; font-size: 14px;">
                    If you have any questions, reply to this email.
                </p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Fino Crete. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    return sendEmail($userEmail, $subject, $body);
}

// =============================================
// PASSWORD RESET EMAIL
// =============================================

function sendResetEmail($userEmail, $resetToken, $userName = 'User') {
    $resetLink = "http://localhost/fino/reset_password.php?token=" . urlencode($resetToken);
    
    $subject = "🔐 Reset Your Password - Fino Crete";
    
    $body = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #6c5ce7, #a29bfe); padding: 20px; text-align: center; color: #fff; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .btn { display: inline-block; padding: 12px 24px; background: #6c5ce7; color: #fff; text-decoration: none; border-radius: 8px; margin-top: 15px; }
            .warning { background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #888; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🔐 Password Reset</h1>
            </div>
            <div class="content">
                <h2>Hello, ' . htmlspecialchars($userName) . '! 👋</h2>
                <p>We received a request to reset your password.</p>
                <p style="text-align: center;">
                    <a href="' . $resetLink . '" class="btn">Reset Password →</a>
                </p>
                <div class="warning">
                    <p><strong>⚠️ This link will expire in 1 hour.</strong></p>
                    <p style="margin: 0; font-size: 14px;">If you didn\'t request this, ignore this email.</p>
                </div>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Fino Crete</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    return sendEmail($userEmail, $subject, $body);
}

// =============================================
// MONTHLY REPORT EMAIL
// =============================================

function sendMonthlyReport($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) return false;
    
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = MONTH(CURRENT_DATE()) AND YEAR(expense_date) = YEAR(CURRENT_DATE())");
    $stmt->execute([$userId]);
    $month_total = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = MONTH(CURRENT_DATE()) AND YEAR(expense_date) = YEAR(CURRENT_DATE())");
    $stmt->execute([$userId]);
    $trans_count = $stmt->fetch()['total'] ?? 0;
    
    $subject = "📊 Your Monthly Expense Report - " . date('F Y');
    
    $body = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #6c5ce7, #a29bfe); padding: 20px; text-align: center; color: #fff; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .stat-box { background: #fff; padding: 15px; border-radius: 8px; margin: 10px 0; border-left: 4px solid #6c5ce7; }
            .stat-value { font-size: 22px; font-weight: 600; color: #333; }
            .btn { display: inline-block; padding: 10px 20px; background: #6c5ce7; color: #fff; text-decoration: none; border-radius: 8px; }
            .footer { text-align: center; padding: 20px; color: #888; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>📊 Monthly Report</h1>
                <p>' . date('F Y') . '</p>
            </div>
            <div class="content">
                <h2>Hello, ' . htmlspecialchars($user['name']) . '!</h2>
                <div class="stat-box">
                    <div>💰 Total Spent</div>
                    <div class="stat-value">₹' . number_format($month_total, 2) . '</div>
                </div>
                <div class="stat-box">
                    <div>📝 Total Transactions</div>
                    <div class="stat-value">' . $trans_count . '</div>
                </div>
                <p style="text-align: center; margin-top: 25px;">
                    <a href="http://localhost/fino/reports.php" class="btn">View Full Report →</a>
                </p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Fino Crete</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    return sendEmail($user['email'], $subject, $body);
}
?>