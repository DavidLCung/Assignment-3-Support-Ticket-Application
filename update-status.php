<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$newStatus = trim($_POST['status'] ?? '');
if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}
if (!in_array($newStatus, allowedStatuses())) {
    http_response_code(400);
    exit('Invalid status.');
}

$tickets = loadTickets();
if (!updateTicketStatus($tickets, $id, $newStatus)) {
    http_response_code(404);
    exit('Tickets not found.');
}
if (saveTickets($tickets)) {
    header('Location: detail.php?id=' . $id);
    exit;
} else {
    http_response_code(500);
    exit('Couldnt not save the ticket.');
}