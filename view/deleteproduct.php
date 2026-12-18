<?php

if (!defined('APP_LOADED')) {
    header('Location: ../index.php?page=listview');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('warning', 'Invalid delete request.');
    redirect('index.php?page=listview');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Invalid form token. Please try again.');
    redirect('index.php?page=listview');
}

$productId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($productId === false || $productId <= 0) {
    set_flash('danger', 'Invalid product ID.');
    redirect('index.php?page=listview');
}

$stmt = null;
try {
    $stmt = $connection->prepare('DELETE FROM TblProducts WHERE ProductID = ?');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    $stmt = null;

    if ($deleted) {
        set_flash('success', 'Product deleted successfully.');
    } else {
        set_flash('warning', 'Product not found or already deleted.');
    }
} catch (mysqli_sql_exception $ex) {
    if ($stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    set_flash('danger', 'Unable to delete product. Please try again.');
}

redirect('index.php?page=listview');
