<?php

session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: recipewebpage.php');
    exit;
}

$current_user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if ($name === '' || strlen($name) > 256) {
        $error = 'Please enter a valid recipe name.';
    } else {
        // Insert recipe
        $stmt = $mysqli->prepare(
            "INSERT INTO recipes (owner_id, title)
             VALUES (?, ?)"
        );
        $stmt->bind_param('is', $current_user_id, $name);
        $stmt->execute();
        $recipe_id = $stmt->insert_id;
        $stmt->close();

        // Insert initial access row (status = 1)
        $stmt = $mysqli->prepare(
            "INSERT INTO recipe_access (user_id, recipe_id, status)
             VALUES (?, ?, 1)"
        );
        $stmt->bind_param('ii', $current_user_id, $recipe_id);
        $stmt->execute();
        $stmt->close();

        // Redirect to Recipe List Page
        header('Location: recipe-list.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cooked | Create Recipe</title>
  <link rel="stylesheet" href="styles.css" />
</head>

<body class="container">
  <header class="site-header">
    <div class="header-inner">
      <a href="recipe-list.php" class="logo">Cooked</a>
      <nav>
        <a href="logout.php">Logout</a>
      </nav>
    </div>
  </header>

  <main class="content grid">
    <h2 class="section-title">Create a New Recipe</h2>

    <?php if (!empty($error)): ?>
      <p class="field-error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form id="create-form" class="card grid" action="create-recipe.php" method="post">
      <label for="recipe-name" class="grid">
        <span>Recipe Name</span>
        <input id="recipe-name" name="name" type="text"
               placeholder="Enter recipe name"
               required data-maxlength="256"
               aria-describedby="name-count" />
        <small id="name-count" class="count" aria-live="polite">0/256</small>
      </label>

      <button type="submit" class="btn primary" disabled>Create Recipe</button>
    </form>
  </main>

  <script src="script.js"></script>
</body>

</html>
