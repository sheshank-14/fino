<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// ===== CHECK AND INSERT DEFAULT CATEGORIES ONLY IF EMPTY =====
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM categories WHERE user_id = ?");
$stmt->execute([$user_id]);
$user_cat_count = $stmt->fetch()['total'] ?? 0;

// If no categories exist for this user, insert defaults
if ($user_cat_count == 0) {
    $default_categories = [
        'Food & Dining',
        'Transportation',
        'Shopping',
        'Bills & Utilities',
        'Entertainment',
        'Health',
        'Education',
        'Other'
    ];
    
    foreach ($default_categories as $cat) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE user_id = ? AND name = ?");
        $stmt->execute([$user_id, $cat]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO categories (user_id, name) VALUES (?, ?)");
            $stmt->execute([$user_id, $cat]);
        }
    }
}

// Get categories for dropdown
$categories = getCategories($user_id);

// Get wallets for dropdown
$stmt = $pdo->prepare("SELECT id, name, currency, is_default FROM wallets WHERE user_id = ? ORDER BY is_default DESC, name");
$stmt->execute([$user_id]);
$wallets = $stmt->fetchAll();

$message = '';
$message_type = '';

// ===== HANDLE FORM SUBMISSION =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $category_id = $_POST['category_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $wallet_id = $_POST['wallet_id'] ?? null;

    if ($category_id && $amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO expenses (user_id, category_id, amount, expense_date, description, wallet_id) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $category_id, $amount, $expense_date, $description, $wallet_id])) {
            logActivity($user_id, 'Add Expense', "Added expense: ₹$amount");
            $message = 'Expense added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to add expense.';
            $message_type = 'error';
        }
    } else {
        $message = 'Please fill all required fields.';
        $message_type = 'error';
    }
}

$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_name = $user['name'] ?? 'User';
$today = date('Y-m-d');

