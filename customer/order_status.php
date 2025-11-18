<?php
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require '../config/database.php';

header('Content-Type: application/json');

function mapStatusBadge(string $status): array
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

try {
    $stmt = $conn->prepare('SELECT id, status FROM orders WHERE user_id = :user_id');
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $payload = array_map(function ($row) {
        $badge = mapStatusBadge($row['status']);
        return [
            'id' => (int) $row['id'],
            'status' => $row['status'],
            'badgeText' => $badge['text'],
            'badgeClass' => $badge['class'],
            'canPay' => $row['status'] === 'pending'
        ];
    }, $rows);

    echo json_encode(['success' => true, 'orders' => $payload]);
} catch (PDOException $e) {
    error_log('Order status poll failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false]);
}
