<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$stmt = $conn->query('SELECT id, flight_code, origin, destination, depart_date, depart_time, price, seats FROM tickets ORDER BY depart_date ASC, depart_time ASC');
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tickets | Alpin E-Ticketing</title>
    <?php require '../includes/bootstrap.php'; ?>
    <style>
        .ticket-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .ticket-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
        }
    </style>
</head>

<body>
    <?php require 'navbar.php'; ?>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Penerbangan Tersedia</h2>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
        </div>
        <?php if (empty($tickets)): ?>
            <div class="alert alert-info">Belum ada tiket tersedia saat ini.</div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($tickets as $ticket): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 ticket-card">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge badge-primary"><?php echo htmlspecialchars($ticket['flight_code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <small class="text-muted"><?php echo htmlspecialchars($ticket['depart_date'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </div>
                                <h5 class="card-title">
                                    <?php echo htmlspecialchars($ticket['origin'], ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="text-muted">&rarr;</span>
                                    <?php echo htmlspecialchars($ticket['destination'], ENT_QUOTES, 'UTF-8'); ?>
                                </h5>
                                <p class="mb-1">Jam berangkat: <strong><?php echo htmlspecialchars(substr($ticket['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></strong></p>
                                <p class="mb-1">Kursi tersedia: <strong><?php echo (int) $ticket['seats']; ?></strong></p>
                                <p class="text-primary font-weight-bold mb-4">Harga: Rp <?php echo number_format((float) $ticket['price'], 0, ',', '.'); ?></p>
                                <div class="mt-auto">
                                    <a href="order.php?ticket_id=<?php echo (int) $ticket['id']; ?>" class="btn btn-block btn-primary">Pesan Tiket</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>
