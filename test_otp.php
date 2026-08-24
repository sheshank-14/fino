<?php
require_once 'includes/config.php';
require_once 'includes/otp_helper.php';

// Test OTP generation and sending
$testEmail = 'your-test-email@gmail.com';  // Change this

echo "Testing OTP System...<br><br>";

$otp = generateOTP();
echo "Generated OTP: $otp<br>";

$result = sendOTPEmail($testEmail, $otp, 'registration');

if ($result) {
    echo "✅ OTP sent to $testEmail<br>";
    echo "Check your inbox (and spam folder).";
} else {
    echo "❌ Failed to send OTP. Check SMTP settings.";
}
?>