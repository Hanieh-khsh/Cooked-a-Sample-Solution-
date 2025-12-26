<?php
session_start();
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$since = trim($_POST['since'] ?? '');

if ($since === '') {
    $since = '1970-01-01 00:00:00';
}

$stmt = $mysqli->prepare(
    "SELECT
        r.recipe_id,
        r.owner_id,
        r.title,
        r.created_at,
        MAX(n.created_at) AS last_note_at,
        COUNT(n.note_id)  AS note_count
     FROM recipes r
     JOIN recipe_access ra
       ON ra.recipe_id = r.recipe_id
     LEFT JOIN notes n
       ON n.recipe_id = r.recipe_id
     WHERE ra.user_id = ?
       AND ra.status = 1
       AND r.created_at > ?
     GROUP BY r.recipe_id, r.owner_id, r.title, r.created_at
     ORDER BY r.created_at DESC"
);

$stmt->bind_param('is', $currentUserId, $since);
$stmt->execute();
$result = $stmt->get_result();
$rows = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($rows as &$row) {
    $row['recipe_id']  = (int) $row['recipe_id'];
    $row['owner_id']   = (int) $row['owner_id'];
    $row['note_count'] = (int) $row['note_count'];
}
unset($row);

echo json_encode($rows);