<?php
require_once 'includes/email_config.php';
require_once 'includes/email_helper.php';

$testEmail = 'your-email@gmail.com';  // Change this

// Test OTP email
$otp = '123456';
$result = sendOTPEmail($testEmail, $otp, 'registration');

if ($result) {
    echo "✅ OTP email sent to $testEmail";
} else {
    echo "❌ Failed to send email";
}
?>