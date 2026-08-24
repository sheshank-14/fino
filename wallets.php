<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get user name
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_name = $user['name'] ?? 'User';

// =============================================
// HANDLE WALLET ACTIONS (AJAX & POST)
// =============================================

// Add Wallet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_wallet'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'cash';
    $currency = $_POST['currency'] ?? 'INR';
    $balance = $_POST['balance'] ?? 0;
    
    if (empty($name)) {
        $error = 'Wallet name is required.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO wallets (user_id, name, type, currency, balance) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $name, $type, $currency, $balance])) {
            logActivity($user_id, 'Add Wallet', "Added wallet: $name");
            $success = 'Wallet created successfully!';
            // Redirect to refresh
            header('Location: wallets.php?msg=added');
            exit;
        } else {
            $error = 'Failed to create wallet.';
        }
    }
}

// Delete Wallet (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? 0;
    // Check if wallet is default
    $stmt = $pdo->prepare("SELECT is_default FROM wallets WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $wallet = $stmt->fetch();
    if ($wallet && $wallet['is_default']) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete default wallet.']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM wallets WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, $user_id])) {
        logActivity($user_id, 'Delete Wallet', "Deleted wallet ID: $id");
        echo json_encode(['success' => true, 'message' => 'Wallet deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed.']);
    }
    exit;
}

// Update Wallet Balance (when adding expense/income, we update via trigger or manual)
// For simplicity, we'll handle balance updates when expenses/income are added later.

// =============================================
// FETCH WALLETS & STATS
// =============================================

// Get all wallets for this user
$stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ? ORDER BY is_default DESC, name");
$stmt->execute([$user_id]);
$wallets = $stmt->fetchAll();

// Calculate wallet balances (including expenses and income)
foreach ($wallets as &$wallet) {
    // Total expenses for this wallet
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = ? AND wallet_id = ?");
    $stmt->execute([$user_id, $wallet['id']]);
    $exp_total = $stmt->fetch()['total'] ?? 0;
    
    // Total income for this wallet
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE user_id = ? AND wallet_id = ?");
    $stmt->execute([$user_id, $wallet['id']]);
    $inc_total = $stmt->fetch()['total'] ?? 0;
    
    $wallet['balance'] = $wallet['balance'] + $inc_total - $exp_total;
    $wallet['transaction_count'] = 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM expenses WHERE user_id = ? AND wallet_id = ?");
    $stmt->execute([$user_id, $wallet['id']]);
    $wallet['transaction_count'] += $stmt->fetch()['cnt'] ?? 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM income WHERE user_id = ? AND wallet_id = ?");
    $stmt->execute([$user_id, $wallet['id']]);
    $wallet['transaction_count'] += $stmt->fetch()['cnt'] ?? 0;
}
unset($wallet);

// Get total balance across all wallets
$total_balance = array_sum(array_column($wallets, 'balance'));

