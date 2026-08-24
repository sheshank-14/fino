<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

// We'll use html2canvas + jsPDF in client-side for simplicity.
// This PHP file just serves as a redirect to the view page with a parameter.
// In a real app, you'd use a library like TCPDF.
// For this demo, we'll use JavaScript on the client side.
// So this file can just output a message or redirect.
header('Location: view_expenses.php');
exit;
?>