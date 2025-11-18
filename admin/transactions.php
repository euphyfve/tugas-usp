<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$statusMessage = '';
$statusClass = 'success';
if (!empty($_GET['status'])) {
    if ($_GET['status'] === 'approved') {
        $statusMessage = 'Transaksi berhasil diterima.';
    } elseif ($_GET['status'] === 'rejected') {
        $statusMessage = 'Transaksi ditolak.';
    } elseif ($_GET['status'] === 'error') {
        $statusMessage = 'Gagal memproses transaksi.';
        $statusClass = 'danger';
    }
}

$stmt = $conn->query('SELECT tr.id, tr.payment_proof, tr.status AS transaction_status, tr.amount, tr.created_at,
                              o.id AS order_id, o.status AS order_status, o.passenger_name, o.qty, o.total,
                              t.flight_code, t.origin, t.destination, t.depart_date, t.depart_time,
                              u.username, u.name
                       FROM transactions tr
                       INNER JOIN orders o ON o.id = tr.order_id
                       INNER JOIN tickets t ON t.id = o.ticket_id
                       INNER JOIN users u ON u.id = o.user_id
                       ORDER BY tr.created_at DESC');
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

function transactionBadge(string $status): array
{
    switch ($status) {
        case 'verified':
            return ['text' => 'Terverifikasi', 'class' => 'badge badge-success'];
        case 'rejected':
            return ['text' => 'Ditolak', 'class' => 'badge badge-danger'];
        case 'waiting':
        default:
            return ['text' => 'Menunggu Review', 'class' => 'badge badge-info'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions | Admin</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php
    $currentPageName = basename(__FILE__);
    require '../admin/navbar.php';
    ?>
    <div class="container py-5">
        <h2 class="mb-4">Verifikasi Pembayaran</h2>
        <?php if ($statusMessage): ?>
            <div class="alert alert-<?php echo $statusClass; ?>" role="alert">
                <?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <?php if (empty($transactions)): ?>
            <div class="alert alert-info">Belum ada transaksi pembayaran.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Bukti Pembayaran</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $index => $trx): ?>
                            <?php $badge = transactionBadge($trx['transaction_status']); ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div><strong>Order #<?php echo (int) $trx['order_id']; ?></strong></div>
                                    <div><?php echo htmlspecialchars($trx['flight_code'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <small><?php echo htmlspecialchars($trx['origin'] . ' → ' . $trx['destination'], ENT_QUOTES, 'UTF-8'); ?></small><br>
                                    <small><?php echo htmlspecialchars($trx['depart_date'], ENT_QUOTES, 'UTF-8'); ?> • <?php echo htmlspecialchars(substr($trx['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($trx['name'] ?: $trx['username'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <small>@<?php echo htmlspecialchars($trx['username'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td><?php echo (int) $trx['qty']; ?></td>
                                <td>Rp <?php echo number_format((float) $trx['total'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if (!empty($trx['payment_proof'])): ?>
                                        <a href="../<?php echo htmlspecialchars($trx['payment_proof'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat Bukti</a>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak ada bukti</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="<?php echo $badge['class']; ?>"><?php echo $badge['text']; ?></span></td>
                                <td>
                                    <?php if ($trx['transaction_status'] === 'waiting'): ?>
                                        <form action="handle_transaction.php" method="post" class="d-inline">
                                            <input type="hidden" name="transaction_id" value="<?php echo (int) $trx['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Terima pembayaran ini?');">Terima</button>
                                        </form>
                                        <form action="handle_transaction.php" method="post" class="d-inline">
                                            <input type="hidden" name="transaction_id" value="<?php echo (int) $trx['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tolak pembayaran ini?');">Tolak</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak ada aksi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>
