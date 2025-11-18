<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: transactions.php');
    exit;
}

require '../config/database.php';

$transactionId = isset($_POST['transaction_id']) ? (int) $_POST['transaction_id'] : 0;
$action = $_POST['action'] ?? '';

if ($transactionId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    header('Location: transactions.php?status=error');
    exit;
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('SELECT id, order_id FROM transactions WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $transactionId]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        $conn->rollBack();
        header('Location: transactions.php?status=error');
        exit;
    }

    if ($action === 'approve') {
        $updateTransaction = $conn->prepare('UPDATE transactions SET status = :status WHERE id = :id');
        $updateTransaction->execute([
            ':status' => 'verified',
            ':id' => $transaction['id']
        ]);

        $updateOrder = $conn->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $updateOrder->execute([
            ':status' => 'confirmed',
            ':id' => $transaction['order_id']
        ]);

        $conn->commit();
        header('Location: transactions.php?status=approved');
        exit;
    }

    if ($action === 'reject') {
        $updateTransaction = $conn->prepare('UPDATE transactions SET status = :status WHERE id = :id');
        $updateTransaction->execute([
            ':status' => 'rejected',
            ':id' => $transaction['id']
        ]);

        $updateOrder = $conn->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $updateOrder->execute([
            ':status' => 'cancelled',
            ':id' => $transaction['order_id']
        ]);

        $conn->commit();
        header('Location: transactions.php?status=rejected');
        exit;
    }

    $conn->rollBack();
    header('Location: transactions.php?status=error');
} catch (PDOException $e) {
    $conn->rollBack();
    error_log('Handle transaction failed: ' . $e->getMessage());
    header('Location: transactions.php?status=error');
    exit;
}
