<?php
/**
 * Email Configuration File
 * Configure your SMTP settings here
 */

// =============================================
// SMTP CONFIGURATION - Gmail
// =============================================
define('SMTP_HOST', 'smtp.gmail.com');          // ✅ Fixed: was 'smpt.gmail.com'
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'sheshankdugale0@gmail.com');
define('SMTP_PASSWORD', 'ubnwylbnhneftoqt');   // Gmail App Password
define('SMTP_FROM_EMAIL', 'sheshankdugale0@gmail.com');
define('SMTP_FROM_NAME', 'Fino Crete');
define('SMTP_SECURE', 'tls');
?>