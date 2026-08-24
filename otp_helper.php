<?php
/**
 * OTP Helper Functions
 * Handles OTP generation, saving, verification, and resending
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/email_helper.php';

// =============================================
// OTP GENERATION
// =============================================

function generateOTP($length = 6) {
    return str_pad(random_int(100000, 999999), $length, '0', STR_PAD_LEFT);
}

// =============================================
// OTP DATABASE OPERATIONS
// =============================================

function saveOTP($email, $otp, $purpose = 'registration') {
    global $pdo;
    // Delete any existing OTP for this email and purpose
    $stmt = $pdo->prepare("DELETE FROM otp_verifications WHERE email = ? AND purpose = ?");
    $stmt->execute([$email, $purpose]);
    // Set expiry time (5 minutes from now)
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    // Insert new OTP
    $stmt = $pdo->prepare("INSERT INTO otp_verifications (email, otp, purpose, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$email, $otp, $purpose, $expires_at]);
    return true;
}

function verifyOTP($email, $otp, $purpose = 'registration') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, expires_at, is_verified FROM otp_verifications 
                           WHERE email = ? AND otp = ? AND purpose = ? AND is_verified = FALSE");
    $stmt->execute([$email, $otp, $purpose]);
    $record = $stmt->fetch();
    if (!$record) {
        return ['success' => false, 'message' => '❌ Invalid OTP.'];
    }
    if (strtotime($record['expires_at']) < time()) {
        return ['success' => false, 'message' => '⏰ OTP has expired.'];
    }
    // Mark OTP as verified
    $stmt = $pdo->prepare("UPDATE otp_verifications SET is_verified = TRUE WHERE id = ?");
    $stmt->execute([$record['id']]);
    return ['success' => true, 'message' => '✅ OTP verified.'];
}

// =============================================
// OTP REGISTRATION
// =============================================

function startRegistration($name, $email, $password, $phone = '') {
    global $pdo;
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => '❌ Email already registered.'];
    }
    // Store registration data in session
    $_SESSION['registration_data'] = [
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'phone' => $phone
    ];
    // Generate and send OTP
    $otp = generateOTP();
    saveOTP($email, $otp, 'registration');
    if (sendOTPEmail($email, $otp, 'registration')) {
        return ['success' => true, 'message' => '✅ OTP sent to your email.'];
    } else {
        return ['success' => false, 'message' => '❌ Failed to send OTP.'];
    }
}

function completeRegistration($email, $otp) {
    global $pdo;
    $verification = verifyOTP($email, $otp, 'registration');
    if (!$verification['success']) {
        return $verification;
    }
    
    if (!isset($_SESSION['registration_data']) || $_SESSION['registration_data']['email'] !== $email) {
        return ['success' => false, 'message' => '⏰ Session expired. Please try again.'];
    }
    
    $data = $_SESSION['registration_data'];
    
    try {
        // ✅ Correct column order: name, email, phone, password
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $data['name'], 
            $data['email'], 
            $data['phone'] ?? '', 
            $data['password']
        ]);
        
        unset($_SESSION['registration_data']);
        
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['user_name'] = $data['name'];
        $_SESSION['role'] = 'user';
        
        if (function_exists('sendWelcomeEmail')) {
            sendWelcomeEmail($data['name'], $data['email']);
        }
        
        return ['success' => true, 'message' => '✅ Registration completed!'];
        
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'message' => '❌ Registration failed: ' . $e->getMessage()];
    }
}
// =============================================
// OTP LOGIN
// =============================================

function startOTPLogin($email, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        return ['success' => false, 'message' => '❌ Email not found.'];
    }
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => '❌ Invalid password.'];
    }
    $_SESSION['otp_login_data'] = [
        'user_id' => $user['id'],
        'name' => $user['name'],
        'email' => $email,
        'role' => $user['role']
    ];
    $otp = generateOTP();
    saveOTP($email, $otp, 'login');
    if (sendOTPEmail($email, $otp, 'login')) {
        return ['success' => true, 'message' => '✅ OTP sent to your email.'];
    } else {
        return ['success' => false, 'message' => '❌ Failed to send OTP.'];
    }
}

function completeOTPLogin($email, $otp) {
    $verification = verifyOTP($email, $otp, 'login');
    if (!$verification['success']) {
        return $verification;
    }
    
    if (!isset($_SESSION['otp_login_data']) || $_SESSION['otp_login_data']['email'] !== $email) {
        return ['success' => false, 'message' => '⏰ Session expired. Please try again.'];
    }
    
    $data = $_SESSION['otp_login_data'];
    
    $_SESSION['user_id'] = $data['user_id'];
    $_SESSION['user_name'] = $data['name'];
    $_SESSION['role'] = $data['role'] ?? 'user';
    
    unset($_SESSION['otp_login_data']);
    
    return ['success' => true, 'message' => '✅ Login successful!'];
}

// =============================================
// UTILITY FUNCTIONS
// =============================================

function resendOTP($email, $purpose = 'registration') {
    $otp = generateOTP();
    saveOTP($email, $otp, $purpose);
    return sendOTPEmail($email, $otp, $purpose);
}

function cleanExpiredOTPs() {
    global $pdo;
    // ✅ Correct table name: otp_verifications
    $stmt = $pdo->prepare("DELETE FROM otp_verifications WHERE expires_at < NOW() OR is_verified = TRUE");
    $stmt->execute();
    return $stmt->rowCount();
}
?>