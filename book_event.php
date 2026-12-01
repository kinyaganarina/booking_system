<?php
session_start();
require_once 'db.php'; // Assumes $pdo is a PDO instance with ERRMODE_EXCEPTION

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: user_dashboard.php');
    exit;
}

$userId   = (int) $_SESSION['user_id'];
$eventId  = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$eventId || !$quantity || $quantity < 1 || $quantity > 10) {
    $_SESSION['flash_error'] = 'Please choose a valid event and ticket quantity (1–10).';
    header('Location: user_dashboard.php');
    exit;
}

try {
    // 1. Start transaction
    $pdo->beginTransaction();

    // 2. Lock the event row so concurrent bookings wait for this transaction
    $stmt = $pdo->prepare('
        SELECT id, title, slots_available, ticket_price
        FROM events
        WHERE id = :event_id
        FOR UPDATE
    ');
    $stmt->execute(['event_id' => $eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Event not found.';
        header('Location: user_dashboard.php');
        exit;
    }

    // 3. Verify enough slots remain on the locked row
    $slotsAvailable = (int) $event['slots_available'];
    if ($slotsAvailable < $quantity) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = "Only {$slotsAvailable} slot(s) left for {$event['title']}.";
        header('Location: user_dashboard.php');
        exit;
    }

    // 4. Deduct slots atomically
    $updateStmt = $pdo->prepare('
        UPDATE events
        SET slots_available = slots_available - :quantity
        WHERE id = :event_id AND slots_available >= :quantity_check
    ');
    $updateStmt->execute([
        'quantity'       => $quantity,
        'event_id'       => $eventId,
        'quantity_check' => $quantity,
    ]);

    if ($updateStmt->rowCount() !== 1) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Could not reserve slots. Please try again.';
        header('Location: user_dashboard.php');
        exit;
    }

    // 5. Insert booking row with a unique ticket_code
    $ticketCode  = 'TKT-' . strtoupper(bin2hex(random_bytes(4)));
    $totalAmount = (float) $event['ticket_price'] * $quantity;

    $insertStmt = $pdo->prepare('
        INSERT INTO bookings (user_id, event_id, quantity, total_amount, ticket_code, status)
        VALUES (:user_id, :event_id, :quantity, :total_amount, :ticket_code, :status)
    ');
    $insertStmt->execute([
        'user_id'      => $userId,
        'event_id'     => $eventId,
        'quantity'     => $quantity,
        'total_amount' => $totalAmount,
        'ticket_code'  => $ticketCode,
        'status'       => 'confirmed',
    ]);

    // 6. Commit both updates together
    $pdo->commit();

    $_SESSION['flash_success'] = "Booking confirmed! Ticket code: {$ticketCode}";
    header('Location: user_dashboard.php');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Booking transaction failed: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Unable to complete booking right now.';
    header('Location: user_dashboard.php');
    exit;
}