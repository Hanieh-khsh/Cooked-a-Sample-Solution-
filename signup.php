<?php
// signup.php – Sign-up Page (Assignment 5 A.1)

session_start();
require 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';

// If already logged in, go to recipe list
// if (isset($_SESSION['user_id'])) {
//     header('Location: recipe-list.php');
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email       = trim($_POST['email'] ?? '');
    $screen_name = trim($_POST['screen_name'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $confirm     = trim($_POST['confirm_password'] ?? '');

    $isValid = true;

    // basic checks
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $isValid = false;
    }

    if ($screen_name === '') {
        $isValid = false;
    }

    // ≥ 6 chars and no spaces
    if ($password === '' || strlen($password) < 6 || preg_match('/\s/', $password)) {
        $isValid = false;
    }

    if ($password !== $confirm) {
        $isValid = false;
    }

    // handle avatar upload (optional)
    $avatarUrl = null;

    if ($isValid && isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmpName  = $_FILES['avatar']['tmp_name'];
            $origName = basename($_FILES['avatar']['name']);
            $ext      = pathinfo($origName, PATHINFO_EXTENSION);

            $uploadDir = __DIR__ . '/avatars';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newName   = uniqid('avatar_', true) . ($ext ? '.' . $ext : '');
            $target    = $uploadDir . '/' . $newName;

            if (is_uploaded_file($tmpName) && move_uploaded_file($tmpName, $target)) {
                // URL stored in DB (relative path)
                $avatarUrl = 'avatars/' . $newName;
            } else {
                $isValid = false;
            }
        } else {
            $isValid = false;
        }
    }

    if ($isValid) {
        // Insert user – in assignment we use plain text password
        $stmt = $mysqli->prepare(
            "INSERT INTO users (email, screen_name, avatar_url, password)
             VALUES (?, ?, ?, ?)"
        );
        if ($stmt) {
            $stmt->bind_param('ssss', $email, $screen_name, $avatarUrl, $password);
            if ($stmt->execute()) {
                $stmt->close();
                // back to login page
                header('Location: recipewebpage.php');
                exit;
            } else {
                $error = 'Sign-up failed. Please try again.';
                $stmt->close();
            }
        } else {
            $error = 'Sign-up failed. Please try again.';
        }
    } else {
        $error = 'Sign-up failed. Please correct the form and try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cooked | Sign up</title>
  <link rel="stylesheet" href="styles.css" />
</head>

<body class="container login-centered">
  <div class="login-container">
    <header class="login-header">
      <a href="recipewebpage.php" class="logo">Cooked</a>
      <p>Create your account to share recipes.</p>
    </header>

    <main class="card login-card">
      <?php if (!empty($error)): ?>
        <p class="field-error">
          <?php echo htmlspecialchars($error); ?>
        </p>
      <?php endif; ?>

      <form class="grid" action="signup.php" method="post" enctype="multipart/form-data">
        <label for="screen_name">
          <span>Screen name</span>
          <input type="text" name="screen_name" id="screen_name" required />
        </label>

        <label for="signup-email">
          <span>Email</span>
          <input type="email" name="email" id="signup-email" required />
        </label>

        <label for="signup-password">
          <span>Password</span>
          <input type="password" name="password" id="signup-password" required />
        </label>

        <label for="signup-confirm">
          <span>Confirm password</span>
          <input type="password" name="confirm_password" id="signup-confirm" required />
        </label>

        <label for="signup-avatar">
          <span>Avatar image</span>
          <input type="file" name="avatar" id="signup-avatar" accept="image/*" />
        </label>

        <div class="grid buttons">
          <button class="btn primary" type="submit">Create account</button>
          <a class="btn muted" href="recipewebpage.php">Back to login</a>
        </div>
      </form>
    </main>
  </div>
</body>

</html>
