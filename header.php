<?php
if (!isset($_SESSION)) session_start();
$current_page = basename($_SERVER['PHP_SELF']);
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fino Crete - Expense Tracker</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- ====== CSS Loading ====== -->
    <!-- Base styles (always loaded) -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Page-specific styles (conditional) -->
<?php
$current_page = basename($_SERVER['PHP_SELF']);
if ($current_page == 'index.php' || $current_page == 'login.php') {
    // Landing page – load index.css
    echo '<link rel="stylesheet" href="assets/css/index.css">';
} elseif ($current_page == 'add_expense.php') {
    // Add Expense page – load dashboard.css + add-expense.css
    echo '<link rel="stylesheet" href="assets/css/dashboard.css">';
    echo '<link rel="stylesheet" href="assets/css/add-expense.css">';
} else {
    // All other pages (dashboard, view_expenses, categories, etc.) – load dashboard.css
    echo '<link rel="stylesheet" href="assets/css/dashboard.css">';
}
?>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <a href="dashboard.php" class="nav-brand">
            <i class="fas fa-wallet"></i> Fino Crete
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>
        <ul class="nav-menu" id="navMenu">
            <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
            </li>
            <li class="<?php echo $current_page == 'add_expense.php' ? 'active' : ''; ?>">
                <a href="add_expense.php"><i class="fas fa-plus-circle"></i> Add Expense</a>
            </li>
            <li class="<?php echo $current_page == 'view_expenses.php' ? 'active' : ''; ?>">
                <a href="view_expenses.php"><i class="fas fa-list"></i> Expenses</a>
            </li>
            <li class="<?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">
                <a href="categories.php"><i class="fas fa-tags"></i> Categories</a>
            </li>
            <li class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
            </li>
            <li class="<?php echo $current_page == 'income.php' ? 'active' : ''; ?>">
    <a href="income.php"><i class="fas fa-money-bill-wave"></i> Income</a>
</li>
<li class="<?php echo $current_page == 'budget.php' ? 'active' : ''; ?>">
    <a href="budget.php"><i class="fas fa-chart-line"></i> Budget</a>
</li>

            <li class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <li><a href="admin/dashboard.php"><i class="fas fa-shield-alt"></i> Admin</a></li>
            <?php endif; ?>
            <li>
                <button id="themeToggle" class="theme-btn" aria-label="Toggle dark mode">
                    <i class="fas fa-moon"></i>
                </button>
            </li>
            
            <li><a href="logout.php" class="nav-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        
    </div>
</nav>

<?php
// Display flash messages
if (isset($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $key => $msg) {
        echo "<div class='flash-message flash-$key'>$msg</div>";
    }
    unset($_SESSION['flash']);
}
?>
<main class="main-content">