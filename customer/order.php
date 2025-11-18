<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$ticketId = isset($_GET['ticket_id']) ? (int) $_GET['ticket_id'] : 0;
if ($ticketId <= 0) {
    header('Location: tickets.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, flight_code, origin, destination, depart_date, depart_time, price FROM tickets WHERE id = :id');
$stmt->bindParam(':id', $ticketId, PDO::PARAM_INT);
$stmt->execute();
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    header('Location: tickets.php');
    exit;
}

$errors = [];
$form = [
    'passenger_name' => '',
    'qty' => 1,
    'amount' => number_format((float) $ticket['price'], 0, '', '')
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['passenger_name'] = trim($_POST['passenger_name'] ?? '');
    $form['qty'] = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;

    if ($form['passenger_name'] === '') {
        $errors['passenger_name'] = 'Nama penumpang wajib diisi.';
    }

    if ($form['qty'] <= 0) {
        $errors['qty'] = 'Jumlah tiket minimal 1.';
    }

    $calculatedTotal = (float) $ticket['price'] * (int) $form['qty'];

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare('INSERT INTO orders (user_id, ticket_id, passenger_name, qty, total, status) VALUES (:user_id, :ticket_id, :passenger_name, :qty, :total, :status)');
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':ticket_id' => $ticket['id'],
                ':passenger_name' => $form['passenger_name'],
                ':qty' => $form['qty'],
                ':total' => $calculatedTotal,
                ':status' => 'pending'
            ]);

            header('Location: orders.php?status=created');
            exit;
        } catch (PDOException $e) {
            error_log('Order insertion failed: ' . $e->getMessage());
            $errors['general'] = 'Terjadi kesalahan, silakan coba lagi.';
        }
    }

    $form['amount'] = $calculatedTotal;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Ticket | Alpin E-Ticketing</title>
    <?php require '../includes/bootstrap.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <?php require 'navbar.php'; ?>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h3 class="mb-1">Pesan Ticket</h3>
                                <p class="mb-0 text-muted">Penerbangan <?php echo htmlspecialchars($ticket['flight_code'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <a href="tickets.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
                        </div>
                        <div class="bg-light rounded p-3 mb-4">
                            <p class="mb-1">Rute: <strong><?php echo htmlspecialchars($ticket['origin'] . ' → ' . $ticket['destination'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
                            <p class="mb-1">Tanggal: <strong><?php echo htmlspecialchars($ticket['depart_date'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
                            <p class="mb-0">Waktu: <strong><?php echo htmlspecialchars(substr($ticket['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></strong></p>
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
                        <form method="post" novalidate>
                            <div class="form-group">
                                <label for="passenger_name">Nama Penumpang</label>
                                <input type="text" class="form-control" id="passenger_name" name="passenger_name" value="<?php echo htmlspecialchars($form['passenger_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="qty">Jumlah Tiket</label>
                                    <input type="number" min="1" class="form-control" id="qty" name="qty" value="<?php echo (int) $form['qty']; ?>" required>
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="amount">Total Pembayaran (Rp)</label>
                                    <input type="text" class="form-control" id="amount" name="amount" value="<?php echo number_format((float) $ticket['price'] * (int) $form['qty'], 0, ',', '.'); ?>" readonly>
                                    <small class="form-text text-muted">Total dihitung otomatis berdasarkan jumlah tiket.</small>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Pesan Sekarang</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const qtyInput = document.getElementById('qty');
        const amountInput = document.getElementById('amount');
        const basePrice = <?php echo (float) $ticket['price']; ?>;

        function formatRupiah(value) {
            return new Intl.NumberFormat('id-ID').format(value);
        }

        function updateTotal() {
            const qty = parseInt(qtyInput.value, 10) || 0;
            const total = basePrice * qty;
            amountInput.value = `Rp ${formatRupiah(total)}`;
        }

        qtyInput.addEventListener('input', updateTotal);
        document.addEventListener('DOMContentLoaded', updateTotal);
    </script>
</body>

</html>
