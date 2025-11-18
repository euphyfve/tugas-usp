<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php require '../admin/navbar.php'; ?>
    <div class="container py-5">
        <h1>Selamat datang, <?php echo htmlspecialchars($_SESSION['user'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?>!</h1>
        <p class="lead">Gunakan menu di atas untuk mengelola tiket, transaksi, dan pesanan.</p>
    </div>
</body>

</html>