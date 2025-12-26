<?php

session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: recipewebpage.php');
    exit;
}

$currentUserId = $_SESSION['user_id'];

// Get recipe id from GET (supports ?id= and ?recipe_id=)
$recipeId = 0;
if (isset($_GET['id'])) {
    $recipeId = (int) $_GET['id'];
} elseif (isset($_GET['recipe_id'])) {
    $recipeId = (int) $_GET['recipe_id'];
}

if ($recipeId <= 0) {
    die('Invalid recipe.');
}

// Load recipe and ensure current user is the owner
$stmt = $mysqli->prepare(
    "SELECT recipe_id, owner_id, title, created_at
     FROM recipes
     WHERE recipe_id = ?"
);
$stmt->bind_param('i', $recipeId);
$stmt->execute();
$recipeResult = $stmt->get_result();
$recipe = $recipeResult->fetch_assoc();
$stmt->close();

if (!$recipe) {
    die('Recipe not found.');
}

if ((int)$recipe['owner_id'] !== (int)$currentUserId) {
    die('You are not allowed to manage access for this recipe.');
}

// Handle form submission: grant/revoke access
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // IDs of users that SHOULD have access (checked boxes)
    $accessIds = isset($_POST['access']) ? $_POST['access'] : [];
    $accessIds = array_map('intval', (array)$accessIds);

    // Get all users
    $userStmt = $mysqli->prepare("SELECT user_id FROM users");
    $userStmt->execute();
    $allUsersRes = $userStmt->get_result();
    $allUserIds = [];
    while ($row = $allUsersRes->fetch_assoc()) {
        $allUserIds[] = (int)$row['user_id'];
    }
    $userStmt->close();

    // Upsert access rows for each user (except the owner, who always has access)
    $upsert = $mysqli->prepare(
        "INSERT INTO recipe_access (user_id, recipe_id, status)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
             status = VALUES(status),
             granted_at = CURRENT_TIMESTAMP"
    );

    foreach ($allUserIds as $uid) {
        if ($uid === (int)$recipe['owner_id']) {
            // ensure owner always has access = 1
            $status = 1;
        } else {
            $status = in_array($uid, $accessIds, true) ? 1 : 0;
        }
        $upsert->bind_param('iii', $uid, $recipeId, $status);
        $upsert->execute();
    }
    $upsert->close();

    // Redirect
    header('Location: manage-access.php?id=' . $recipeId);
    exit;
}

// Load all users + current access status for display
$stmt = $mysqli->prepare(
    "SELECT 
        u.user_id,
        u.screen_name,
        u.email,
        u.avatar_url,
        COALESCE(ra.status, 0) AS has_access
     FROM users u
     LEFT JOIN recipe_access ra
       ON ra.user_id = u.user_id
      AND ra.recipe_id = ?
     ORDER BY u.screen_name ASC"
);
$stmt->bind_param('i', $recipeId);
$stmt->execute();
$usersResult = $stmt->get_result();
$users = $usersResult->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function h($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cooked | Manage Access</title>
  <link rel="stylesheet" href="styles.css" />
</head>

<body class="container">
  <header class="site-header">
    <div class="header-inner">
      <a href="recipe-list.php" class="logo">Cooked</a>
      <nav class="grid buttons">
        <a href="view-recipe.php?id=<?php echo (int)$recipeId; ?>" class="btn secondary">View recipe</a>
        <a href="logout.php" class="btn muted">Logout</a>
      </nav>
    </div>
  </header>

  <main class="content grid">
    <section class="panel grid">
      <h2 class="section-title">Manage access: <?php echo h($recipe['title']); ?></h2>
      <p>Grant or revoke access to this recipe for other users. Your own account always retains access.</p>
    </section>

    <section class="panel grid">
      <form class="grid" action="manage-access.php?id=<?php echo (int)$recipeId; ?>" method="post">
        <div class="user-access-list">
          <?php foreach ($users as $u): ?>
            <?php
              $uid        = (int)$u['user_id'];
              $isOwner    = ($uid === (int)$recipe['owner_id']);
              $hasAccess  = (int)$u['has_access'] === 1;
            ?>
            <article class="user-row grid">
              <div class="note-user grid">
                <?php if (!empty($u['avatar_url'])): ?>
                  <img src="<?php echo h($u['avatar_url']); ?>" alt=""
                       class="avatar avatar-sm">
                <?php else: ?>
                  <div class="avatar avatar-sm" aria-hidden="true"></div>
                <?php endif; ?>
                <div>
                  <strong><?php echo h($u['screen_name']); ?></strong><br>
                  <small><?php echo h($u['email']); ?></small>
                </div>
              </div>

              <div class="user-access-control">
                <?php if ($isOwner): ?>
                  <span class="badge">Owner</span>
                <?php else: ?>
                  <label>
                    <input
                      type="checkbox"
                      name="access[]"
                      value="<?php echo $uid; ?>"
                      <?php if ($hasAccess) echo 'checked'; ?>
                    />
                    <span>Has access</span>
                  </label>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <button type="submit" class="btn primary">
          Save access changes
        </button>
      </form>
    </section>
  </main>
</body>

</html>
