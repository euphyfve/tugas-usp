<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$stmt = $conn->query('SELECT id, flight_code, origin, destination, depart_date, depart_time, price, seats FROM tickets ORDER BY created_at DESC');
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusMessage = '';
$statusClass = 'success';
if (!empty($_GET['status'])) {
    if ($_GET['status'] === 'created') {
        $statusMessage = 'Ticket berhasil ditambahkan.';
    } elseif ($_GET['status'] === 'updated') {
        $statusMessage = 'Ticket berhasil diperbarui.';
    } elseif ($_GET['status'] === 'deleted') {
        $statusMessage = 'Ticket berhasil dihapus.';
    } elseif ($_GET['status'] === 'delete_failed') {
        $statusMessage = 'Ticket gagal dihapus.';
        $statusClass = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tickets</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php
    $currentPageName = basename(__FILE__);
    require '../admin/navbar.php';
    ?>
    <div class="container table-responsive py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Daftar Tickets</h2>
            <a href="add_ticket.php" class="btn btn-success">Tambah Ticket</a>
        </div>
        <?php if ($statusMessage): ?>
            <div class="alert alert-<?php echo $statusClass; ?>" role="alert">
                <?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <table class="table table-bordered table-hover align-middle">
            <thead class="thead-dark">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Flight Code</th>
                    <th scope="col">Origin</th>
                    <th scope="col">Destination</th>
                    <th scope="col">Departure</th>
                    <th scope="col">Price</th>
                    <th scope="col">Seats</th>
                    <th scope="col" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr>
                        <td colspan="8" class="text-center">Belum ada data tiket.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $index => $ticket): ?>
                        <tr>
                            <th scope="row"><?php echo $index + 1; ?></th>
                            <td><?php echo htmlspecialchars($ticket['flight_code'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($ticket['origin'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($ticket['destination'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php echo htmlspecialchars($ticket['depart_date'], ENT_QUOTES, 'UTF-8'); ?>
                                <br>
                                <small class="text-muted"><?php echo htmlspecialchars(substr($ticket['depart_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?></small>
                            </td>
                            <td>Rp <?php echo number_format((float) $ticket['price'], 0, ',', '.'); ?></td>
                            <td><?php echo (int) $ticket['seats']; ?></td>
                            <td class="text-center">
                                <div class="btn-group" role="group" aria-label="Ticket actions">
                                    <a href="edit_ticket.php?id=<?php echo (int) $ticket['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form action="delete_ticket.php" method="post" class="d-inline" onsubmit="return confirm('Hapus ticket ini?');">
                                        <input type="hidden" name="id" value="<?php echo (int) $ticket['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>