// Get recent expenses for preview
$stmt = $pdo->prepare("SELECT e.*, c.name as category_name FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? ORDER BY e.expense_date DESC, e.created_at DESC LIMIT 3");
$stmt->execute([$user_id]);
$recent = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Expense - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* =============================================
           DARK THEME – ADD EXPENSE PAGE
           ============================================= */
        :root {
            --bg: #0f0f1a;
            --card-bg: rgba(255,255,255,0.04);
            --card-border: rgba(255,255,255,0.06);
            --text: #e8edf2;
            --text-secondary: #8892a0;
            --primary: #6c5ce7;
            --primary-light: #a29bfe;
            --success: #00b894;
            --danger: #e17055;
            --warning: #fdcb6e;
            --shadow: 0 4px 24px rgba(0,0,0,0.3);
            --glass-bg: rgba(255,255,255,0.03);
        }

        [data-theme="light"] {
            --bg: #f0f4ff;
            --card-bg: rgba(255,255,255,0.85);
            --card-border: #e2e8f0;
            --text: #1a2332;
            --text-secondary: #94a3b8;
            --shadow: 0 8px 32px rgba(0,0,0,0.08);
            --glass-bg: rgba(255,255,255,0.7);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--bg);
            font-family: 'Inter', sans-serif;
            color: var(--text);
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }

        /* ===== TOP NAV ===== */
        .top-nav {
            background: var(--card-bg);
            border-bottom: 1px solid var(--card-border);
            padding: 0 2rem;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
        }
        .top-nav .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--text);
            text-decoration: none;
        }
        .top-nav .brand i {
            color: var(--primary);
            font-size: 1.4rem;
        }
        .top-nav .nav-links {
            display: flex;
            gap: 0.3rem;
            align-items: center;
            list-style: none;
        }
        .top-nav .nav-links a {
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.85rem;
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            transition: 0.3s;
        }
        .top-nav .nav-links a:hover,
        .top-nav .nav-links a.active {
            background: var(--primary);
            color: #fff;
        }
        .top-nav .nav-actions {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .top-nav .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .theme-btn {
            background: none;
            border: none;
            font-size: 1.1rem;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.4rem;
            border-radius: 8px;
        }
        .theme-btn:hover {
            background: var(--card-bg);
            color: var(--text);
        }
        .logout-link {
            color: var(--danger);
            text-decoration: none;
            padding: 0.3rem 0.6rem;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        .logout-link:hover {
            background: rgba(225,112,85,0.1);
        }
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--text);
            cursor: pointer;
        }

        /* ===== TABS ===== */
        .tabs-bar {
            display: flex;
            gap: 0.5rem;
            padding: 0.8rem 2rem 0;
            border-bottom: 1px solid var(--card-border);
            overflow-x: auto;
            background: var(--bg);
        }
        .tabs-bar .tab {
            padding: 0.5rem 1rem;
            border-radius: 8px 8px 0 0;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: 0.3s;
            border-bottom: 2px solid transparent;
        }
        .tabs-bar .tab:hover {
            color: var(--text);
        }
        .tabs-bar .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        /* ===== PAGE WRAPPER ===== */
        .page-wrapper {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            padding: 1.5rem 2rem;
            gap: 2rem;
        }

        /* ===== SIDEBAR ===== */
        .sidebar-nav {
            flex-shrink: 0;
            width: 200px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.2rem;
            height: fit-content;
            position: sticky;
            top: 80px;
        }
        .sidebar-nav .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.6rem 0.8rem;
            border-radius: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.85rem;
            transition: 0.3s;
        }
        .sidebar-nav .nav-item:hover {
            background: rgba(108,92,231,0.08);
            color: var(--text);
        }
        .sidebar-nav .nav-item.active {
            background: var(--primary);
            color: #fff;
        }
        .sidebar-nav .nav-item i {
            width: 18px;
        }
        .sidebar-nav .nav-divider {
            border-top: 1px solid var(--card-border);
            margin: 0.8rem 0;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            min-width: 0;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            margin-bottom: 1.5rem;
        }
        .page-header h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.5rem;
        }
        .page-header p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-top: 2px;
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: fadeIn 0.4s ease;
        }
        .alert-success {
            background: rgba(0,184,148,0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }
        .alert-error {
            background: rgba(225,112,85,0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ===== FORM CARD ===== */
        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 2rem;
            transition: 0.3s;
        }
        .form-card:hover {
            border-color: var(--primary);
        }
        .form-card .form-title {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .form-card .form-title i {
            color: var(--primary);
        }
        .form-card .form-group {
            margin-bottom: 1.2rem;
        }
        .form-card label {
            display: block;
            font-weight: 500;
            font-size: 0.85rem;
            margin-bottom: 0.3rem;
            color: var(--text-secondary);
        }
        .form-card label .required {
            color: var(--danger);
        }
        .form-card input,
        .form-card select,
        .form-card textarea {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: 0.3s;
        }
        .form-card input:focus,
        .form-card select:focus,
        .form-card textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.2);
        }
        .form-card textarea {
            resize: vertical;
            min-height: 60px;
        }
        .form-card .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .form-card .btn-submit {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .form-card .btn-submit:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
        }
        .form-card .btn-cancel {
            display: inline-block;
            padding: 0.7rem 1.5rem;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            background: transparent;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            transition: 0.3s;
            text-align: center;
        }
        .form-card .btn-cancel:hover {
            border-color: var(--danger);
            color: var(--danger);
        }
        .form-card .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .form-card .form-actions .btn-submit {
            flex: 1;
        }

        /* ===== WALLET BADGE ===== */
        .wallet-badge {
            font-size: 0.6rem;
            background: var(--primary);
            color: #fff;
            padding: 0.1rem 0.5rem;
            border-radius: 10px;
            margin-left: 4px;
            font-weight: 600;
        }

        /* ===== RECENT PREVIEW ===== */
        .recent-preview {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        .recent-preview .recent-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .recent-preview .recent-header h4 {
            font-weight: 600;
            font-size: 1rem;
        }
        .recent-preview .recent-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.85rem;
        }
        .recent-preview .recent-header a:hover {
            text-decoration: underline;
        }
        .recent-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.6rem 0;
            border-bottom: 1px solid var(--card-border);
        }
        .recent-item:last-child {
            border-bottom: none;
        }
        .recent-item .r-cat {
            font-weight: 500;
            min-width: 110px;
        }
        .recent-item .r-desc {
            flex: 1;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        .recent-item .r-amount {
            font-weight: 600;
            color: var(--danger);
        }
        .empty-state {
            text-align: center;
            padding: 1.5rem 0;
            color: var(--text-secondary);
        }
        .empty-state i {
            font-size: 2rem;
            color: var(--card-border);
            display: block;
            margin-bottom: 0.5rem;
        }

        /* =============================================
           RESPONSIVE
           ============================================= */
        @media (max-width: 1024px) {
            .page-wrapper {
                flex-direction: column;
                padding: 1rem;
            }
            .sidebar-nav {
                display: flex;
                flex-wrap: wrap;
                gap: 0.3rem;
                width: 100%;
                position: static;
                padding: 0.8rem;
            }
            .sidebar-nav .nav-item {
                font-size: 0.75rem;
                padding: 0.3rem 0.6rem;
            }
        }
        @media (max-width: 768px) {
            .top-nav .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 64px;
                left: 0;
                width: 100%;
                background: var(--card-bg);
                padding: 1rem;
                border-bottom: 1px solid var(--card-border);
            }
            .top-nav .nav-links.open { display: flex; }
            .menu-toggle { display: block; }
            .tabs-bar { padding: 0.5rem 1rem; }
            .tabs-bar .tab { font-size: 0.75rem; padding: 0.4rem 0.8rem; }
            .form-card .form-row { grid-template-columns: 1fr; }
            .form-card .form-actions { flex-direction: column; }
            .form-card .btn-cancel { text-align: center; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .form-card { padding: 1.5rem; }
            .recent-item { flex-wrap: wrap; gap: 0.3rem; }
            .recent-item .r-cat { min-width: unset; }
        }
    </style>
</head>
<body>

<!-- ===== TOP NAV ===== -->
<nav class="top-nav">
    <a href="dashboard.php" class="brand">
        <i class="fas fa-wallet"></i> Fino Crete
    </a>
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </button>
    <ul class="nav-links" id="navLinks">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="view_expenses.php">Transactions</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="reports.php">Reports</a></li>
        <li><a href="income.php">Income</a></li>
        <li><a href="budget.php">Budget</a></li>
        <li><a href="profile.php">Profile</a></li>
    </ul>
    <div class="nav-actions">
        <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<!-- ===== TABS ===== -->
<div class="tabs-bar">
    <a href="add_expense.php" class="tab active"><i class="fas fa-plus-circle"></i> Add transaction</a>
    <a href="view_expenses.php" class="tab">Transactions</a>
    <a href="#" class="tab">Recurring</a>
    <a href="reports.php" class="tab">Analytics</a>
    <a href="budget.php" class="tab">Budgets</a>
    <a href="#" class="tab">Goals</a>
    <a href="#" class="tab">Investments</a>
</div>

<!-- ===== PAGE WRAPPER ===== -->
<div class="page-wrapper">

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar-nav">
        <a href="wallets.php" class="nav-item"><i class="fas fa-wallet"></i> Wallets</a>
        <a href="categories.php" class="nav-item"><i class="fas fa-tags"></i> Categories</a>
        <a href="#" class="nav-item"><i class="fas fa-users"></i> Family</a>
        <a href="#" class="nav-item"><i class="fas fa-puzzle-piece"></i> Integrations</a>
        <a href="#" class="nav-item"><i class="fas fa-address-book"></i> Contacts</a>
        <a href="profile.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
        <div class="nav-divider"></div>
        <a href="#" class="nav-item"><i class="fas fa-crown" style="color:var(--warning);"></i> Upgrade to Pro</a>
        <a href="logout.php" class="nav-item" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== PAGE HEADER ===== -->
        <div class="page-header">
            <h2><i class="fas fa-plus-circle" style="color:var(--success);"></i> Add Expense</h2>
            <p>Record a new expense transaction</p>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- ===== FORM ===== -->
        <div class="form-card">
            <div class="form-title">
                <i class="fas fa-pen"></i> Expense Details
            </div>

            <form method="POST" id="expenseForm">
                <!-- Row 1: Category & Amount -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Category <span class="required">*</span></label>
                        <select name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Amount (₹) <span class="required">*</span></label>
                        <input type="number" name="amount" placeholder="0.00" step="0.01" min="0" required>
                    </div>
                </div>

                <!-- Row 2: Wallet & Date -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Wallet <span class="required">*</span></label>
                        <select name="wallet_id" required>
                            <option value="">Select wallet</option>
                            <?php foreach ($wallets as $w): ?>
                                <option value="<?php echo $w['id']; ?>" <?php echo $w['is_default'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($w['name']); ?> (<?php echo $w['currency']; ?>)
                                    <?php if ($w['is_default']): ?>
                                        <span class="wallet-badge">Default</span>
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date <span class="required">*</span></label>
                        <input type="date" name="expense_date" value="<?php echo $today; ?>" required>
                    </div>
                </div>

                <!-- Row 3: Description -->
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="What was this for? (optional)" rows="2"></textarea>
                </div>

                <!-- Actions -->
                <div class="form-actions">
                    <a href="dashboard.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                    <button type="submit" name="add_expense" class="btn-submit">
                        <i class="fas fa-save"></i> Save Expense
                    </button>
                </div>
            </form>
        </div>

        <!-- ===== RECENT EXPENSES PREVIEW ===== -->
        <?php if (!empty($recent)): ?>
        <div class="recent-preview">
            <div class="recent-header">
                <h4><i class="fas fa-clock" style="color:var(--primary);"></i> Recent Expenses</h4>
                <a href="view_expenses.php">View All →</a>
            </div>
            <?php foreach ($recent as $exp): ?>
                <div class="recent-item">
                    <span class="r-cat"><?php echo htmlspecialchars($exp['category_name']); ?></span>
                    <span class="r-desc"><?php echo htmlspecialchars($exp['description'] ?: 'No description'); ?></span>
                    <span class="r-amount">-₹<?php echo number_format($exp['amount'], 2); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- =============================================
     SCRIPTS
     ============================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== MOBILE MENU =====
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('open');
        });
    }

    // ===== DARK MODE =====
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            document.cookie = `theme=${next}; path=/`;
            localStorage.setItem('theme', next);
            const icon = this.querySelector('i');
            icon.className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        themeToggle.querySelector('i').className = isDark ? 'fas fa-sun' : 'fas fa-moon';
    }

    // ===== AUTO-DISMISS ALERTS =====
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                if (alert.parentElement) {
                    alert.parentElement.innerHTML = '';
                }
            }, 300);
        }, 4000);
    });

    // ===== AUTO-CLOSE MOBILE MENU =====
    document.querySelectorAll('.nav-links a').forEach(function(link) {
        link.addEventListener('click', function() {
            navLinks.classList.remove('open');
        });
    });

    // ===== FORM VALIDATION =====
    document.getElementById('expenseForm').addEventListener('submit', function(e) {
        const category = this.querySelector('select[name="category_id"]').value;
        const amount = this.querySelector('input[name="amount"]').value;
        const wallet = this.querySelector('select[name="wallet_id"]').value;
        
        if (!category) {
            e.preventDefault();
            alert('Please select a category.');
            return false;
        }
        if (!amount || amount <= 0) {
            e.preventDefault();
            alert('Please enter a valid amount.');
            return false;
        }
        if (!wallet) {
            e.preventDefault();
            alert('Please select a wallet.');
            return false;
        }
        return true;
    });
});
</script>

</body>
</html>