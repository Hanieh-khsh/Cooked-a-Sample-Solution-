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

$recipeId = isset($_POST['recipe_id']) ? (int) $_POST['recipe_id'] : 0;
$noteText = trim($_POST['note'] ?? '');
$since    = trim($_POST['since'] ?? '');

if ($recipeId <= 0 || $noteText === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing recipe or note text']);
    exit;
}

$stmt = $mysqli->prepare(
    "SELECT 1
     FROM recipes r
     JOIN recipe_access ra
       ON ra.recipe_id = r.recipe_id
     WHERE r.recipe_id = ?
       AND ra.user_id = ?
       AND ra.status = 1"
);
$stmt->bind_param('ii', $recipeId, $currentUserId);
$stmt->execute();
$hasAccess = $stmt->get_result()->fetch_column();
$stmt->close();

if (!$hasAccess) {
    http_response_code(403);
    echo json_encode(['error' => 'No access to this recipe']);
    exit;
}

// insert the new note
$stmt = $mysqli->prepare(
    "INSERT INTO notes (recipe_id, author_id, body)
     VALUES (?, ?, ?)"
);
$stmt->bind_param('iis', $recipeId, $currentUserId, $noteText);
$stmt->execute();
$stmt->close();

if ($since === '') {
    $since = '1970-01-01 00:00:00';
}

$stmt = $mysqli->prepare(
    "SELECT
        n.note_id,
        n.body,
        n.created_at,
        u.screen_name,
        u.avatar_url
     FROM notes n
     JOIN users u
       ON n.author_id = u.user_id
     WHERE n.recipe_id = ?
       AND n.created_at > ?
     ORDER BY n.created_at ASC"
);
$stmt->bind_param('is', $recipeId, $since);
$stmt->execute();
$result = $stmt->get_result();
$notes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$latest = $since;
foreach ($notes as $note) {
    if (!empty($note['created_at']) && $note['created_at'] > $latest) {
        $latest = $note['created_at'];
    }
}

echo json_encode([
    'notes'              => $notes,
    'latest_created_at'  => $latest,
]);