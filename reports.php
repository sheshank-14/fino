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

// Transactions count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM expenses WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_transactions = $stmt->fetch()['total'] ?? 0;

// Category data for chart
$stmt = $pdo->prepare("SELECT c.name, SUM(e.amount) as total FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = ? GROUP BY c.id ORDER BY total DESC LIMIT 5");
$stmt->execute([$user_id]);
$cat_data = $stmt->fetchAll();

// Monthly trend (last 6 months)
$stmt = $pdo->prepare("SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");
$stmt->execute([$user_id]);
$trend_data = $stmt->fetchAll();

// Category count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM categories WHERE user_id = ? OR user_id = 0");
$stmt->execute([$user_id]);
$total_categories = $stmt->fetch()['total'] ?? 0;

// Daily spending (last 30 days)
$stmt = $pdo->prepare("SELECT expense_date, SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY) GROUP BY expense_date ORDER BY expense_date");
$stmt->execute([$user_id]);
$daily_data = $stmt->fetchAll();

// Top categories (for list)
$top_categories = array_slice($cat_data, 0, 5);
$top_total = array_sum(array_column($top_categories, 'total'));

// Average daily spend (last 30 days)
$avg_daily = $total_expenses / max(1, count($daily_data));

// Get month name for header
$month_name = date('F Y');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – REPORTS PAGE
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

        /* ===== STATS OVERVIEW ===== */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
        .stat-card .stat-value.red { color: var(--danger); }
        .stat-card .stat-value.purple { color: var(--primary); }
        .stat-card .stat-value.orange { color: var(--warning); }

        /* ===== CHARTS ROW ===== */
        .charts-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .chart-card h3 {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 1rem;
            color: var(--text-secondary);
        }
        .chart-wrapper {
            position: relative;
            height: 240px;
        }

        /* ===== TOP CATEGORIES ===== */
        .top-categories {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .top-categories .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .top-categories .top-header h3 {
            font-weight: 600;
            font-size: 1rem;
        }
        .top-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .top-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--card-border);
        }
        .top-item:last-child {
            border-bottom: none;
        }
        .top-item .rank {
            font-weight: 700;
            color: var(--text-secondary);
            min-width: 28px;
            font-size: 0.85rem;
        }
        .top-item .cat-name {
            flex: 1;
            font-weight: 500;
        }
        .top-item .cat-amount {
            font-weight: 600;
            color: var(--danger);
        }
        .top-item .progress-track {
            flex: 2;
            height: 5px;
            background: var(--card-border);
            border-radius: 10px;
            overflow: hidden;
            min-width: 80px;
        }
        .top-item .progress-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            transition: width 0.6s ease;
        }

        /* ===== INSIGHTS ===== */
        .insights-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .insight-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            text-align: center;
            transition: 0.3s;
        }
        .insight-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .insight-card .insight-icon {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }
        .insight-card .insight-number {
            font-size: 1.4rem;
            font-weight: 700;
        }
        .insight-card .insight-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }
        .insight-card .insight-number.primary { color: var(--primary); }
        .insight-card .insight-number.success { color: var(--success); }
        .insight-card .insight-number.danger { color: var(--danger); }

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
                grid-template-columns: repeat(2, 1fr);
            }
            .insights-row {
                grid-template-columns: 1fr 1fr 1fr;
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
            .charts-row { grid-template-columns: 1fr; }
            .insights-row { grid-template-columns: 1fr; }
            .stats-overview { grid-template-columns: 1fr 1fr; }
            .main-content { padding: 0; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .stats-overview { grid-template-columns: 1fr; }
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
        <li><a href="reports.php" class="active">Reports</a></li>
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
    <a href="reports.php" class="tab active">Analytics</a>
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
            <h2><i class="fas fa-chart-bar" style="color:var(--primary);"></i> Reports & Analytics</h2>
            <p>Visual insights into your spending habits for <?php echo $month_name; ?></p>
        </div>

        <!-- ===== STATS OVERVIEW ===== -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-label">Total Spent</div>
                <div class="stat-value red">₹<?php echo number_format($total_expenses, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Income</div>
                <div class="stat-value green">₹<?php echo number_format($total_income, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">This Month</div>
                <div class="stat-value orange">₹<?php echo number_format($month_total, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Categories Used</div>
                <div class="stat-value purple"><?php echo $total_categories; ?></div>
            </div>
        </div>

        <!-- ===== INSIGHTS ===== -->
        <div class="insights-row">
            <div class="insight-card">
                <div class="insight-icon">📊</div>
                <div class="insight-number primary"><?php echo $total_transactions; ?></div>
                <div class="insight-label">Total Transactions</div>
            </div>
            <div class="insight-card">
                <div class="insight-icon">💳</div>
                <div class="insight-number success">₹<?php echo number_format($avg_daily, 2); ?></div>
                <div class="insight-label">Average Daily Spend</div>
            </div>
            <div class="insight-card">
                <div class="insight-icon">📅</div>
                <div class="insight-number danger"><?php echo date('d M Y'); ?></div>
                <div class="insight-label">Today's Date</div>
            </div>
        </div>

        <!-- ===== CHARTS ===== -->
        <div class="charts-row">
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Spending by Category</h3>
                <div class="chart-wrapper">
                    <?php if (!empty($cat_data) && array_sum(array_column($cat_data, 'total')) > 0): ?>
                        <canvas id="categoryChart"></canvas>
                    <?php else: ?>
                        <div style="text-align:center;padding:2rem 0;color:var(--text-secondary);">
                            <i class="fas fa-chart-pie" style="font-size:2rem;display:block;margin-bottom:0.5rem;"></i>
                            <p>No data yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-chart-line" style="color:var(--primary);"></i> Monthly Trend</h3>
                <div class="chart-wrapper">
                    <?php if (!empty($trend_data) && array_sum(array_column($trend_data, 'total')) > 0): ?>
                        <canvas id="trendChart"></canvas>
                    <?php else: ?>
                        <div style="text-align:center;padding:2rem 0;color:var(--text-secondary);">
                            <i class="fas fa-chart-line" style="font-size:2rem;display:block;margin-bottom:0.5rem;"></i>
                            <p>No data yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== TOP CATEGORIES ===== -->
        <?php if (!empty($top_categories)): ?>
        <div class="top-categories">
            <div class="top-header">
                <h3><i class="fas fa-trophy" style="color:var(--warning);"></i> Top Spending Categories</h3>
                <span style="font-size:0.75rem;color:var(--text-secondary);">Total: ₹<?php echo number_format($top_total, 2); ?></span>
            </div>
            <div class="top-list">
                <?php foreach ($top_categories as $index => $cat): 
                    $percentage = $top_total > 0 ? ($cat['total'] / $top_total) * 100 : 0;
                ?>
                    <div class="top-item">
                        <span class="rank">#<?php echo $index + 1; ?></span>
                        <span class="cat-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                        <span class="cat-amount">₹<?php echo number_format($cat['total'], 2); ?></span>
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== BUDGET SUMMARY ===== -->
        <div class="top-categories" style="border-color:var(--primary);">
            <div class="top-header">
                <h3><i class="fas fa-chart-simple" style="color:var(--success);"></i> Budget Summary</h3>
                <span style="font-size:0.75rem;color:var(--text-secondary);"><?php echo $month_name; ?></span>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;padding:0.5rem 0;">
                <div>
                    <div style="font-size:0.75rem;color:var(--text-secondary);">Income</div>
                    <div style="font-size:1.3rem;font-weight:700;color:var(--success);">+₹<?php echo number_format($month_income, 2); ?></div>
                </div>
                <div>
                    <div style="font-size:0.75rem;color:var(--text-secondary);">Expenses</div>
                    <div style="font-size:1.3rem;font-weight:700;color:var(--danger);">-₹<?php echo number_format($month_total, 2); ?></div>
                </div>
                <div>
                    <div style="font-size:0.75rem;color:var(--text-secondary);">Net</div>
                    <div style="font-size:1.3rem;font-weight:700;color:var(--primary);">₹<?php echo number_format($month_income - $month_total, 2); ?></div>
                </div>
            </div>
        </div>

        <!-- ===== COMPARE WITH LAST MONTH ===== -->
        <div class="top-categories" style="border-color:var(--card-border);">
            <div class="top-header">
                <h3><i class="fas fa-calendar-alt" style="color:var(--warning);"></i> Month Comparison</h3>
                <span style="font-size:0.75rem;color:var(--text-secondary);">This Month vs Last Month</span>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;padding:0.5rem 0;">
                <div style="background:var(--glass-bg);border-radius:10px;padding:1rem;border:1px solid var(--card-border);">
                    <div style="font-size:0.75rem;color:var(--text-secondary);">This Month</div>
                    <div style="display:flex;justify-content:space-between;margin-top:4px;">
                        <span style="color:var(--success);">+₹<?php echo number_format($month_income, 2); ?></span>
                        <span style="color:var(--danger);">-₹<?php echo number_format($month_total, 2); ?></span>
                    </div>
                </div>
                <div style="background:var(--glass-bg);border-radius:10px;padding:1rem;border:1px solid var(--card-border);">
                    <div style="font-size:0.75rem;color:var(--text-secondary);">Last Month</div>
                    <div style="display:flex;justify-content:space-between;margin-top:4px;">
                        <span style="color:var(--success);">+₹<?php echo number_format($last_month_income, 2); ?></span>
                        <span style="color:var(--danger);">-₹<?php echo number_format($last_month_total, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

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

    // ===== CATEGORY CHART =====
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

    // ===== TREND CHART =====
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
                            ticks: { font: { family: "'Inter', sans-serif" } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: "'Inter', sans-serif" } }
                        }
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