// Wallet activity chart data (last 6 months)
$chart_data = [];
foreach ($wallets as $w) {
    $stmt = $pdo->prepare("SELECT 
        DATE_FORMAT(expense_date, '%Y-%m') as month,
        SUM(amount) as total
        FROM expenses 
        WHERE user_id = ? AND wallet_id = ? 
        AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
        GROUP BY month ORDER BY month");
    $stmt->execute([$user_id, $w['id']]);
    $exp = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT 
        DATE_FORMAT(date, '%Y-%m') as month,
        SUM(amount) as total
        FROM income 
        WHERE user_id = ? AND wallet_id = ? 
        AND date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
        GROUP BY month ORDER BY month");
    $stmt->execute([$user_id, $w['id']]);
    $inc = $stmt->fetchAll();
    
    $months = [];
    for ($i = 5; $i >= 0; $i--) {
        $months[] = date('Y-m', strtotime("-$i months"));
    }
    
    $exp_map = [];
    foreach ($exp as $e) { $exp_map[$e['month']] = $e['total']; }
    $inc_map = [];
    foreach ($inc as $i) { $inc_map[$i['month']] = $i['total']; }
    
    $chart_data[$w['name']] = [
        'months' => $months,
        'expenses' => array_map(function($m) use ($exp_map) { return $exp_map[$m] ?? 0; }, $months),
        'income' => array_map(function($m) use ($inc_map) { return $inc_map[$m] ?? 0; }, $months),
    ];
}

// Get message from URL
$msg = $_GET['msg'] ?? '';
$success_msg = '';
if ($msg === 'added') {
    $success_msg = 'Wallet added successfully!';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallets - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – WALLETS PAGE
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .page-header h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.5rem;
        }
        .page-header .btn-add-wallet {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            border: none;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.3s;
        }
        .page-header .btn-add-wallet:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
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

        /* ===== WALLET ACTIVITY CHART ===== */
        .chart-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .chart-section h3 {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 1rem;
            color: var(--text-secondary);
        }
        .chart-wrapper {
            position: relative;
            height: 220px;
        }

        /* ===== WALLET LIST ===== */
        .wallet-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
        }
        .wallet-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            transition: 0.3s;
            position: relative;
        }
        .wallet-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .wallet-card .wallet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .wallet-card .wallet-name {
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .wallet-card .wallet-name .default-badge {
            font-size: 0.6rem;
            background: var(--primary);
            color: #fff;
            padding: 0.1rem 0.5rem;
            border-radius: 10px;
            font-weight: 600;
        }
        .wallet-card .wallet-balance {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0.5rem 0 0.3rem;
        }
        .wallet-card .wallet-balance.positive { color: var(--success); }
        .wallet-card .wallet-balance.negative { color: var(--danger); }
        .wallet-card .wallet-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        .wallet-card .wallet-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .wallet-card .wallet-actions {
            position: absolute;
            top: 0.8rem;
            right: 0.8rem;
            display: flex;
            gap: 0.3rem;
        }
        .wallet-card .wallet-actions button {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            transition: 0.3s;
        }
        .wallet-card .wallet-actions button:hover {
            background: var(--card-border);
            color: var(--text);
        }
        .wallet-card .wallet-actions .delete-btn:hover {
            color: var(--danger);
        }

        .empty-state {
            text-align: center;
            padding: 3rem 0;
            color: var(--text-secondary);
        }
        .empty-state i {
            font-size: 3rem;
            color: var(--card-border);
            display: block;
            margin-bottom: 0.5rem;
        }

        /* =============================================
           MODAL – ADD WALLET
           ============================================= */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-content {
            background: var(--bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            max-width: 460px;
            width: 92%;
            padding: 2rem;
            animation: slideUp 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .modal-header h3 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.3rem;
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.8rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: 0.3s;
        }
        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }
        .modal-content .form-group {
            margin-bottom: 1.2rem;
        }
        .modal-content label {
            display: block;
            font-weight: 500;
            font-size: 0.85rem;
            margin-bottom: 0.3rem;
            color: var(--text-secondary);
        }
        .modal-content input,
        .modal-content select {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            background: var(--card-bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: 0.3s;
        }
        .modal-content input:focus,
        .modal-content select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.2);
        }
        .modal-content .btn-add {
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
        }
        .modal-content .btn-add:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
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
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header .btn-add-wallet { width: 100%; justify-content: center; }
            .wallet-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .modal-content { padding: 1.5rem; }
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
    <a href="add_expense.php" class="tab"><i class="fas fa-plus-circle"></i> Add transaction</a>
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
        <a href="wallets.php" class="nav-item active"><i class="fas fa-wallet"></i> Wallets</a>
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
            <h2><i class="fas fa-wallet" style="color:var(--primary);"></i> Wallets</h2>
            <button class="btn-add-wallet" id="openAddModal">
                <i class="fas fa-plus"></i> Add Wallet
            </button>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if ($success_msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>
        <div id="alertContainer"></div>

        <!-- ===== CHART ===== -->
        <?php if (!empty($chart_data)): ?>
        <div class="chart-section">
            <h3><i class="fas fa-chart-line" style="color:var(--primary);"></i> Wallet Activity Over Time</h3>
            <div class="chart-wrapper">
                <canvas id="walletChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== WALLET LIST ===== -->
        <div class="wallet-grid" id="walletGrid">
            <?php if (!empty($wallets)): ?>
                <?php foreach ($wallets as $wallet): 
                    $balance = $wallet['balance'];
                    $balance_class = $balance >= 0 ? 'positive' : 'negative';
                    $is_default = $wallet['is_default'];
                ?>
                    <div class="wallet-card" data-id="<?php echo $wallet['id']; ?>">
                        <div class="wallet-header">
                            <div class="wallet-name">
                                <?php echo htmlspecialchars($wallet['name']); ?>
                                <?php if ($is_default): ?>
                                    <span class="default-badge">Default</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="wallet-balance <?php echo $balance_class; ?>">
                            <?php echo $wallet['currency']; ?> <?php echo number_format($balance, 2); ?>
                        </div>
                        <div class="wallet-meta">
                            <span><i class="fas fa-exchange-alt"></i> <?php echo $wallet['transaction_count']; ?> transactions</span>
                            <span><i class="fas fa-tag"></i> <?php echo ucfirst($wallet['type']); ?></span>
                        </div>
                        <div class="wallet-actions">
                            <?php if (!$is_default): ?>
                                <button class="delete-btn" data-id="<?php echo $wallet['id']; ?>" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php else: ?>
                                <span style="font-size:0.7rem;color:var(--text-secondary);">Default</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <i class="fas fa-wallet"></i>
                    <p>No wallets found. Create your first wallet!</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- =============================================
     ADD WALLET MODAL
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary);"></i> Add Wallet</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addWalletForm" method="POST">
            <div class="form-group">
                <label>Wallet Name</label>
                <input type="text" name="name" placeholder="e.g. Cash, Bank, Savings" required>
            </div>
            <div class="form-group">
                <label>Type</label>
                <select name="type">
                    <option value="cash">Cash</option>
                    <option value="bank">Bank</option>
                    <option value="credit">Credit Card</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Currency</label>
                <select name="currency">
                    <option value="INR">INR - ₹</option>
                    <option value="USD">USD - $</option>
                    <option value="EUR">EUR - €</option>
                    <option value="GBP">GBP - £</option>
                </select>
            </div>
            <div class="form-group">
                <label>Initial Balance</label>
                <input type="number" name="balance" step="0.01" value="0.00">
            </div>
            <button type="submit" name="add_wallet" class="btn-add"><i class="fas fa-save"></i> Add Wallet</button>
        </form>
        <div id="modalMsg" style="margin-top:0.8rem;"></div>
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

    // ===== WALLET CHART =====
    const chartCtx = document.getElementById('walletChart');
    if (chartCtx) {
        const chartData = <?php echo json_encode($chart_data); ?>;
        const months = chartData[Object.keys(chartData)[0]]?.months || [];
        const datasets = [];
        const colors = ['#6c5ce7', '#00b894', '#fdcb6e', '#e17055', '#74b9ff', '#a29bfe'];
        let i = 0;
        for (const [name, data] of Object.entries(chartData)) {
            const color = colors[i % colors.length];
            datasets.push({
                label: name + ' (Expense)',
                data: data.expenses,
                backgroundColor: color + '40',
                borderColor: color,
                borderWidth: 2,
                tension: 0.3,
                fill: false,
                pointRadius: 3
            });
            datasets.push({
                label: name + ' (Income)',
                data: data.income,
                backgroundColor: color + '20',
                borderColor: color,
                borderDash: [5, 5],
                borderWidth: 2,
                tension: 0.3,
                fill: false,
                pointRadius: 3
            });
            i++;
        }
        new Chart(chartCtx.getContext('2d'), {
            type: 'line',
            data: { labels: months, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" }, usePointStyle: true }
                    }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: 'var(--text-secondary)' } },
                    x: { grid: { display: false }, ticks: { color: 'var(--text-secondary)' } }
                }
            }
        });
    }

    // ===== MODAL =====
    const openModal = document.getElementById('openAddModal');
    const modal = document.getElementById('addModal');
    const closeModal = document.getElementById('closeModal');
    const modalMsg = document.getElementById('modalMsg');

    openModal.addEventListener('click', function() {
        modal.classList.add('active');
        document.querySelector('#addWalletForm input[name="name"]').focus();
    });

    closeModal.addEventListener('click', function() {
        modal.classList.remove('active');
        modalMsg.innerHTML = '';
    });

    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            modal.classList.remove('active');
            modalMsg.innerHTML = '';
        }
    });

    // ===== DELETE WALLET =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this wallet?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('wallets.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Delete failed.');
                        }
                    });
            }
        });
    });

    // ===== AUTO-CLOSE MOBILE MENU =====
    document.querySelectorAll('.nav-links a').forEach(function(link) {
        link.addEventListener('click', function() {
            navLinks.classList.remove('open');
        });
    });

    // ===== FORM VALIDATION (client side) =====
    document.getElementById('addWalletForm').addEventListener('submit', function(e) {
        const name = this.querySelector('input[name="name"]').value.trim();
        if (!name) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Wallet name is required.</div>';
        }
    });
});
</script>

</body>
</html>