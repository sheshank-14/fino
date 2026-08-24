<?php
if (file_exists('src/PHPMailer.php')) {
    echo "✅ PHPMailer.php found!";
} else {
    echo "❌ PHPMailer.php NOT found in src/";
}