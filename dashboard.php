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
$total_expenses = getTotalExpenses($user_id);
$total_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_income = $stmt->fetch()['total'] ?? 0;
$savings = $total_income - $total_expenses;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM expenses WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_transactions = $stmt->fetch()['total'] ?? 0;

$month_total = getMonthExpenses($user_id);
$month_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ? AND MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
$stmt->execute([$user_id]);
$month_income = $stmt->fetch()['total'] ?? 0;

// Last month stats
$last_month_total = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(expense_date) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))");
$stmt->execute([$user_id]);
$last_month_total = $stmt->fetch()['total'] ?? 0;

$last_month_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ? AND MONTH(date) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(date) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))");
$stmt->execute([$user_id]);
$last_month_income = $stmt->fetch()['total'] ?? 0;

// Category data
$stmt = $pdo->prepare("SELECT c.name, SUM(e.amount) as total FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? GROUP BY c.id ORDER BY total DESC LIMIT 5");
$stmt->execute([$user_id]);
$cat_data = $stmt->fetchAll();

// Recent transactions (limit 5)
$stmt = $pdo->prepare("SELECT e.*, c.name as category_name FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? ORDER BY e.expense_date DESC, e.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent = $stmt->fetchAll();

// Monthly trend (last 6 months)
$stmt = $pdo->prepare("SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");
$stmt->execute([$user_id]);
$trend_data = $stmt->fetchAll();

// Categories count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM categories WHERE user_id = ? OR user_id = 0");
$stmt->execute([$user_id]);
$total_categories = $stmt->fetch()['total'] ?? 0;

// ===== BALANCE CHART DATA (last 30 days) =====
$balance_labels = [];
$balance_values = [];
$balance_running = 0;
$start_date = date('Y-m-d', strtotime('-30 days'));

// Get daily expenses and income for the last 30 days
$stmt = $pdo->prepare("SELECT expense_date, SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= ? GROUP BY expense_date ORDER BY expense_date");
$stmt->execute([$user_id, $start_date]);
$daily_expenses = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT date, SUM(amount) as total FROM income WHERE user_id = ? AND date >= ? GROUP BY date ORDER BY date");
$stmt->execute([$user_id, $start_date]);
$daily_income = $stmt->fetchAll();

$exp_map = [];
foreach ($daily_expenses as $e) { $exp_map[$e['expense_date']] = $e['total']; }
$inc_map = [];
foreach ($daily_income as $i) { $inc_map[$i['date']] = $i['total']; }

$running_balance = 0;
for ($i = 0; $i <= 30; $i++) {
    $date = date('Y-m-d', strtotime("+$i days", strtotime($start_date)));
    $balance_labels[] = date('d M', strtotime($date));
    $income_today = $inc_map[$date] ?? 0;
    $expense_today = $exp_map[$date] ?? 0;
    $running_balance += $income_today - $expense_today;
    $balance_values[] = $running_balance;
}

// Credit card debt (dummy – replace with actual data)
$credit_card_debt = 000.00;
$bank_account = .00;
$wallet_balance = 000.00;

// Budgets (dummy data)
$budgets = [
    ['name' => 'Entertainment', 'spent' => 0000.00, 'limit' => 00000, 'percent' => 00],
    ['name' => 'Eating out', 'spent' => 000.00, 'limit' => 0000, 'percent' => 0],
    ['name' => 'Fuel', 'spent' => 0000.00, 'limit' => 0000, 'percent' => 00],
    ['name' => 'Shopping', 'spent' => 0000.00, 'limit' => 0000, 'percent' => 00],
];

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
    <title>Dashboard - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – ADVANCED DASHBOARD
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
            --glass-border: rgba(255,255,255,0.06);
        }

        [data-theme="light"] {
            --bg: #f0f4ff;
            --card-bg: rgba(255,255,255,0.85);
            --card-border: #e2e8f0;
            --text: #1a2332;
            --text-secondary: #94a3b8;
            --shadow: 0 8px 32px rgba(0,0,0,0.08);
            --glass-bg: rgba(255,255,255,0.7);
            --glass-border: rgba(255,255,255,0.18);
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

        /* ===== MAIN CONTENT ===== */
        .main-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1.5rem 2rem 2rem;
        }

        /* ===== GREETING ===== */
        .greeting h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text);
        }
        .greeting h1 span {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .greeting p {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-top: 2px;
        }

        /* ===== OVERVIEW GRID ===== */
        .overview-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
            margin: 1.5rem 0 2rem;
        }
        .overview-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            transition: 0.3s;
            backdrop-filter: blur(10px);
        }
        .overview-card:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
        }
        .overview-card .label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .overview-card .value {
            font-size: 2rem;
            font-weight: 800;
            margin: 6px 0 2px;
        }
        .overview-card .sub {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }
        .overview-card .value.primary { color: var(--primary); }
        .overview-card .value.success { color: var(--success); }
        .overview-card .value.danger { color: var(--danger); }

        /* ===== MONTHLY COMPARISON ===== */
        .monthly-comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .month-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .month-card .month-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .month-card .month-value {
            font-size: 1.6rem;
            font-weight: 700;
        }
        .month-card .month-value.income { color: var(--success); }
        .month-card .month-value.expense { color: var(--danger); }

        /* ===== ACCOUNTS ROW ===== */
        .accounts-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .account-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            transition: 0.3s;
        }
        .account-card:hover {
            border-color: var(--primary);
        }
        .account-card .acc-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        .account-card .acc-name {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        .account-card .acc-balance {
            font-size: 1.5rem;
            font-weight: 700;
        }
        .account-card .acc-currency {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        /* ===== BUDGET PROGRESS ===== */
        .budget-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .budget-section .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.2rem;
        }
        .budget-section .budget-header h3 {
            font-weight: 600;
            font-size: 1.05rem;
        }
        .budget-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        .budget-item {
            background: var(--glass-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 1rem;
        }
        .budget-item .b-name {
            font-weight: 500;
            font-size: 0.9rem;
        }
        .budget-item .b-amount {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 4px 0;
        }
        .budget-item .b-progress {
            height: 4px;
            background: var(--card-border);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 6px;
        }
        .budget-item .b-progress .b-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            transition: width 1s ease;
        }
        .budget-item .b-percent {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        /* ===== CHARTS ROW (3 columns) ===== */
        .charts-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .chart-card h3 {
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1rem;
            color: var(--text-secondary);
        }
        .chart-wrapper {
            position: relative;
            height: 200px;
        }

        /* ===== RECENT TRANSACTIONS ===== */
        .recent-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .recent-section .recent-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .recent-section .recent-header h3 {
            font-weight: 600;
            font-size: 1rem;
        }
        .recent-section .recent-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.85rem;
        }
        .recent-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--card-border);
        }
        .recent-item:last-child {
            border-bottom: none;
        }
        .recent-item .r-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(108,92,231,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }
        .recent-item .r-info {
            flex: 1;
        }
        .recent-item .r-info .r-cat {
            font-weight: 500;
            font-size: 0.9rem;
        }
        .recent-item .r-info .r-date {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }
        .recent-item .r-amount {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--danger);
        }
        .empty-state {
            text-align: center;
            padding: 2rem 0;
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
            .overview-grid { grid-template-columns: 1fr 1fr 1fr; }
            .accounts-row { grid-template-columns: 1fr 1fr; }
            .charts-row { grid-template-columns: 1fr 1fr; }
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
            .overview-grid { grid-template-columns: 1fr; }
            .monthly-comparison { grid-template-columns: 1fr; }
            .accounts-row { grid-template-columns: 1fr; }
            .charts-row { grid-template-columns: 1fr; }
            .main-content { padding: 1rem; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .budget-grid { grid-template-columns: 1fr; }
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
        <li><a href="dashboard.php" class="active">Overview</a></li>
        <li><a href="view_expenses.php">Transactions</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="reports.php">Analytics</a></li>
        <li><a href="budget.php">Budgets</a></li>
        <li><a href="income.php">Income</a></li>
        <li><a href="profile.php">Settings</a></li>
        <a href="add_expense.php" class="tab"><i class="fas fa-plus-circle"></i> Add transaction</a>  
    </ul>
    <div class="nav-actions">
        <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- ===== GREETING ===== -->
    <div class="greeting">
        <h1><?php echo $greeting; ?>, <span><?php echo htmlspecialchars($user_name); ?></span></h1>
        <p>Here's your financial overview</p>
    </div>

    <!-- ===== OVERVIEW GRID ===== -->
    <div class="overview-grid">
        <div class="overview-card">
            <div class="label">Balance</div>
            <div class="value primary">₹<?php echo number_format($savings, 2); ?></div>
            <div class="sub"><?php echo $total_transactions; ?> transactions</div>
        </div>
        <div class="overview-card">
            <div class="label">Credit Cards</div>
            <div class="value danger">₹<?php echo number_format($credit_card_debt, 2); ?></div>
            <div class="sub">Total debt</div>
        </div>
        <div class="overview-card">
            <div class="label">Accounts</div>
            <div class="value success">₹<?php echo number_format($savings - $credit_card_debt, 2); ?></div>
            <div class="sub">Net worth</div>
        </div>
    </div>

    <!-- ===== MONTHLY COMPARISON ===== -->
    <div class="monthly-comparison">
        <div class="month-card">
            <div class="month-label">This Month</div>
            <div class="month-value income">+₹<?php echo number_format($month_income, 2); ?></div>
            <div class="month-value expense" style="font-size:1.2rem;">-₹<?php echo number_format($month_total, 2); ?></div>
            <div style="font-size:0.8rem;color:var(--text-secondary);margin-top:4px;">
                Balance: ₹<?php echo number_format($month_income - $month_total, 2); ?>
            </div>
        </div>
        <div class="month-card">
            <div class="month-label">Last Month</div>
            <div class="month-value income">+₹<?php echo number_format($last_month_income, 2); ?></div>
            <div class="month-value expense" style="font-size:1.2rem;">-₹<?php echo number_format($last_month_total, 2); ?></div>
            <div style="font-size:0.8rem;color:var(--text-secondary);margin-top:4px;">
                Balance: ₹<?php echo number_format($last_month_income - $last_month_total, 2); ?>
            </div>
        </div>
    </div>

    <!-- ===== ACCOUNTS ROW ===== -->
    <div class="accounts-row">
        <div class="account-card">
            <div class="acc-icon">💳</div>
            <div class="acc-name">Wallet</div>
            <div class="acc-balance" style="color:var(--success);">₹<?php echo number_format($wallet_balance, 2); ?></div>
            <div class="acc-currency">INR - ₹</div>
        </div>
        <div class="account-card">
            <div class="acc-icon">🏦</div>
            <div class="acc-name">Bank Account</div>
            <div class="acc-balance" style="color:var(--primary);">₹<?php echo number_format($bank_account, 2); ?></div>
            <div class="acc-currency">INR - ₹</div>
        </div>
        <div class="account-card">
            <div class="acc-icon">💳</div>
            <div class="acc-name">Credit Cards</div>
            <div class="acc-balance" style="color:var(--danger);">₹<?php echo number_format($credit_card_debt, 2); ?></div>
            <div class="acc-currency">Total debt</div>
        </div>
    </div>

    <!-- ===== BUDGET SECTION ===== -->
    <div class="budget-section">
        <div class="budget-header">
            <h3><i class="fas fa-chart-simple" style="color:var(--primary);"></i> Budget Progress</h3>
            <a href="budget.php" style="color:var(--primary);text-decoration:none;font-size:0.85rem;">View All →</a>
        </div>
        <div class="budget-grid">
            <?php foreach ($budgets as $budget): ?>
                <div class="budget-item">
                    <div class="b-name"><?php echo htmlspecialchars($budget['name']); ?></div>
                    <div class="b-amount">₹<?php echo number_format($budget['spent'], 2); ?></div>
                    <div style="font-size:0.75rem;color:var(--text-secondary);">Limit: ₹<?php echo number_format($budget['limit'], 2); ?></div>
                    <div class="b-progress">
                        <div class="b-fill" style="width: <?php echo $budget['percent']; ?>%;"></div>
                    </div>
                    <div class="b-percent"><?php echo $budget['percent']; ?>% used</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ===== CHARTS ROW ===== -->
    <div class="charts-row">
        <!-- Spending by Category -->
        <div class="chart-card">
            <h3>Spending by Category</h3>
            <div class="chart-wrapper">
                <?php if (!empty($cat_data) && array_sum(array_column($cat_data, 'total')) > 0): ?>
                    <canvas id="categoryChart"></canvas>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-chart-pie"></i><p>No data yet</p></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Trend -->
        <div class="chart-card">
            <h3>Monthly Trend</h3>
            <div class="chart-wrapper">
                <?php if (!empty($trend_data) && array_sum(array_column($trend_data, 'total')) > 0): ?>
                    <canvas id="trendChart"></canvas>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-chart-line"></i><p>No data yet</p></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Balance Overview -->
        <div class="chart-card">
            <h3>Balance Overview</h3>
            <div class="chart-wrapper">
                <?php if (!empty($balance_values) && array_sum(array_map('abs', $balance_values)) > 0): ?>
                    <canvas id="balanceChart"></canvas>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-wallet"></i><p>No balance data yet</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== RECENT TRANSACTIONS ===== -->
    <div class="recent-section">
        <div class="recent-header">
            <h3><i class="fas fa-clock" style="color:var(--primary);"></i> Recent Transactions</h3>
            <a href="view_expenses.php">View All →</a>
        </div>
        <?php if (!empty($recent)): ?>
            <?php foreach ($recent as $t): ?>
                <div class="recent-item">
                    <div class="r-icon"><i class="fas fa-chevron-right"></i></div>
                    <div class="r-info">
                        <div class="r-cat"><?php echo htmlspecialchars($t['category_name']); ?></div>
                        <div class="r-date"><?php echo date('d M Y', strtotime($t['expense_date'])); ?></div>
                    </div>
                    <div class="r-amount">-₹<?php echo number_format($t['amount'], 2); ?></div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state"><i class="fas fa-inbox"></i><p>No transactions yet</p></div>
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

    // =============================================
    // CATEGORY CHART
    // =============================================
    const catCtx = document.getElementById('categoryChart');
    if (catCtx) {
        const catLabels = <?php echo json_encode(array_column($cat_data, 'name')); ?>;
        const catValues = <?php echo json_encode(array_column($cat_data, 'total')); ?>;
        const colors = ['#6c5ce7', '#00b894', '#fdcb6e', '#e17055', '#74b9ff', '#a29bfe', '#fd79a8', '#00cec9'];
        if (catLabels.length > 0) {
            new Chart(catCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catValues,
                        backgroundColor: colors.slice(0, catLabels.length),
                        borderWidth: 2,
                        borderColor: 'var(--card-bg)',
                        hoverOffset: 12
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 16,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: { size: 11, family: "'Inter', sans-serif" }
                            }
                        }
                    },
                    cutout: '65%',
                    animation: { animateRotate: true, duration: 1500 }
                }
            });
        }
    }

    // =============================================
    // TREND CHART
    // =============================================
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        const trendLabels = <?php echo json_encode(array_column($trend_data, 'month')); ?>;
        const trendValues = <?php echo json_encode(array_column($trend_data, 'total')); ?>;
        if (trendLabels.length > 0) {
            new Chart(trendCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: [{
                        label: 'Monthly Spending',
                        data: trendValues,
                        borderColor: '#6c5ce7',
                        backgroundColor: function(context) {
                            const chart = context.chart;
                            const {ctx, chartArea} = chart;
                            if (!chartArea) return null;
                            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                            gradient.addColorStop(0, 'rgba(108, 92, 231, 0.3)');
                            gradient.addColorStop(1, 'rgba(108, 92, 231, 0.02)');
                            return gradient;
                        },
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#6c5ce7',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                            ticks: { 
                                color: 'var(--text-secondary)',
                                font: { family: "'Inter', sans-serif" },
                                callback: function(value) {
                                    return '₹' + value.toFixed(0);
                                }
                            }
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

    // =============================================
    // BALANCE CHART
    // =============================================
    const balanceCtx = document.getElementById('balanceChart');
    if (balanceCtx) {
        const balanceLabels = <?php echo json_encode($balance_labels); ?>;
        const balanceValues = <?php echo json_encode($balance_values); ?>;
        if (balanceLabels.length > 0 && balanceValues.some(v => v !== 0)) {
            new Chart(balanceCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: balanceLabels,
                    datasets: [{
                        label: 'Balance',
                        data: balanceValues,
                        borderColor: '#00b894',
                        backgroundColor: function(context) {
                            const chart = context.chart;
                            const {ctx, chartArea} = chart;
                            if (!chartArea) return null;
                            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                            gradient.addColorStop(0, 'rgba(0, 184, 148, 0.3)');
                            gradient.addColorStop(1, 'rgba(0, 184, 148, 0.02)');
                            return gradient;
                        },
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#00b894',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '₹' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                            ticks: { 
                                color: 'var(--text-secondary)',
                                font: { family: "'Inter', sans-serif" },
                                callback: function(value) {
                                    return '₹' + value.toFixed(0);
                                }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { 
                                color: 'var(--text-secondary)',
                                font: { family: "'Inter', sans-serif" },
                                maxTicksLimit: 15,
                                maxRotation: 45,
                                autoSkip: true
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    animation: { duration: 1500 }
                }
            });
        }
    }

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