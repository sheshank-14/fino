<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
require_once 'config.php';
require_once 'auth.php';
require_once 'otp_helper.php';  // <-- Added OTP helper

$login_error = '';
$register_error = '';
$register_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ===== LOGIN WITH OTP =====
    if (isset($_POST['login'])) {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $result = startOTPLogin($email, $password);
        
        if ($result['success']) {
            // Redirect to OTP verification page
            header('Location: otp_verify.php');
            exit;
        } else {
            $login_error = $result['message'];
        }
    }
    
    // ===== REGISTRATION WITH OTP =====
    elseif (isset($_POST['register'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $country = $_POST['country'] ?? 'IN';
        $terms = isset($_POST['terms']) ? true : false;
        
        if (empty($name) || empty($email) || empty($password) || empty($phone)) {
            $register_error = 'All fields are required.';
        } elseif ($password !== $confirm) {
            $register_error = 'Passwords do not match.';
        } elseif (!$terms) {
            $register_error = 'You must agree to the Terms of Service.';
        } else {
            $result = startRegistration($name, $email, $password, $phone);
            
            if ($result['success']) {
                // Redirect to OTP verification page
                header('Location: otp_verify.php');
                exit;
            } else {
                $register_error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fino Crete - Smart Expense Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="landing-page">

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar landing-nav">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                <i class="fas fa-wallet"></i>
                <span>Fino Crete</span>
            </a>
            <ul class="nav-menu">
                <li><a href="#features">Features</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#pricing">Pricing</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <div class="nav-actions">
                <a href="#home" class="nav-link" id="goToLogin"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="#home" class="btn-primary" id="goToRegister"><i class="fas fa-user-plus"></i> Sign Up</a>
            </div>
        </div>
    </nav>

    <!-- ===== HERO SECTION ===== -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Smart Expense Management <br>Take Control of <span class="highlight">Every Rupee</span> You Spend</h1>
                <p class="hero-description">
                    Experience the convenience of simplified travel booking, faster expense reporting, 
                    and effective cost control – all in one intelligent platform.
                </p>
                <div class="hero-cta">
                    <span class="cta-text">Start your journey today</span>
                    <a href="#pricing" class="btn-primary">Explore Plans <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="hero-form">
                <div class="form-tabs">
                    <button class="tab-btn active" data-tab="login">Login</button>
                    <button class="tab-btn" data-tab="register">Sign Up</button>
                </div>
                <div class="form-container">
                    <!-- Login Form -->
                    <div id="loginForm" class="auth-form active">
                        <?php if ($login_error): ?>
                            <div class="alert alert-error"><?php echo $login_error; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email</label>
                                <input type="email" name="email" placeholder="your@email.com" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> Password</label>
                                <input type="password" name="password" placeholder="••••••••" required>
                            </div>
                            <button type="submit" name="login" class="btn-primary full-width">Login</button>
                            <p class="form-switch">Don't have an account? <a href="#" class="switch-tab" data-tab="register">Sign up</a></p>
                        </form>
                    </div>
                    <!-- Register Form -->
                    <div id="registerForm" class="auth-form">
                        <h3 class="form-title">Get started with 14 day free trial</h3>
                        <?php if ($register_error): ?>
                            <div class="alert alert-error"><?php echo $register_error; ?></div>
                        <?php endif; ?>
                        <?php if ($register_success): ?>
                            <div class="alert alert-success"><?php echo $register_success; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Your Name *</label>
                                <input type="text" name="name" placeholder="Enter Your Name" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email *</label>
                                <input type="email" name="email" placeholder="your@email.com" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> Password *</label>
                                <input type="password" name="password" placeholder="••••••••" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-check-circle"></i> Confirm Password *</label>
                                <input type="password" name="confirm_password" placeholder="••••••••" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> Phone Number *</label>
                                <input type="tel" name="phone" placeholder="+91 12345 67890" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-globe"></i> Country</label>
                                <select name="country">
                                    <option value="IN">India</option>
                                    <option value="US">United States</option>
                                    <option value="UK">United Kingdom</option>
                                    <option value="CA">Canada</option>
                                    <option value="AU">Australia</option>
                                    <option value="DE">Germany</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group checkbox-group">
                                <input type="checkbox" name="terms" id="terms" required>
                                <label for="terms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.</label>
                            </div>
                            <button type="submit" name="register" class="btn-primary full-width">Sign up for free</button>
                            <p class="form-switch">Already have an account? <a href="#" class="switch-tab" data-tab="login">Login</a></p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== FEATURES SECTION ===== -->
    <section class="features-section" id="features">
        <div class="container">
            <h2>Trusted by millions of users across 150+ countries.</h2>
            <p class="subtitle">The complete T&E solution for your business</p>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-plane"></i>
                    <h3>Travel</h3>
                    <p>Manage corporate travel with an unbeatable booking experience while controlling costs and ensuring compliance.</p>
                    <a href="#" class="feature-link">Go to travel →</a>
                </div>
                <div class="feature-card">
                    <i class="fas fa-receipt"></i>
                    <h3>Expense</h3>
                    <p>Automate end-to-end expense reporting from expense creation to reimbursement.</p>
                    <a href="#" class="feature-link">Go to expense →</a>
                </div>
                <div class="feature-card">
                    <i class="fas fa-credit-card"></i>
                    <h3>Cards</h3>
                    <p>Automate reconciliation and submission of corporate card spends in real time.</p>
                    <a href="#" class="feature-link">Go to cards →</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== ABOUT / STATS SECTION ===== -->
    <section class="stats-section" id="about">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number">150+</span>
                    <span class="stat-label">Countries</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">1M+</span>
                    <span class="stat-label">Users</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">99.9%</span>
                    <span class="stat-label">Uptime</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== PRICING SECTION ===== -->
    <section class="pricing-section" id="pricing">
        <div class="container">
            <h2>Simple, transparent pricing</h2>
            <p>Choose the plan that fits your business needs.</p>
            <div class="pricing-grid">
                <div class="pricing-card">
                    <h3>Starter</h3>
                    <p class="price">₹0</p>
                    <ul>
                        <li>Up to 10 users</li>
                        <li>Basic expense tracking</li>
                        <li>Email support</li>
                    </ul>
                    <a href="#" class="btn-primary">Get Started</a>
                </div>
                <div class="pricing-card featured">
                    <h3>Professional</h3>
                    <p class="price">₹499</p>
                    <ul>
                        <li>Up to 50 users</li>
                        <li>Advanced reporting</li>
                        <li>Priority support</li>
                        <li>Custom fields</li>
                    </ul>
                    <a href="#" class="btn-primary">Start Free Trial</a>
                </div>
                <div class="pricing-card">
                    <h3>Enterprise</h3>
                    <p class="price">Custom</p>
                    <ul>
                        <li>Unlimited users</li>
                        <li>Dedicated account manager</li>
                        <li>API access</li>
                        <li>On-premise options</li>
                    </ul>
                    <a href="#" class="btn-outline">Contact Sales</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== CONTACT SECTION ===== -->
    <section class="contact-section" id="contact">
        <div class="container">
            <h2>Get in touch</h2>
            <p>Have questions? We'd love to hear from you.</p>
            <form class="contact-form">
                <input type="text" placeholder="Your Name" required>
                <input type="email" placeholder="Your Email" required>
                <textarea placeholder="Your Message" rows="4" required></textarea>
                <button type="submit" class="btn-primary">Send Message</button>
            </form>
        </div>
    </section>

    <!-- JavaScript for tab switching -->
    <script>
        const tabBtns = document.querySelectorAll('.form-tabs .tab-btn');
        const forms = {
            login: document.getElementById('loginForm'),
            register: document.getElementById('registerForm')
        };

        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                tabBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                const tab = this.dataset.tab;
                Object.keys(forms).forEach(key => {
                    forms[key].classList.toggle('active', key === tab);
                });
            });
        });

        document.querySelectorAll('.switch-tab').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tab = this.dataset.tab;
                tabBtns.forEach(b => b.classList.remove('active'));
                document.querySelector(`.tab-btn[data-tab="${tab}"]`).classList.add('active');
                Object.keys(forms).forEach(key => {
                    forms[key].classList.toggle('active', key === tab);
                });
            });
        });

        document.getElementById('goToLogin').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.hero-form').scrollIntoView({ behavior: 'smooth' });
            tabBtns.forEach(b => b.classList.remove('active'));
            document.querySelector('.tab-btn[data-tab="login"]').classList.add('active');
            forms.login.classList.add('active');
            forms.register.classList.remove('active');
        });

        document.getElementById('goToRegister').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('.hero-form').scrollIntoView({ behavior: 'smooth' });
            tabBtns.forEach(b => b.classList.remove('active'));
            document.querySelector('.tab-btn[data-tab="register"]').classList.add('active');
            forms.register.classList.add('active');
            forms.login.classList.remove('active');
        });

        <?php if ($login_error): ?>
            document.querySelector('.tab-btn[data-tab="login"]').click();
        <?php endif; ?>
        <?php if ($register_error || $register_success): ?>
            document.querySelector('.tab-btn[data-tab="register"]').click();
        <?php endif; ?>
    </script>

    <?php require_once 'footer.php'; ?>
</body>
</html>