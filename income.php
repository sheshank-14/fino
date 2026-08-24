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

// ===== STATS =====
$total_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_income = $stmt->fetch()['total'] ?? 0;

$month_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ? AND MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
$stmt->execute([$user_id]);
$month_income = $stmt->fetch()['total'] ?? 0;

$last_month_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ? AND MONTH(date) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(date) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))");
$stmt->execute([$user_id]);
$last_month_income = $stmt->fetch()['total'] ?? 0;

// Income records
$stmt = $pdo->prepare("SELECT * FROM income WHERE user_id = ? ORDER BY date DESC, created_at DESC");
$stmt->execute([$user_id]);
$incomes = $stmt->fetchAll();

// Income count
$income_count = count($incomes);

// Monthly income for chart (last 6 months)
$stmt = $pdo->prepare("SELECT DATE_FORMAT(date, '%Y-%m') as month, SUM(amount) as total FROM income WHERE user_id = ? AND date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");
$stmt->execute([$user_id]);
$chart_data = $stmt->fetchAll();

// Handle add income
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_income'])) {
    $amount = $_POST['amount'] ?? 0;
    $source = trim($_POST['source'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    
    if ($amount > 0 && !empty($source)) {
        $stmt = $pdo->prepare("INSERT INTO income (user_id, amount, source, date, description) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $amount, $source, $date, $description])) {
            logActivity($user_id, 'Add Income', "Added income: ₹$amount from $source");
            $message = 'Income added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to add income.';
            $message_type = 'error';
        }
    } else {
        $message = 'Please fill all required fields.';
        $message_type = 'error';
    }
}

// Handle delete income (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? 0;
    $stmt = $pdo->prepare("DELETE FROM income WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, $user_id])) {
        logActivity($user_id, 'Delete Income', "Deleted income ID: $id");
        echo json_encode(['success' => true, 'message' => 'Income deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed.']);
    }
    exit;
}

