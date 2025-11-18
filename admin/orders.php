<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$stmt = $conn->query('SELECT o.id, o.passenger_name, o.qty, o.total, o.status, o.created_at, u.username, u.name, t.flight_code, t.origin, t.destination, t.depart_date, t.depart_time FROM orders o INNER JOIN users u ON u.id = o.user_id INNER JOIN tickets t ON t.id = o.ticket_id ORDER BY o.created_at DESC');
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function adminStatusBadge(string $status): array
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
    <title>Orders | Admin</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php
    $currentPageName = basename(__FILE__);
    require '../admin/navbar.php';
    ?>
    <div class="container py-5">
        <h2 class="mb-4">Daftar Pesanan</h2>
        <?php if (empty($orders)): ?>
            <div class="alert alert-info">Belum ada pesanan.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Order Info</th>
                            <th>Customer</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $index => $order): ?>
                            <?php $badge = adminStatusBadge($order['status']); ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['flight_code'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <small><?php echo htmlspecialchars($order['origin'] . ' → ' . $order['destination'], ENT_QUOTES, 'UTF-8'); ?></small><br>
                                    <small><?php echo htmlspecialchars($order['depart_date'], ENT_QUOTES, 'UTF-8'); ?> • <?php echo htmlspecialchars(substr($order['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['name'] ?: $order['username'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <small>@<?php echo htmlspecialchars($order['username'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td><?php echo (int) $order['qty']; ?></td>
                                <td>Rp <?php echo number_format((float) $order['total'], 0, ',', '.'); ?></td>
                                <td><span class="<?php echo $badge['class']; ?>"><?php echo $badge['text']; ?></span></td>
                                <td><?php echo htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>
