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

// Get filters from GET
$filter_category = $_GET['category'] ?? '';
$filter_from = $_GET['from'] ?? '';
$filter_to = $_GET['to'] ?? '';
$filter_search = $_GET['search'] ?? '';
$filter_wallet = $_GET['wallet'] ?? '';
$filter_type = $_GET['type'] ?? '';

$filters = [];
if ($filter_category) $filters['category'] = $filter_category;
if ($filter_from) $filters['from'] = $filter_from;
if ($filter_to) $filters['to'] = $filter_to;
if ($filter_search) $filters['search'] = $filter_search;

$expenses = getUserExpenses($user_id, $filters);
$categories = getCategories($user_id);

// Calculate totals
$total_expenses = array_sum(array_column($expenses, 'amount'));
$total_income = 0;
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_income = $stmt->fetch()['total'] ?? 0;

// Get user name
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_name = $user['name'] ?? 'User';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$id, $user_id])) {
            echo json_encode(['success' => true, 'message' => 'Expense deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed.']);
        }
        exit;
    }
}

// Monthly trend for chart (last 3 months)
$stmt = $pdo->prepare("SELECT DATE_FORMAT(expense_date, '%Y-%m-%d') as date, SUM(amount) as total FROM expenses WHERE user_id = ? AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 90 DAY) GROUP BY expense_date ORDER BY expense_date");
$stmt->execute([$user_id]);
$daily_data = $stmt->fetchAll();

