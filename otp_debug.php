<?php
session_start();
require_once 'config.php';
require_once 'auth.php';
require_once 'otp_helper.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    echo "✅ You are already logged in. Redirecting...";
    header('Location: dashboard.php');
    exit;
}

// Check session data
$reg_data = isset($_SESSION['registration_data']) ? $_SESSION['registration_data'] : null;
$login_data = isset($_SESSION['otp_login_data']) ? $_SESSION['otp_login_data'] : null;

if (!$reg_data && !$login_data) {
    echo "❌ No registration or login data found in session.<br>";
    echo "Please go through registration/login first.";
    exit;
}

$email = $reg_data['email'] ?? $login_data['email'] ?? '';
$purpose = $reg_data ? 'registration' : 'login';

echo "<h2>🔍 OTP Diagnostic</h2>";
echo "<p>Email: <strong>$email</strong></p>";
echo "<p>Purpose: <strong>$purpose</strong></p>";
echo "<hr>";

// Check OTP in database
$stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE email = ? AND purpose = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email, $purpose]);
$otp_record = $stmt->fetch();

if ($otp_record) {
    echo "<h3>✅ OTP Record Found:</h3>";
    echo "<pre>";
    print_r($otp_record);
    echo "</pre>";
    $expires = strtotime($otp_record['expires_at']);
    $now = time();
    echo "Expires at: " . date('Y-m-d H:i:s', $expires) . "<br>";
    echo "Current time: " . date('Y-m-d H:i:s', $now) . "<br>";
    echo "OTP valid: " . ($expires > $now ? 'YES' : 'NO (expired)') . "<br>";
    echo "OTP verified: " . ($otp_record['is_verified'] ? 'YES (already used)' : 'NO') . "<br>";
} else {
    echo "<h3>❌ No OTP Record Found for this email and purpose.</h3>";
    echo "Check if OTP was saved correctly in saveOTP().<br>";
}

echo "<hr>";

// Test OTP verification manually
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_otp'])) {
    $test_otp = $_POST['otp'] ?? '';
    if ($test_otp) {
        echo "<h3>Testing OTP verification...</h3>";
        $result = verifyOTP($email, $test_otp, $purpose);
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Also try completing the login/registration
        if ($purpose === 'registration') {
            $result2 = completeRegistration($email, $test_otp);
        } else {
            $result2 = completeOTPLogin($email, $test_otp);
        }
        echo "<h3>Complete flow result:</h3>";
        echo "<pre>";
        print_r($result2);
        echo "</pre>";
        
        if ($result2['success']) {
            echo "<p style='color:green;'>✅ Verification successful! Redirecting...</p>";
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>OTP Debug</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 40px auto; padding: 20px; background: #f4f7fc; }
        .container { background: #fff; padding: 30px; border-radius: 12px; }
        input, button { padding: 10px; margin: 5px; }
        pre { background: #eee; padding: 10px; border-radius: 4px; overflow: auto; }
    </style>
</head>
<body>
<div class="container">
    <h2>🛠️ Manual OTP Test</h2>
    <p>Enter the OTP you received to test verification:</p>
    <form method="POST">
        <input type="text" name="otp" placeholder="Enter OTP" required>
        <button type="submit" name="test_otp">Test OTP</button>
    </form>
    
    <hr>
    <h3>Session Data:</h3>
    <pre><?php print_r($_SESSION); ?></pre>
</div>
</body>
</html>