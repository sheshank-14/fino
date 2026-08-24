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

// Get categories
$categories = getCategories($user_id);

// Handle AJAX add/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    $color = $_POST['color'] ?? '#6c5ce7';
    
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $name, $type, $color])) {
                logActivity($user_id, 'Add Category', "Added category: $name");
                echo json_encode(['success' => true, 'message' => 'Category created successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add category.']);
            }
        } catch (PDOException $e) {
            // Show the actual error for debugging
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Category name is required.']);
    }
    exit;
}
}

// Get transaction counts for each category
$category_counts = [];
foreach ($categories as $cat) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM expenses WHERE user_id = ? AND category_id = ?");
    $stmt->execute([$user_id, $cat['id']]);
    $category_counts[$cat['id']] = $stmt->fetch()['total'] ?? 0;
}

// Predefined colors with names
$colors = [
    '#6c5ce7' => 'Purple',
    '#00b894' => 'Green',
    '#fdcb6e' => 'Yellow',
    '#e17055' => 'Red',
    '#74b9ff' => 'Blue',
    '#a29bfe' => 'Lavender',
    '#fd79a8' => 'Pink',
    '#00cec9' => 'Teal',
    '#f39c12' => 'Orange',
    '#2ecc71' => 'Lime',
    '#e74c3c' => 'Crimson',
    '#3498db' => 'Sky Blue',
    '#1abc9c' => 'Mint',
    '#9b59b6' => 'Violet',
    '#34495e' => 'Navy',
    '#e67e22' => 'Amber',
    '#27ae60' => 'Forest',
    '#2980b9' => 'Ocean',
    '#8e44ad' => 'Plum',
    '#2c3e50' => 'Charcoal'
];

