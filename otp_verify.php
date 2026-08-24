<?php
session_start();

require_once 'config.php';
require_once 'auth.php';
require_once 'otp_helper.php';

// =====================================================
// ALREADY LOGGED IN
// =====================================================

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// =====================================================
// CHECK OTP SESSION
// =====================================================

$is_registration = isset($_SESSION['registration_data']);
$is_login = isset($_SESSION['otp_login_data']);

if (!$is_registration && !$is_login) {
    header('Location: index.php');
    exit;
}

// =====================================================
// EMAIL + PURPOSE
// =====================================================

$email = '';
$purpose = '';

if ($is_registration) {
    $email = $_SESSION['registration_data']['email'];
    $purpose = 'registration';
} else {
    $email = $_SESSION['otp_login_data']['email'];
    $purpose = 'login';
}

$error = '';
$success = '';

// =====================================================
// HANDLE POST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFY OTP
    if (isset($_POST['verify'])) {
        $otp = $_POST['otp'] ?? '';
        $otp = preg_replace('/[^0-9]/', '', $otp);

        if (empty($otp)) {
            $error = 'Please enter the OTP.';
        } elseif (strlen($otp) !== 6) {
            $error = 'Please enter the complete 6-digit OTP.';
        } else {
            if ($purpose === 'registration') {
                $result = completeRegistration($email, $otp);
            } else {
                $result = completeOTPLogin($email, $otp);
            }

            if ($result['success']) {
                // ----- REDIRECT -----
                header('Location: dashboard.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }

    // RESEND OTP
    if (isset($_POST['resend'])) {
        if (resendOTP($email, $purpose)) {
            $success = '✅ OTP resent successfully. Check your email.';
        } else {
            $error = '❌ Failed to resend OTP.';
        }
    }

    // CANCEL
    if (isset($_POST['cancel'])) {
        unset($_SESSION['registration_data']);
        unset($_SESSION['otp_login_data']);
        header('Location: index.php');
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification - Fino Crete</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* =================================================
           PAGE
        ================================================= */
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top, #eef0ff 0%, #f7f9ff 45%, #eef2f7 100%);
        }

        /* =================================================
           CONTAINER
        ================================================= */
        .otp-container {
            width: 100%;
            max-width: 470px;
            box-sizing: border-box;
            padding: 40px 35px 30px;
            text-align: center;
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            border: 1px solid rgba(255,255,255,.8);
            box-shadow: 0 24px 70px rgba(47,55,89,.14);
        }

        /* =================================================
           ICON
        ================================================= */
        .otp-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: #fff;
            box-shadow: 0 12px 30px rgba(108,92,231,.25);
        }

        /* =================================================
           TITLE
        ================================================= */
        .otp-container h2 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 700;
            color: #1a2332;
        }
        .otp-container .sub {
            color: #94a3b8;
            margin: 8px 0 15px;
        }

        /* =================================================
           EMAIL
        ================================================= */
        .email-display {
            background: #f0f4ff;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            margin: 10px 0 25px;
            color: #1a2332;
            word-break: break-word;
        }

        /* =================================================
           ALERT
        ================================================= */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin: 15px 0;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error {
            background: #fde8e4;
            color: #e17055;
            border-left: 4px solid #e17055;
        }
        .alert-success {
            background: #e6f9f1;
            color: #00b894;
            border-left: 4px solid #00b894;
        }

        /* =================================================
           OTP GROUP
        ================================================= */
        .otp-input-group {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 9px;
            margin: 25px 0;
        }

        /* =================================================
           OTP BOX
        ================================================= */
        .otp-box {
            width: 48px;
            height: 58px;
            box-sizing: border-box;
            text-align: center;
            font-size: 24px;
            font-weight: 800;
            color: #1a2332;
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            outline: none;
            padding: 0;
            caret-color: #6c5ce7;
            transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
        }
        .otp-box:hover {
            border-color: #b8b1ff;
        }
        .otp-box:focus {
            border-color: #6c5ce7;
            box-shadow: 0 0 0 4px rgba(108,92,231,.12);
            transform: translateY(-2px);
        }
        .otp-box.filled {
            border-color: #6c5ce7;
            background: #f8f7ff;
        }

        /* =================================================
           VERIFY BUTTON
        ================================================= */
        .btn-verify {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6c5ce7, #5a4bd1);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }
        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108,92,231,.3);
        }
        .btn-verify:disabled {
            opacity: .55;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* =================================================
           TIMER
        ================================================= */
        .timer {
            color: #94a3b8;
            font-size: .9rem;
            margin: 12px 0 5px;
            min-height: 20px;
        }
        .timer.expired {
            color: #e17055;
            font-weight: 600;
        }

        /* =================================================
           ACTIONS
        ================================================= */
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            justify-content: center;
        }
        .btn-resend {
            background: none;
            border: none;
            color: #6c5ce7;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-resend:hover {
            text-decoration: underline;
        }
        .btn-cancel {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
        }
        .btn-cancel:hover {
            color: #e17055;
        }

        /* =================================================
           MOBILE
        ================================================= */
        @media (max-width: 480px) {
            .otp-container {
                padding: 30px 18px 25px;
            }
            .otp-input-group {
                gap: 6px;
            }
            .otp-box {
                width: 43px;
                height: 52px;
                font-size: 21px;
            }
        }
        @media (max-width: 350px) {
            .otp-input-group {
                gap: 4px;
            }
            .otp-box {
                width: 38px;
                height: 48px;
                font-size: 19px;
            }
        }
    </style>
</head>
<body>

<div class="otp-container">

    <!-- ICON -->
    <div class="otp-icon">
        <i class="fas fa-shield-alt"></i>
    </div>

    <!-- TITLE -->
    <h2>Verify Your Identity</h2>
    <p class="sub">Enter the 6-digit OTP sent to</p>

    <!-- EMAIL -->
    <div class="email-display">
        <i class="fas fa-envelope" style="color:#6c5ce7;"></i>
        <?php echo htmlspecialchars($email); ?>
    </div>

    <!-- ERROR / SUCCESS -->
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>

    <!-- =================================================
         FORM
    ================================================= -->
    <form method="POST" id="otpForm" autocomplete="off">

        <!-- =================================================
             SIX OTP BOXES
        ================================================= -->
        <div class="otp-input-group" id="otpGroup">
            <input class="otp-box" id="otp1" type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="OTP digit 1">
            <input class="otp-box" id="otp2" type="text" inputmode="numeric" maxlength="1" aria-label="OTP digit 2">
            <input class="otp-box" id="otp3" type="text" inputmode="numeric" maxlength="1" aria-label="OTP digit 3">
            <input class="otp-box" id="otp4" type="text" inputmode="numeric" maxlength="1" aria-label="OTP digit 4">
            <input class="otp-box" id="otp5" type="text" inputmode="numeric" maxlength="1" aria-label="OTP digit 5">
            <input class="otp-box" id="otp6" type="text" inputmode="numeric" maxlength="1" aria-label="OTP digit 6">
        </div>

        <!-- HIDDEN FIELD: PHP receives OTP from this -->
        <input type="hidden" name="otp" id="otp" value="">

        <!-- VERIFY BUTTON -->
        <button type="submit" name="verify" value="1" class="btn-verify" id="verifyBtn">
            <i class="fas fa-check"></i> Verify OTP
        </button>

        <!-- TIMER -->
        <div class="timer" id="timer">⏱️ OTP expires in 5:00</div>

        <!-- ACTIONS -->
        <div class="actions">
            <button type="submit" name="resend" value="1" class="btn-resend" id="resendBtn">
                <i class="fas fa-redo"></i> Resend OTP
            </button>
            <button type="submit" name="cancel" value="1" class="btn-cancel">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>

    </form>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // =================================================
    // OTP ELEMENTS
    // =================================================
    const boxes = Array.from(document.querySelectorAll(".otp-box"));
    const hiddenOtp = document.getElementById("otp");
    const form = document.getElementById("otpForm");
    const verifyBtn = document.getElementById("verifyBtn");
    const timerEl = document.getElementById("timer");
    const resendBtn = document.getElementById("resendBtn");

    let submitting = false;

    // =================================================
    // UPDATE HIDDEN OTP
    // =================================================
    function updateOTP() {
        const value = boxes.map(box => box.value).join("");
        hiddenOtp.value = value;

        boxes.forEach(box => {
            box.classList.toggle("filled", box.value !== "");
        });

        return value;
    }

    // =================================================
    // FOCUS BOX
    // =================================================
    function focusBox(index) {
        if (index >= 0 && index < boxes.length) {
            boxes[index].focus();
            boxes[index].select();
        }
    }

    // =================================================
    // HANDLE INPUT (auto-advance, paste, etc.)
    // =================================================
    boxes.forEach(function (box, index) {
        // ----- INPUT EVENT -----
        box.addEventListener("input", function () {
            // Sanitize: only digits, keep first character
            let val = this.value.replace(/[^0-9]/g, "");
            this.value = val.substring(0, 1);

            updateOTP();

            // If filled, move to next box
            if (this.value !== "" && index < boxes.length - 1) {
                focusBox(index + 1);
            }

            // If all 6 digits are filled, auto-submit
            if (updateOTP().length === 6) {
                // Small delay ensures last digit is stored
                setTimeout(function () {
                    if (!submitting) {
                        submitting = true;
                        form.requestSubmit(verifyBtn);
                    }
                }, 50);
            }
        });

        // ----- KEYDOWN EVENT (for backspace) -----
        box.addEventListener("keydown", function (e) {
            if (e.key === "Backspace" && this.value === "" && index > 0) {
                focusBox(index - 1);
                e.preventDefault();
            }
        });

        // ----- PASTE EVENT -----
        box.addEventListener("paste", function (e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData("text");
            const digits = pasted.replace(/[^0-9]/g, "").slice(0, 6);

            // Fill boxes with pasted digits
            for (let i = 0; i < digits.length && i < boxes.length; i++) {
                boxes[i].value = digits[i];
            }
            updateOTP();

            // Focus the next empty box or last filled
            const nextIndex = Math.min(digits.length, boxes.length - 1);
            focusBox(nextIndex);

            // If all 6 filled, auto-submit
            if (updateOTP().length === 6) {
                setTimeout(function () {
                    if (!submitting) {
                        submitting = true;
                        form.requestSubmit(verifyBtn);
                    }
                }, 50);
            }
        });
    });

    // =================================================
    // TIMER (5 minutes)
    // =================================================
    let timeLeft = 300;
    const timerInterval = setInterval(function () {
        timeLeft--;
        const mins = Math.floor(timeLeft / 60);
        const secs = timeLeft % 60;
        timerEl.textContent = `⏱️ OTP expires in ${mins}:${secs.toString().padStart(2, "0")}`;
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            timerEl.textContent = "⏱️ OTP expired. Please resend.";
            timerEl.classList.add("expired");
            verifyBtn.disabled = true;
        }
    }, 1000);

    // =================================================
    // FOCUS FIRST BOX ON LOAD
    // =================================================
    boxes[0].focus();

});
</script>

</body>
</html>