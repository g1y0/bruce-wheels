<?php
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('catalog.php');
}

if (!is_logged_in()) {
    $_SESSION['access_denied_popup'] = 'Please log in with a customer account to submit a reservation request.';
    redirect('login.php');
}

if (!is_customer()) {
    $_SESSION['access_denied_popup'] = 'Only customer accounts can apply for or cancel personal reservations.';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer === '' || str_contains($referer, 'reserve.php')) {
        redirect('index.php');
    }
    header('Location: ' . $referer);
    exit;
}

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))
) {
    http_response_code(403);
    exit('Invalid request.');
}

$pdo      = db();
$userId   = (int) $_SESSION['user_id'];
$action   = (string) ($_POST['action'] ?? 'apply');
$returnTo = (string) ($_POST['return_to'] ?? 'vehicle');

if ($action === 'cancel') {
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);
    $vehicleId     = (int) ($_POST['vehicle_id'] ?? 0);
    $target        = ($returnTo === 'my-reservations')
        ? 'my-reservations.php'
        : ($vehicleId > 0 ? 'vehicle.php?id=' . $vehicleId : 'my-reservations.php');

    if ($reservationId <= 0) {
        set_flash('danger', 'Invalid reservation.');
        redirect($target);
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT reservation_id, vehicle_id, status
            FROM reservations
            WHERE reservation_id = ? AND user_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$reservationId, $userId]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            throw new RuntimeException('Reservation not found.');
        }

        if (!in_array($reservation['status'], ['pending', 'confirmed'], true)) {
            throw new RuntimeException('Only pending or confirmed reservations can be cancelled.');
        }

        $upd = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ?");
        $upd->execute([$reservationId]);

        if ($reservation['status'] === 'confirmed') {
            $release = $pdo->prepare("
                UPDATE vehicles
                SET status = 'available'
                WHERE vehicle_id = ? AND status = 'reserved'
            ");
            $release->execute([(int) $reservation['vehicle_id']]);
        }

        $pdo->commit();
        set_flash('success', 'Your reservation has been cancelled.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$e instanceof RuntimeException) {
            error_log($e->getMessage());
        }
        set_flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to cancel reservation. Please try again.');
    }

    redirect($target);
}

// Default: apply for a reservation
$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
if ($vehicleId <= 0) {
    redirect('catalog.php');
}

try {
    $pdo->beginTransaction();

    $vehStmt = $pdo->prepare("
        SELECT status
        FROM vehicles
        WHERE vehicle_id = ? AND is_deleted = 0
        FOR UPDATE
    ");
    $vehStmt->execute([$vehicleId]);
    $vehicle = $vehStmt->fetch();

    if (!$vehicle) {
        throw new RuntimeException('Vehicle not found.');
    }

    if ($vehicle['status'] !== 'available') {
        throw new RuntimeException('This vehicle is currently ' . $vehicle['status'] . ' and cannot be reserved.');
    }

    $dupStmt = $pdo->prepare("
        SELECT reservation_id, status
        FROM reservations
        WHERE user_id = ? AND vehicle_id = ? AND status IN ('pending', 'confirmed')
        LIMIT 1
        FOR UPDATE
    ");
    $dupStmt->execute([$userId, $vehicleId]);
    $existing = $dupStmt->fetch();

    if ($existing) {
        $pdo->commit();
        set_flash('info', 'You already have a ' . $existing['status'] . ' reservation request for this vehicle.');
        redirect('vehicle.php?id=' . $vehicleId);
    }

    $insert = $pdo->prepare("
        INSERT INTO reservations (user_id, vehicle_id, status)
        VALUES (?, ?, 'pending')
    ");
    $insert->execute([$userId, $vehicleId]);

    $pdo->commit();
    set_flash('success', 'Reservation request submitted! Our staff will review and confirm your request shortly.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!$e instanceof RuntimeException) {
        error_log($e->getMessage());
    }
    set_flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to submit reservation request. Please try again.');
}

redirect('vehicle.php?id=' . $vehicleId);