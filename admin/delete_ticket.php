<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tickets.php');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    header('Location: tickets.php?status=delete_failed');
    exit;
}

try {
    $stmt = $conn->prepare('DELETE FROM tickets WHERE id = :id');
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        header('Location: tickets.php?status=delete_failed');
        exit;
    }

    header('Location: tickets.php?status=deleted');
    exit;
} catch (PDOException $e) {
    error_log('Delete ticket failed: ' . $e->getMessage());
    header('Location: tickets.php?status=delete_failed');
    exit;
}