$message = '';
$message_type = '';
if (isset($_GET['msg'])) {
    $message = $_GET['msg'] ?? '';
    $message_type = $_GET['type'] ?? 'success';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* =============================================
           DARK THEME – CATEGORIES PAGE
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

        /* ===== HEADER ===== */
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

        /* ===== CATEGORY LIST ===== */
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
        .table-container .color-dot {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
            border: 2px solid var(--card-border);
        }
        .table-container .type-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        .table-container .type-badge.expense {
            background: rgba(225,112,85,0.15);
            color: var(--danger);
        }
        .table-container .type-badge.income {
            background: rgba(0,184,148,0.15);
            color: var(--success);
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
           MODAL – ADD CATEGORY (ENHANCED)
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
            max-width: 540px;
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

        /* ===== ENHANCED COLOR PICKER ===== */
        .color-picker-section {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .color-preview {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 3px solid var(--card-border);
            flex-shrink: 0;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #fff;
        }
        .color-preview .preview-check {
            opacity: 0;
            transition: 0.3s;
        }
        .color-preview.has-color .preview-check {
            opacity: 1;
        }
        .color-picker-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            gap: 0.5rem;
        }
        .color-option {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 3px solid transparent;
            cursor: pointer;
            transition: 0.3s;
            position: relative;
            flex-shrink: 0;
        }
        .color-option:hover {
            transform: scale(1.2);
            z-index: 2;
        }
        .color-option.selected {
            border-color: var(--text);
            transform: scale(1.2);
            box-shadow: 0 0 0 3px var(--bg), 0 0 0 5px var(--primary);
            z-index: 2;
        }
        .color-option.selected::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            text-shadow: 0 0 4px rgba(0,0,0,0.5);
        }
        .color-label {
            font-size: 0.65rem;
            color: var(--text-secondary);
            text-align: center;
            margin-top: 0.2rem;
        }
        .color-option-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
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
            .color-picker-grid {
                grid-template-columns: repeat(8, 1fr);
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
            .page-header .btn-add-category { width: 100%; justify-content: center; }
            .modal-content { padding: 1.5rem; }
            .color-picker-section { flex-direction: column; align-items: stretch; }
            .color-preview { align-self: center; }
            .color-picker-grid { grid-template-columns: repeat(8, 1fr); }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .table-container th, .table-container td { padding: 0.4rem 0.6rem; font-size: 0.75rem; }
            .color-picker-grid { grid-template-columns: repeat(6, 1fr); }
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
        <li><a href="categories.php" class="active">Categories</a></li>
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
    <a href="recurring.php" class="tab">Recurring</a>
    <a href="reports.php" class="tab">Analytics</a>
    <a href="budget.php" class="tab">Budgets</a>
    <a href="Goals" class="tab">Goals</a>
    <a href="Investments" class="tab">Investments</a>
</div>

<!-- ===== PAGE WRAPPER ===== -->
<div class="page-wrapper">

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar-nav">
        <a href="wallets.php" class="nav-item"><i class="fas fa-wallet"></i> Wallets</a>
        <a href="categories.php" class="nav-item active"><i class="fas fa-tags"></i> Categories</a>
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

        <!-- ===== HEADER ===== -->
        <div class="page-header">
            <h2><i class="fas fa-tags" style="color:var(--primary);"></i> Categories</h2>
            <button class="btn-add-category" style="display:flex;align-items:center;gap:0.5rem;padding:0.5rem 1.2rem;border-radius:10px;border:none;background:var(--primary);color:#fff;font-weight:600;font-size:0.85rem;cursor:pointer;transition:0.3s;" id="openAddModal">
                <i class="fas fa-plus"></i> Add Category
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

        <!-- ===== TABLE ===== -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Transactions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="categoriesBody">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): 
                            $count = $category_counts[$cat['id']] ?? 0;
                            $color = $cat['color'] ?? '#6c5ce7';
                        ?>
                            <tr data-id="<?php echo $cat['id']; ?>">
                                <td>
                                    <span class="color-dot" style="background:<?php echo $color; ?>;"></span>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </td>
                                <td>
                                    <span class="type-badge <?php echo $cat['type'] ?? 'expense'; ?>">
                                        <?php echo ucfirst($cat['type'] ?? 'Expense'); ?>
                                    </span>
                                </td>
                                <td><?php echo $count; ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <?php if ($cat['user_id'] != 0): ?>
                                            <button class="delete-btn" data-id="<?php echo $cat['id']; ?>" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size:0.7rem;color:var(--text-secondary);">System</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-tags"></i>
                                    <p>No categories found. Create your first category!</p>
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
     ADD CATEGORY MODAL (ENHANCED)
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary);"></i> Add Category</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addCategoryForm">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" id="catName" placeholder="e.g. Groceries, Rent, Salary" required>
            </div>
            <div class="form-group">
                <label>Type</label>
                <select id="catType">
                    <option value="expense">Expense</option>
                    <option value="income">Income</option>
                </select>
            </div>
            <div class="form-group">
                <label>Color</label>
                <div class="color-picker-section">
                    <div class="color-preview" id="colorPreview" style="background:#6c5ce7;">
                        <i class="fas fa-check preview-check"></i>
                    </div>
                    <div class="color-picker-grid" id="colorPicker">
                        <?php foreach ($colors as $hex => $name): ?>
                            <div class="color-option-wrapper">
                                <div class="color-option <?php echo $hex === '#6c5ce7' ? 'selected' : ''; ?>" 
                                     style="background:<?php echo $hex; ?>;" 
                                     data-color="<?php echo $hex; ?>"
                                     title="<?php echo $name; ?>"></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <input type="hidden" id="selectedColor" value="#6c5ce7">
            </div>
            <button type="submit" class="btn-add"><i class="fas fa-save"></i> Add Category</button>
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

    // ===== ENHANCED COLOR PICKER =====
    const colorOptions = document.querySelectorAll('.color-option');
    const selectedColorInput = document.getElementById('selectedColor');
    const colorPreview = document.getElementById('colorPreview');

    colorOptions.forEach(function(option) {
        option.addEventListener('click', function() {
            // Update selection
            colorOptions.forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
            
            // Update hidden input
            const color = this.dataset.color;
            selectedColorInput.value = color;
            
            // Update preview
            colorPreview.style.background = color;
            colorPreview.classList.add('has-color');
        });
    });

    // ===== OPEN MODAL =====
    document.getElementById('openAddModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.add('active');
        document.getElementById('catName').focus();
        // Reset preview to default
        colorPreview.style.background = '#6c5ce7';
        colorPreview.classList.add('has-color');
        document.getElementById('selectedColor').value = '#6c5ce7';
        // Reset selection
        colorOptions.forEach(o => o.classList.remove('selected'));
        document.querySelector('.color-option[data-color="#6c5ce7"]').classList.add('selected');
    });

    // ===== CLOSE MODAL =====
    document.getElementById('closeModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.remove('active');
        document.getElementById('modalMsg').innerHTML = '';
        document.getElementById('addCategoryForm').reset();
    });

    // ===== CLOSE ON OUTSIDE CLICK =====
    document.getElementById('addModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
            document.getElementById('modalMsg').innerHTML = '';
            document.getElementById('addCategoryForm').reset();
        }
    });

    // ===== ADD CATEGORY =====
    document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const name = document.getElementById('catName').value.trim();
        const type = document.getElementById('catType').value;
        const color = document.getElementById('selectedColor').value;

        if (!name) {
            document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Category name is required.</div>';
            return;
        }

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('name', name);
        formData.append('type', type);
        formData.append('color', color);

        fetch('categories.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('modalMsg').innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + data.message + '</div>';
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> ' + data.message + '</div>';
                }
            })
            .catch(function() {
                document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error adding category.</div>';
            });
    });

    // ===== DELETE CATEGORY =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this category? This will NOT delete related expenses.')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('categories.php', { method: 'POST', body: formData })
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