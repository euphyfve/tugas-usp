<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php require 'navbar.php'; ?>
    <div class="container py-5">
        <h1>Halo, <?php echo htmlspecialchars($_SESSION['user'] ?? 'Customer', ENT_QUOTES, 'UTF-8'); ?>!</h1>
        <p class="lead">Silakan pilih menu Tickets untuk memesan penerbangan atau Transactions untuk melihat status pembayaran.</p>
    </div>
</body>

</html>