// Get income for chart
$stmt = $pdo->prepare("SELECT date, amount FROM income WHERE user_id = ? AND date >= DATE_SUB(CURRENT_DATE(), INTERVAL 90 DAY) ORDER BY date");
$stmt->execute([$user_id]);
$income_data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – TRANSACTIONS PAGE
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
        }

        [data-theme="light"] {
            --bg: #f0f4ff;
            --card-bg: rgba(255,255,255,0.85);
            --card-border: #e2e8f0;
            --text: #1a2332;
            --text-secondary: #94a3b8;
            --shadow: 0 8px 32px rgba(0,0,0,0.08);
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
            padding: 1rem 2rem 0;
            border-bottom: 1px solid var(--card-border);
            overflow-x: auto;
            background: var(--bg);
        }
        .tabs-bar .tab {
            padding: 0.6rem 1.2rem;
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

        /* ===== SIDEBAR ===== */
        .page-wrapper {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            padding: 1.5rem 2rem;
            gap: 2rem;
        }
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

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            min-width: 0;
        }

        /* ===== CHART ===== */
        .chart-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .chart-section .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .chart-section .chart-header .chart-title {
            font-weight: 600;
            font-size: 1rem;
        }
        .chart-section .chart-header .chart-badge {
            font-size: 0.7rem;
            color: var(--text-secondary);
            background: var(--card-border);
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
        }
        .chart-wrapper {
            position: relative;
            height: 200px;
        }

        /* ===== FILTERS ===== */
        .filters-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            margin-bottom: 1.5rem;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 0.8rem 1rem;
        }
        .filters-bar input,
        .filters-bar select {
            background: var(--bg);
            border: 1px solid var(--card-border);
            border-radius: 8px;
            padding: 0.4rem 0.8rem;
            color: var(--text);
            font-size: 0.85rem;
            font-family: 'Inter', sans-serif;
            outline: none;
            min-width: 130px;
        }
        .filters-bar input:focus,
        .filters-bar select:focus {
            border-color: var(--primary);
        }
        .filters-bar .filter-btn {
            padding: 0.4rem 1rem;
            border-radius: 8px;
            border: none;
            background: var(--primary);
            color: #fff;
            font-weight: 500;
            font-size: 0.8rem;
            cursor: pointer;
            transition: 0.3s;
        }
        .filters-bar .filter-btn:hover {
            background: var(--primary-light);
        }
        .filters-bar .filter-btn.reset {
            background: var(--card-border);
            color: var(--text-secondary);
        }
        .filters-bar .filter-btn.reset:hover {
            background: var(--danger);
            color: #fff;
        }

        /* ===== ACTION BUTTONS ===== */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        .action-buttons .btn-action {
            padding: 0.4rem 1.2rem;
            border-radius: 8px;
            border: 1px solid var(--card-border);
            background: transparent;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 0.8rem;
            transition: 0.3s;
        }
        .action-buttons .btn-action:hover {
            background: var(--card-bg);
            color: var(--text);
        }
        .action-buttons .btn-action.primary {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .action-buttons .btn-action.primary:hover {
            background: var(--primary-light);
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
        }
        .table-container tr:last-child td {
            border-bottom: none;
        }
        .table-container tr:hover td {
            background: rgba(108,92,231,0.03);
        }
        .table-container .category-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            background: rgba(108,92,231,0.1);
            color: var(--primary);
        }
        .table-container .amount-expense {
            color: var(--danger);
            font-weight: 600;
        }
        .table-container .amount-income {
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

        /* ===== FOOTER SUMMARY ===== */
        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 1rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            border-top: 1px solid var(--card-border);
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .table-footer .summary-stats {
            display: flex;
            gap: 1.5rem;
        }
        .table-footer .summary-stats .stat {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .table-footer .summary-stats .stat .val {
            font-weight: 600;
        }
        .table-footer .summary-stats .stat .val.income { color: var(--success); }
        .table-footer .summary-stats .stat .val.expense { color: var(--danger); }
        .table-footer .summary-stats .stat .val.net { color: var(--primary); }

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
            .filters-bar { flex-direction: column; align-items: stretch; }
            .filters-bar input,
            .filters-bar select { width: 100%; }
            .table-footer { flex-direction: column; text-align: center; }
            .table-footer .summary-stats { flex-wrap: wrap; justify-content: center; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .action-buttons { justify-content: center; }
            .table-container th, .table-container td { padding: 0.4rem 0.6rem; font-size: 0.75rem; }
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
        <li><a href="dashboard.php">Overview</a></li>
        <li><a href="view_expenses.php" class="active">Transactions</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="reports.php">Analytics</a></li>
        <li><a href="budget.php">Budgets</a></li>
        <li><a href="income.php">Income</a></li>
        <li><a href="profile.php">Settings</a></li>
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
    <a href="view_expenses.php" class="tab active">Transactions</a>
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
        <a href="#" class="nav-item active"><i class="fas fa-wallet"></i> Wallets</a>
        <a href="categories.php" class="nav-item"><i class="fas fa-tags"></i> Categories</a>
        <a href="#" class="nav-item"><i class="fas fa-users"></i> Family</a>
        <a href="#" class="nav-item"><i class="fas fa-puzzle-piece"></i> Integrations</a>
        <a href="#" class="nav-item"><i class="fas fa-address-book"></i> Contacts</a>
        <a href="profile.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== CHART ===== -->
        <div class="chart-section">
            <div class="chart-header">
                <span class="chart-title"><i class="fas fa-chart-bar" style="color:var(--primary);"></i> Cash Flow</span>
                <span class="chart-badge">Free plan: showing last 3 months</span>
            </div>
            <div class="chart-wrapper">
                <canvas id="cashFlowChart"></canvas>
            </div>
        </div>

        <!-- ===== FILTERS ===== -->
        <div class="filters-bar">
            <input type="text" id="searchInput" placeholder="Search by note, amc..." value="<?php echo htmlspecialchars($filter_search); ?>">
            <select id="categoryFilter">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select id="walletFilter">
                <option value="">All Wallets</option>
                <option value="default" <?php echo $filter_wallet == 'default' ? 'selected' : ''; ?>>Default</option>
                <option value="cash" <?php echo $filter_wallet == 'cash' ? 'selected' : ''; ?>>Cash</option>
            </select>
            <select id="timeFilter">
                <option value="">All Time</option>
                <option value="today">Today</option>
                <option value="week">This Week</option>
                <option value="month">This Month</option>
            </select>
            <button class="filter-btn" id="applyFilters">Apply</button>
            <button class="filter-btn reset" id="resetFilters">Reset</button>
        </div>

        <!-- ===== ACTION BUTTONS ===== -->
        <div class="action-buttons">
            <button class="btn-action primary" onclick="window.location.href='add_expense.php'"><i class="fas fa-plus"></i> Add</button>
            <button class="btn-action"><i class="fas fa-list"></i> List</button>
            <button class="btn-action"><i class="fas fa-th"></i> Grid</button>
            <button class="btn-action"><i class="fas fa-file-import"></i> Import</button>
            <button class="btn-action"><i class="fas fa-file-export"></i> Export</button>
        </div>

        <!-- ===== TABLE ===== -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Note</th>
                        <th>Wallet</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="expensesBody">
                    <?php if (!empty($expenses)): ?>
                        <?php foreach ($expenses as $exp): ?>
                            <tr>
                                <td><span class="category-badge"><?php echo htmlspecialchars($exp['category_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($exp['description'] ?: '—'); ?></td>
                                <td>Default</td>
                                <td class="amount-expense">-₹<?php echo number_format($exp['amount'], 2); ?></td>
                                <td><?php echo date('d M Y', strtotime($exp['expense_date'])); ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <button onclick="editExpense(<?php echo $exp['id']; ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                        <button class="delete-btn" data-id="<?php echo $exp['id']; ?>" title="Delete"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No transactions found. <a href="add_expense.php" style="color:var(--primary);">Add your first transaction</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-footer">
                <span>Showing 1 to <?php echo count($expenses); ?> of <?php echo count($expenses); ?> transactions</span>
                <div class="summary-stats">
                    <span class="stat">Exp: <span class="val expense">₹<?php echo number_format($total_expenses, 2); ?></span></span>
                    <span class="stat">Inc: <span class="val income">₹<?php echo number_format($total_income, 2); ?></span></span>
                    <span class="stat">Net: <span class="val net">₹<?php echo number_format($total_income - $total_expenses, 2); ?></span></span>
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

    // ===== CASH FLOW CHART =====
    const chartCtx = document.getElementById('cashFlowChart');
    if (chartCtx) {
        const chartLabels = <?php echo json_encode(array_column($daily_data, 'date')); ?>;
        const chartExpenses = <?php echo json_encode(array_column($daily_data, 'total')); ?>;
        const chartIncome = <?php echo json_encode(array_column($income_data, 'amount')); ?>;
        
        // Merge data points
        const allDates = [...new Set([...chartLabels, ...<?php echo json_encode(array_column($income_data, 'date')); ?>])].sort();
        
        new Chart(chartCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($daily_data, 'date')); ?>,
                datasets: [
                    {
                        label: 'Expense',
                        data: <?php echo json_encode(array_column($daily_data, 'total')); ?>,
                        backgroundColor: 'rgba(225, 112, 85, 0.6)',
                        borderColor: '#e17055',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Income',
                        data: function() {
                            // Map income to matching dates
                            const expenseDates = <?php echo json_encode(array_column($daily_data, 'date')); ?>;
                            const incomeData = <?php echo json_encode($income_data); ?>;
                            const incomeMap = {};
                            incomeData.forEach(item => {
                                incomeMap[item.date] = item.amount;
                            });
                            return expenseDates.map(date => incomeMap[date] || 0);
                        }(),
                        backgroundColor: 'rgba(0, 184, 148, 0.6)',
                        borderColor: '#00b894',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: 'var(--text-secondary)',
                            font: { family: "'Inter', sans-serif" },
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                        ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" }, maxTicksLimit: 15 }
                    }
                }
            }
        });
    }

    // ===== APPLY FILTERS =====
    document.getElementById('applyFilters').addEventListener('click', function() {
        const search = document.getElementById('searchInput').value;
        const category = document.getElementById('categoryFilter').value;
        const wallet = document.getElementById('walletFilter').value;
        const time = document.getElementById('timeFilter').value;
        
        let url = 'view_expenses.php?';
        if (search) url += 'search=' + encodeURIComponent(search) + '&';
        if (category) url += 'category=' + category + '&';
        if (wallet) url += 'wallet=' + wallet + '&';
        if (time) url += 'time=' + time + '&';
        
        window.location.href = url.slice(0, -1);
    });

    document.getElementById('resetFilters').addEventListener('click', function() {
        window.location.href = 'view_expenses.php';
    });

    // ===== DELETE EXPENSE =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this transaction?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);
                fetch('view_expenses.php', { method: 'POST', body: formData })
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

// ===== EDIT EXPENSE =====
function editExpense(id) {
    window.location.href = 'edit_expense.php?id=' + id;
}
</script>

</body>
</html>