<?php

session_start();
require 'config.php';

$currentUserId = $_SESSION['user_id'];

// Get all recipes the user has access to (status = 1)
$sql = "
SELECT
    r.recipe_id,
    r.owner_id,
    r.title,
    r.created_at,
    MAX(n.created_at) AS last_note_at,
    COUNT(n.note_id)  AS note_count
FROM recipe_access ra
JOIN recipes r
  ON ra.recipe_id = r.recipe_id
LEFT JOIN notes n
  ON n.recipe_id = r.recipe_id
WHERE ra.user_id = ?
  AND ra.status = 1
GROUP BY r.recipe_id, r.owner_id, r.title, r.created_at
ORDER BY r.created_at DESC
";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $currentUserId);
$stmt->execute();
$result = $stmt->get_result();

$myRecipes     = [];
$sharedRecipes = [];

while ($row = $result->fetch_assoc()) {
    if ((int)$row['owner_id'] === (int)$currentUserId) {
        $myRecipes[] = $row;
    } else {
        $sharedRecipes[] = $row;
    }
}

$stmt->close();

function h($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cooked | Recipe List</title>
  <link rel="stylesheet" href="styles.css">
</head>

<body class="container recipe-list-page" data-current-user-id="<?php echo (int) $currentUserId; ?>">
  <header class="site-header">
    <div class="header-inner">
      <a href="recipe-list.php" class="logo">Cooked</a>
      <nav class="grid buttons">
        <a href="create-recipe.php" class="btn primary">+ Add Recipe</a>
        <a href="logout.php" class="btn muted">Logout</a>
      </nav>
    </div>
  </header>

  <main class="content grid">
    <section class="search-container grid">
      <input class="search" type="search" placeholder="Search recipes..." />
    </section>

    <!-- My recipes -->
    <section class="my-recipes">
      <h2 class="section-title">My Recipes</h2>

      <?php if (empty($myRecipes)): ?>
        <p class="empty-message" data-empty-message>
          No recipes yet. Click “+ Add Recipe” to create your first one.
        </p>
      <?php else: ?>
        <?php foreach ($myRecipes as $recipe): ?>
          <?php
            $created   = $recipe['created_at'];
            $lastNote  = $recipe['last_note_at'];
            $noteCount = (int)$recipe['note_count'];
          ?>
          <article class="recipe-card grid" data-recipe-id="<?php echo (int) $recipe['recipe_id']; ?>" data-created-at="<?php echo h($created); ?>">
            <header class="grid">
              <h3 class="recipe-title"><?php echo h($recipe['title']); ?></h3>

              <div class="meta grid meta-rows">
                <span>Created: <?php echo h($created); ?></span>
                <?php if ($lastNote): ?>
                  <span>Last note: <?php echo h($lastNote); ?></span>
                <?php endif; ?>
                <span>Notes: <?php echo $noteCount; ?></span>
              </div>
            </header>

            <div class="actions grid">
              <a class="btn secondary" href="view-recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                View recipe
              </a>
              <a class="btn muted" href="manage-access.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                Manage access
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <!-- Shared recipes -->
    <section class="shared-recipes grid">
      <h2 class="section-title">Shared Recipes</h2>

      <?php if (empty($sharedRecipes)): ?>
        <p class="empty-message" data-empty-message>
          No recipes have been shared with you yet.
        </p>
      <?php else: ?>
        <?php foreach ($sharedRecipes as $recipe): ?>
          <?php
            $created   = $recipe['created_at'];
            $lastNote  = $recipe['last_note_at'];
            $noteCount = (int)$recipe['note_count'];
          ?>
          <article class="recipe-card grid">
            <header class="grid">
              <h3 class="recipe-title"><?php echo h($recipe['title']); ?></h3>

              <div class="meta grid meta-rows">
                <span>Created: <?php echo h($created); ?></span>
                <?php if ($lastNote): ?>
                  <span>Last note: <?php echo h($lastNote); ?></span>
                <?php endif; ?>
                <span>Notes: <?php echo $noteCount; ?></span>
              </div>
            </header>

            <div class="actions grid">
              <a class="btn secondary" href="view-recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                View recipe
              </a>
              <!-- usually you can’t manage access on shared recipes, so we omit that button -->
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </main>

  <script src="script.js"></script>
</body>

</html>
