<?php
const DATA_FILE = __DIR__ . '/../data/tickets.json';
const UPLOAD_DIR = __DIR__ . '/../uploads/';
function allowedCategories(): array
{
    return ['technical', 'billing', 'account', 'other'];
}

function allowedStatuses(): array
{
    return ['Open', 'In Progress', 'Resolved'];
}
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function loadTickets(): array
{
    if (!file_exists(DATA_FILE)) {
        return [];
    }

    $json = file_get_contents(DATA_FILE);
    $tickets = json_decode($json, true);

    return is_array($tickets) ? $tickets : [];
}
function saveTickets(array $tickets): bool
{
    $jsonData = json_encode($tickets, JSON_PRETTY_PRINT);
    if (!$jsonData) {
        return false;
    }
    if (file_put_contents(DATA_FILE, $jsonData)) {
        return true;
    } else {
        return false;
    }
}

function findTicketById(array $tickets, int $id): ?array
{
    foreach ($tickets as $ticket) {
        if ((int)$ticket['id'] === $id) {
            return $ticket;
        }
    }

    return null;
}
function nextTicketId(array $tickets): int
{
    $highest = 0;

    foreach ($tickets as $t) {
        if ($t['id'] > $highest) {
            $highest = $t['id'];
        }
    }

    return (int)$highest + 1;
}
function filterTickets(
    array $tickets,
    string $query = '',
    string $status = '',
    string $category = ''
): array {
    $filtered = [];

    foreach ($tickets as $ticket) {
        $match = true;

        if ($status != '' && $ticket['status'] != $status) {
            $match = false;
        }
        if ($category != '' && $ticket['category'] != $category) {
            $match = false;
        }
        if ($query != '') {
            $inName = stripos($ticket['name'], $query) !== false;
            $inEmail = stripos($ticket['email'], $query) !== false;
            $inDesc = stripos($ticket['description'], $query) !== false;


            
            if (!$inName && !$inEmail && !$inDesc) {
                $match = false;
            }
        }
        if ($match) {
            $filtered[] = $ticket;
        }
    }
    return $filtered;
}
function updateTicketStatus(array &$tickets, int $id, string $newStatus): bool
{
    for ($i = 0; $i < count($tickets); $i++) {
        if ($tickets[$i]['id'] == $id) {
            $tickets[$i]['status'] = $newStatus;
            return true;
        }
    }
    return false;
}