<?php

session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: recipewebpage.php');
    exit;
}

$current_user_id = $_SESSION['user_id'];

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

// Check that user has access to this recipe (status = 1)
$stmt = $mysqli->prepare(
    "SELECT r.recipe_id, r.title, r.created_at
     FROM recipes r
     JOIN recipe_access ra
       ON ra.recipe_id = r.recipe_id
     WHERE r.recipe_id = ?
       AND ra.user_id = ?
       AND ra.status = 1"
);
$stmt->bind_param('ii', $recipeId, $current_user_id);
$stmt->execute();
$recipeResult = $stmt->get_result();
$recipe = $recipeResult->fetch_assoc();
$stmt->close();

if (!$recipe) {
    die('You do not have access to this recipe.');
}

// Handle add-note form
$error = '';
$pageLoadedAt = date('Y-m-d H:i:s');

// Retrieve notes (oldest to newest)
$stmt = $mysqli->prepare(
    "SELECT
        n.body,
        n.created_at,
        u.screen_name,
        u.avatar_url
     FROM notes n
     JOIN users u
       ON n.author_id = u.user_id
     WHERE n.recipe_id = ?
     ORDER BY n.created_at ASC"
);
$stmt->bind_param('i', $recipeId);
$stmt->execute();
$notesResult = $stmt->get_result();
$notes = $notesResult->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cooked | View Recipe</title>
  <link rel="stylesheet" href="styles.css" />
</head>

<body class="container view-recipe-page" data-recipe-id="<?php echo (int) $recipeId; ?>" data-notes-loaded-at="<?php echo htmlspecialchars($pageLoadedAt); ?>">
  <header class="site-header">
    <div class="header-inner">
      <a href="recipe-list.php" class="logo">Cooked</a>
      <nav class="grid buttons">
        <a href="recipe-list.php" class="btn secondary">Back to list</a>
        <a href="logout.php" class="btn muted">Logout</a>
      </nav>
    </div>
  </header>

  <main class="content grid">
    <section class="panel grid">
      <h2 class="section-title"><?php echo htmlspecialchars($recipe['title']); ?></h2>

      <div class="meta grid meta-rows">
        <time>
          Created:
          <?php echo htmlspecialchars($recipe['created_at']); ?>
        </time>
      </div>
    </section>

    <section class="panel grid">
      <h3 class="section-title">Cooking Notes</h3>

      <?php if (!empty($error)): ?>
        <p class="field-error"><?php echo htmlspecialchars($error); ?></p>
      <?php endif; ?>

      <!-- Notes list -->
      <?php if (empty($notes)): ?>
        <p>No notes yet. Be the first to add one!</p>
      <?php else: ?>
        <ul class="notes-list">
          <?php foreach ($notes as $note): ?>
            <li class="note-item">
              <div class="note-header grid">
                <div class="note-user grid">
                  <?php if (!empty($note['avatar_url'])): ?>
                    <img src="<?php echo htmlspecialchars($note['avatar_url']); ?>"
                         alt=""
                         class="avatar avatar-sm" />
                  <?php else: ?>
                    <div class="avatar avatar-sm" aria-hidden="true"></div>
                  <?php endif; ?>

                  <strong><?php echo htmlspecialchars($note['screen_name']); ?></strong>
                </div>

                <time class="note-time">
                  <?php echo htmlspecialchars($note['created_at']); ?>
                </time>
              </div>

              <p class="note-body">
                <?php echo nl2br(htmlspecialchars($note['body'])); ?>
              </p>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <!-- Add note form -->
      <form class="card grid" id="add-note-form" data-note-form="1" action="view-recipe.php?id=<?php echo $recipeId; ?>" method="post">
        <label class="grid">
          <span>Add a new note</span>
          <textarea name="note" rows="4" required></textarea>
        </label>
        <button type="submit" class="btn primary">Add note</button>
      </form>
    </section>
  </main>

  <script src="script.js"></script>
</body>

</html>
