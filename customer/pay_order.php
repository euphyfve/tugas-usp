<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$orderStmt = $conn->prepare('SELECT o.id, o.passenger_name, o.qty, o.total, o.status, t.flight_code, t.origin, t.destination, t.depart_date, t.depart_time FROM orders o INNER JOIN tickets t ON t.id = o.ticket_id WHERE o.id = :id AND o.user_id = :user_id');
$orderStmt->execute([
    ':id' => $orderId,
    ':user_id' => $_SESSION['user_id'],
]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order || $order['status'] !== 'pending') {
    header('Location: orders.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        $errors['payment_proof'] = 'Bukti pembayaran wajib diunggah.';
    } else {
        $uploadDir = realpath(__DIR__ . '/../uploads');
        if ($uploadDir === false) {
            $uploadDir = __DIR__ . '/../uploads';
        }
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $paymentsDir = $uploadDir . '/payments';
        if (!is_dir($paymentsDir)) {
            mkdir($paymentsDir, 0775, true);
        }

        $originalName = $_FILES['payment_proof']['name'];
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $safeExtension = preg_replace('/[^a-zA-Z0-9]/', '', $extension);
        $filename = 'payment_' . time() . '_' . $order['id'] . '_' . random_int(1000, 9999);
        $finalPath = $paymentsDir . '/' . $filename . ($safeExtension ? '.' . strtolower($safeExtension) : '');
        $relativePath = 'uploads/payments/' . basename($finalPath);

        if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $finalPath)) {
            $errors['payment_proof'] = 'Gagal menyimpan bukti pembayaran.';
        } else {
            try {
                $conn->beginTransaction();

                $transactionCheck = $conn->prepare('SELECT id FROM transactions WHERE order_id = :order_id');
                $transactionCheck->execute([':order_id' => $order['id']]);
                $transactionId = $transactionCheck->fetchColumn();

                if ($transactionId) {
                    $updateTransaction = $conn->prepare('UPDATE transactions SET payment_proof = :payment_proof, amount = :amount, status = :status WHERE id = :id');
                    $updateTransaction->execute([
                        ':payment_proof' => $relativePath,
                        ':amount' => $order['total'],
                        ':status' => 'waiting',
                        ':id' => $transactionId
                    ]);
                } else {
                    $insertTransaction = $conn->prepare('INSERT INTO transactions (order_id, payment_proof, amount, status) VALUES (:order_id, :payment_proof, :amount, :status)');
                    $insertTransaction->execute([
                        ':order_id' => $order['id'],
                        ':payment_proof' => $relativePath,
                        ':amount' => $order['total'],
                        ':status' => 'waiting'
                    ]);
                }

                $updateOrder = $conn->prepare('UPDATE orders SET status = :status WHERE id = :id');
                $updateOrder->execute([
                    ':status' => 'paid',
                    ':id' => $order['id']
                ]);

                $conn->commit();
                $success = true;
            } catch (PDOException $e) {
                $conn->rollBack();
                error_log('Payment upload failed: ' . $e->getMessage());
                $errors['general'] = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bayar Pesanan | Alpin E-Ticketing</title>
    <?php require '../includes/bootstrap.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <?php require 'navbar.php'; ?>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h3 class="mb-1">Bayar Pesanan</h3>
                                <p class="mb-0 text-muted">Flight <?php echo htmlspecialchars($order['flight_code'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <a href="orders.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
                        </div>
                        <div class="bg-light rounded p-3 mb-4">
                            <p class="mb-1">Rute: <strong><?php echo htmlspecialchars($order['origin'] . ' → ' . $order['destination'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
                            <p class="mb-1">Tanggal: <strong><?php echo htmlspecialchars($order['depart_date'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
                            <p class="mb-1">Waktu: <strong><?php echo htmlspecialchars(substr($order['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></strong></p>
                            <p class="mb-0">Total: <strong>Rp <?php echo number_format((float) $order['total'], 0, ',', '.'); ?></strong></p>
                        </div>
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $message): ?>
                                        <li><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <form method="post" enctype="multipart/form-data" novalidate>
                            <div class="form-group">
                                <label for="payment_proof">Upload Bukti Pembayaran</label>
                                <input type="file" class="form-control-file" id="payment_proof" name="payment_proof" accept="image/*,.pdf" required>
                                <small class="text-muted">Format gambar atau PDF, maksimal 5MB.</small>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Kirim Bukti Pembayaran</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <audio id="success-audio" src="../assets/success.mp3" preload="auto"></audio>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if ($success): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const audio = document.getElementById('success-audio');
                Swal.fire({
                    toast: true,
                    icon: 'success',
                    title: 'Pesanan Berhasil',
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    didOpen: () => {
                        audio.play().catch(() => {});
                    }
                }).then(() => {
                    window.location.href = 'orders.php?status=payment_success';
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>
