<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$statusMessage = '';
$statusClass = 'success';
if (!empty($_GET['status'])) {
    if ($_GET['status'] === 'created') {
        $statusMessage = 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.';
    } elseif ($_GET['status'] === 'payment_success') {
        $statusMessage = 'Bukti pembayaran berhasil diunggah.';
    } elseif ($_GET['status'] === 'payment_failed') {
        $statusMessage = 'Bukti pembayaran gagal diunggah. Coba lagi.';
        $statusClass = 'danger';
    }
}

$stmt = $conn->prepare('SELECT o.id, o.passenger_name, o.qty, o.total, o.status, o.created_at, t.flight_code, t.origin, t.destination, t.depart_date, t.depart_time FROM orders o INNER JOIN tickets t ON t.id = o.ticket_id WHERE o.user_id = :user_id ORDER BY o.created_at DESC');
$stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getStatusBadge(string $status): array
{
    switch ($status) {
        case 'paid':
            return ['text' => 'Menunggu Konfirmasi', 'class' => 'badge badge-info'];
        case 'confirmed':
            return ['text' => 'Terkonfirmasi', 'class' => 'badge badge-success'];
        case 'cancelled':
            return ['text' => 'Dibatalkan', 'class' => 'badge badge-danger'];
        case 'pending':
        default:
            return ['text' => 'Belum Dibayar', 'class' => 'badge badge-warning'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya | Alpin E-Ticketing</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php require 'navbar.php'; ?>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Pesanan Saya</h2>
            <a href="tickets.php" class="btn btn-outline-primary btn-sm">Pesan Tiket Baru</a>
        </div>
        <?php if ($statusMessage): ?>
            <div class="alert alert-<?php echo $statusClass; ?>" role="alert">
                <?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <?php if (empty($orders)): ?>
            <div class="alert alert-info">Belum ada pesanan. Mulai dengan memilih tiket.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Flight</th>
                            <th>Penumpang</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $index => $order): ?>
                            <?php $badge = getStatusBadge($order['status']); ?>
                            <tr data-order-id="<?php echo (int) $order['id']; ?>">
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['flight_code'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <small><?php echo htmlspecialchars($order['origin'] . ' → ' . $order['destination'], ENT_QUOTES, 'UTF-8'); ?></small><br>
                                    <small><?php echo htmlspecialchars($order['depart_date'], ENT_QUOTES, 'UTF-8'); ?> • <?php echo htmlspecialchars(substr($order['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($order['passenger_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $order['qty']; ?></td>
                                <td>Rp <?php echo number_format((float) $order['total'], 0, ',', '.'); ?></td>
                                <td><span class="order-status <?php echo $badge['class']; ?>"><?php echo $badge['text']; ?></span></td>
                                <td class="order-action">
                                    <?php if ($order['status'] === 'pending'): ?>
                                        <a href="pay_order.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-sm btn-primary">Bayar</a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const POLL_INTERVAL = 5000;

            async function fetchStatuses() {
                try {
                    const response = await fetch('order_status.php', { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) {
                        return;
                    }
                    const payload = await response.json();
                    if (!payload.success || !Array.isArray(payload.orders)) {
                        return;
                    }

                    payload.orders.forEach((order) => {
                        const row = document.querySelector(`[data-order-id="${order.id}"]`);
                        if (!row) {
                            return;
                        }

                        const badgeEl = row.querySelector('.order-status');
                        if (badgeEl) {
                            badgeEl.textContent = order.badgeText;
                            badgeEl.className = `order-status ${order.badgeClass}`;
                        }

                        const actionCell = row.querySelector('.order-action');
                        if (actionCell) {
                            if (order.canPay) {
                                actionCell.innerHTML = `<a href="pay_order.php?id=${order.id}" class="btn btn-sm btn-primary">Bayar</a>`;
                            } else {
                                actionCell.innerHTML = '<span class="text-muted">-</span>';
                            }
                        }
                    });
                } catch (error) {
                    console.error('Status polling failed', error);
                }
            }

            fetchStatuses();
            setInterval(fetchStatuses, POLL_INTERVAL);
        });
    </script>
</body>

</html>