$greeting = '';
$hour = date('H');
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 17) $greeting = 'Good Afternoon';
else $greeting = 'Good Evening';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Income - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – INCOME PAGE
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
        .page-header .btn-add-income {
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
        .page-header .btn-add-income:hover {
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

        /* ===== STATS OVERVIEW ===== */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            transition: 0.3s;
        }
        .stat-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .stat-card .stat-label {
            font-size: 0.7rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .stat-card .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
            margin-top: 4px;
        }
        .stat-card .stat-value.green { color: var(--success); }
        .stat-card .stat-value.orange { color: var(--warning); }
        .stat-card .stat-value.purple { color: var(--primary); }

        /* ===== CHART ===== */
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

        /* ===== TABLE ===== */
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            overflow-x: auto;
            padding: 0.5rem;
        }
        .table-container table {
            width: 100%;
            border-collapse: collapse;
        }
        .table-container th {
            text-align: left;
            padding: 0.8rem 1rem;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-secondary);
            font-weight: 600;
            border-bottom: 1px solid var(--card-border);
        }
        .table-container td {
            padding: 0.7rem 1rem;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--card-border);
            color: var(--text);
            vertical-align: middle;
        }
        .table-container tr:last-child td {
            border-bottom: none;
        }
        .table-container tr:hover td {
            background: rgba(108,92,231,0.03);
        }
        .table-container .source-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            background: rgba(0,184,148,0.1);
            color: var(--success);
        }
        .table-container .income-amount {
            color: var(--success);
            font-weight: 600;
        }
        .table-container .actions-cell {
            display: flex;
            gap: 0.3rem;
        }
        .table-container .actions-cell button {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            transition: 0.3s;
        }
        .table-container .actions-cell button:hover {
            background: var(--card-border);
            color: var(--text);
        }
        .table-container .actions-cell .delete-btn:hover {
            color: var(--danger);
        }
        .table-container .empty-state {
            text-align: center;
            padding: 2.5rem 0;
            color: var(--text-secondary);
        }
        .table-container .empty-state i {
            font-size: 2.5rem;
            color: var(--card-border);
            display: block;
            margin-bottom: 0.5rem;
        }

        /* =============================================
           MODAL – ADD INCOME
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
            max-width: 480px;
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
            background: var(--success);
            color: #fff;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 0.5rem;
        }
        .modal-content .btn-add:hover {
            background: #00a884;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,184,148,0.3);
        }
        .modal-content .btn-add i {
            margin-right: 8px;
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
            .stats-overview {
                grid-template-columns: repeat(3, 1fr);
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
            .stats-overview { grid-template-columns: 1fr 1fr; }
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header .btn-add-income { width: 100%; justify-content: center; }
            .modal-content { padding: 1.5rem; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .stats-overview { grid-template-columns: 1fr; }
            .table-container th, .table-container td { padding: 0.4rem 0.6rem; font-size: 0.75rem; }
            .stat-card .stat-value { font-size: 1.2rem; }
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
        <li><a href="income.php" class="active">Income</a></li>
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
        <a href="#" class="nav-item"><i class="fas fa-wallet"></i> Wallets</a>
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
            <h2><i class="fas fa-money-bill-wave" style="color:var(--success);"></i> Income Tracker</h2>
            <button class="btn-add-income" id="openAddModal">
                <i class="fas fa-plus"></i> Add Income
            </button>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <div id="alertContainer"></div>

        <!-- ===== STATS OVERVIEW ===== -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-label">Total Income</div>
                <div class="stat-value green">₹<?php echo number_format($total_income, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">This Month</div>
                <div class="stat-value orange">₹<?php echo number_format($month_income, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Income Entries</div>
                <div class="stat-value purple"><?php echo $income_count; ?></div>
            </div>
        </div>

        <!-- ===== CHART ===== -->
        <?php if (!empty($chart_data)): ?>
        <div class="chart-section">
            <h3><i class="fas fa-chart-line" style="color:var(--success);"></i> Monthly Income Trend</h3>
            <div class="chart-wrapper">
                <canvas id="incomeChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== TABLE ===== -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Source</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="incomeBody">
                    <?php if (!empty($incomes)): ?>
                        <?php $counter = 1; foreach ($incomes as $income): ?>
                            <tr data-id="<?php echo $income['id']; ?>">
                                <td><?php echo $counter++; ?></td>
                                <td><?php echo date('d M Y', strtotime($income['date'])); ?></td>
                                <td><span class="source-badge"><?php echo htmlspecialchars($income['source']); ?></span></td>
                                <td><?php echo htmlspecialchars($income['description'] ?: '—'); ?></td>
                                <td class="income-amount">+₹<?php echo number_format($income['amount'], 2); ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <button class="delete-btn" data-id="<?php echo $income['id']; ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <p>No income records yet. Add your first income!</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- =============================================
     ADD INCOME MODAL
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--success);"></i> Add Income</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addIncomeForm">
            <div class="form-group">
                <label>Amount (₹)</label>
                <input type="number" id="incomeAmount" placeholder="e.g. 50000" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Source</label>
                <input type="text" id="incomeSource" placeholder="e.g. Salary, Freelance, Business" required>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" id="incomeDate" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" id="incomeDescription" placeholder="Additional details (optional)">
            </div>
            <button type="submit" class="btn-add"><i class="fas fa-save"></i> Add Income</button>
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

    // ===== INCOME CHART =====
    const incomeCtx = document.getElementById('incomeChart');
    if (incomeCtx) {
        const incomeLabels = <?php echo json_encode(array_column($chart_data, 'month')); ?>;
        const incomeValues = <?php echo json_encode(array_column($chart_data, 'total')); ?>;
        if (incomeLabels.length > 0) {
            new Chart(incomeCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: incomeLabels,
                    datasets: [{
                        label: 'Monthly Income',
                        data: incomeValues,
                        backgroundColor: 'rgba(0, 184, 148, 0.6)',
                        borderColor: '#00b894',
                        borderWidth: 1,
                        borderRadius: 4,
                        hoverBackgroundColor: 'rgba(0, 184, 148, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                            ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" } }
                        }
                    },
                    animation: { duration: 1500 }
                }
            });
        }
    }

    // ===== OPEN MODAL =====
    document.getElementById('openAddModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.add('active');
        document.getElementById('incomeAmount').focus();
    });

    // ===== CLOSE MODAL =====
    document.getElementById('closeModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.remove('active');
        document.getElementById('modalMsg').innerHTML = '';
        document.getElementById('addIncomeForm').reset();
    });

    // ===== CLOSE ON OUTSIDE CLICK =====
    document.getElementById('addModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
            document.getElementById('modalMsg').innerHTML = '';
            document.getElementById('addIncomeForm').reset();
        }
    });

    // ===== ADD INCOME =====
    document.getElementById('addIncomeForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const amount = document.getElementById('incomeAmount').value;
        const source = document.getElementById('incomeSource').value.trim();
        const date = document.getElementById('incomeDate').value;
        const description = document.getElementById('incomeDescription').value.trim();

        if (!amount || amount <= 0) {
            document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Please enter a valid amount.</div>';
            return;
        }
        if (!source) {
            document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Source is required.</div>';
            return;
        }

        const formData = new FormData();
        formData.append('add_income', '1');
        formData.append('amount', amount);
        formData.append('source', source);
        formData.append('date', date);
        formData.append('description', description);

        fetch('income.php', { method: 'POST', body: formData })
            .then(res => res.text())
            .then(function() {
                location.reload();
            })
            .catch(function() {
                document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error adding income.</div>';
            });
    });

    // ===== DELETE INCOME =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this income entry?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('income.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Delete failed.');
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
});
</script>

</body>
</html>