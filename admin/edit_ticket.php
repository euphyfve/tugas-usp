<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: tickets.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, flight_code, origin, destination, depart_date, depart_time, price, seats FROM tickets WHERE id = :id');
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    header('Location: tickets.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticket['flight_code'] = trim($_POST['flight_code'] ?? '');
    $ticket['origin'] = trim($_POST['origin'] ?? '');
    $ticket['destination'] = trim($_POST['destination'] ?? '');
    $ticket['depart_date'] = $_POST['depart_date'] ?? '';
    $ticket['depart_time'] = $_POST['depart_time'] ?? '';
    $ticket['price'] = $_POST['price'] ?? '';
    $ticket['seats'] = $_POST['seats'] ?? '';

    if ($ticket['flight_code'] === '') {
        $errors['flight_code'] = 'Flight code wajib diisi.';
    }
    if ($ticket['origin'] === '') {
        $errors['origin'] = 'Origin wajib diisi.';
    }
    if ($ticket['destination'] === '') {
        $errors['destination'] = 'Destination wajib diisi.';
    }
    if ($ticket['depart_date'] === '') {
        $errors['depart_date'] = 'Tanggal keberangkatan wajib diisi.';
    }
    if ($ticket['depart_time'] === '') {
        $errors['depart_time'] = 'Waktu keberangkatan wajib diisi.';
    }

    if ($ticket['price'] === '' || filter_var($ticket['price'], FILTER_VALIDATE_FLOAT) === false) {
        $errors['price'] = 'Harga harus berupa angka.';
    }

    if ($ticket['seats'] === '' || filter_var($ticket['seats'], FILTER_VALIDATE_INT) === false) {
        $errors['seats'] = 'Jumlah kursi harus berupa angka.';
    }

    if (empty($errors)) {
        $updateStmt = $conn->prepare('UPDATE tickets SET flight_code = :flight_code, origin = :origin, destination = :destination, depart_date = :depart_date, depart_time = :depart_time, price = :price, seats = :seats WHERE id = :id');
        $updateStmt->execute([
            ':flight_code' => $ticket['flight_code'],
            ':origin' => $ticket['origin'],
            ':destination' => $ticket['destination'],
            ':depart_date' => $ticket['depart_date'],
            ':depart_time' => $ticket['depart_time'],
            ':price' => $ticket['price'],
            ':seats' => $ticket['seats'],
            ':id' => $ticket['id']
        ]);

        header('Location: tickets.php?status=updated');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Ticket</title>
    <?php require '../includes/bootstrap.php'; ?>
</head>

<body>
    <?php
    $currentPageName = 'tickets.php';
    require '../admin/navbar.php';
    ?>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">Edit Ticket</h2>
                    <a href="tickets.php" class="btn btn-outline-secondary">Kembali</a>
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
                        <label for="flight_code">Flight Code</label>
                        <input type="text" class="form-control" id="flight_code" name="flight_code" value="<?php echo htmlspecialchars($ticket['flight_code'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="origin">Origin</label>
                        <input type="text" class="form-control" id="origin" name="origin" value="<?php echo htmlspecialchars($ticket['origin'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="destination">Destination</label>
                        <input type="text" class="form-control" id="destination" name="destination" value="<?php echo htmlspecialchars($ticket['destination'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="depart_date">Departure Date</label>
                            <input type="date" class="form-control" id="depart_date" name="depart_date" value="<?php echo htmlspecialchars($ticket['depart_date'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="depart_time">Departure Time</label>
                            <input type="time" class="form-control" id="depart_time" name="depart_time" value="<?php echo htmlspecialchars($ticket['depart_time'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="price">Price (Rp)</label>
                            <input type="number" min="0" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($ticket['price'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="seats">Seats</label>
                            <input type="number" min="1" class="form-control" id="seats" name="seats" value="<?php echo htmlspecialchars($ticket['seats'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Ticket</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
