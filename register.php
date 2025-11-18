<?php
require 'config/database.php';
session_start();

if (!empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'customer') {
        header('Location: customer/dashboard.php');
    } elseif ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$errors = [];
$form = [
    'username' => '',
    'name' => '',
    'password' => '',
    'confirm_password' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['username'] = trim($_POST['username'] ?? '');
    $form['name'] = trim($_POST['name'] ?? '');
    $form['password'] = $_POST['password'] ?? '';
    $form['confirm_password'] = $_POST['confirm_password'] ?? '';

    if ($form['username'] === '') {
        $errors['username'] = 'Username wajib diisi.';
    }

    if ($form['name'] === '') {
        $errors['name'] = 'Nama lengkap wajib diisi.';
    }

    if (strlen($form['password']) < 6) {
        $errors['password'] = 'Password minimal 6 karakter.';
    }

    if ($form['password'] !== $form['confirm_password']) {
        $errors['confirm_password'] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        try {
            $checkStmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
            $checkStmt->execute([':username' => $form['username']]);
            if ($checkStmt->fetchColumn() > 0) {
                $errors['username'] = 'Username sudah digunakan.';
            } else {
                $passwordHash = hash('sha256', $form['password']);
                $stmt = $conn->prepare('INSERT INTO users (username, password, name, role) VALUES (:username, :password, :name, :role)');
                $stmt->execute([
                    ':username' => $form['username'],
                    ':password' => $passwordHash,
                    ':name' => $form['name'],
                    ':role' => 'customer'
                ]);

                $_SESSION['user_id'] = $conn->lastInsertId();
                $_SESSION['user'] = $form['username'];
                $_SESSION['role'] = 'customer';

                header('Location: customer/dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Registration failed: ' . $e->getMessage());
            $errors['general'] = 'Terjadi kesalahan. Coba lagi nanti.';
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://fonts.googleapis.com/css?family=Roboto:300,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/login/fonts/icomoon/style.css">
    <link rel="stylesheet" href="assets/login/css/owl.carousel.min.css">
    <link rel="stylesheet" href="assets/login/css/style.css">
    <title>Register | Alpin E-Ticketing</title>
</head>

<body>
    <?php include 'includes/bootstrap.php'; ?>
    <div class="content">
        <div class="container">
            <div class="row">
                <div class="col-md-6 order-md-2">
                    <img src="assets/pesawat.svg" alt="Image" class="img-fluid">
                </div>
                <div class="col-md-6 contents">
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="mb-4">
                                <h3>Buat Akun <strong>Alpin E-Ticketing</strong></h3>
                                <p class="mb-4">Sudah punya akun? <a href="index.php">Masuk di sini</a>.</p>
                            </div>
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $message): ?>
                                            <li><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" novalidate>
                                <div class="form-group first">
                                    <label for="username">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="name">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($form['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="password">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <div class="form-group last mb-4">
                                    <label for="confirm_password">Konfirmasi Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <input type="submit" value="Daftar" class="btn text-white btn-block btn-primary">
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>
