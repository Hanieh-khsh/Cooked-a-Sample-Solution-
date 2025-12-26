<?php
// recipewebpage.php  (Login Page – Assignment 5)
//
// Requirements this fulfills:
// - Verify credentials against the users table
// - On success: store minimal user info in a session variable & redirect
//               to the Recipe List Page.
// - On failure: redisplay the form with a generic error message.

session_start();
require 'config.php';

$error = '';

// If the user is already logged in, send them straight to the Recipe List Page
// if (isset($_SESSION['user_id'])) {
//     header('Location: recipe-list.php');
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Get and trim the inputs
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // 2. Basic validation: required fields must not be empty
    if ($email === '' || $password === '') {
        // Generic error message (no detail about what was wrong)
        $error = 'Login failed. Please try again.';
    } else {
        // 3. Verify credentials against the users table
        //
        // For this assignment we assume passwords are stored in plain text
        // (as created in Assignment 4). In a real system you would use
        // password_hash() / password_verify().
        $stmt = $mysqli->prepare(
            "SELECT user_id, screen_name
             FROM users
             WHERE email = ? AND password = ?"
        );
        $stmt->bind_param('ss', $email, $password);
        $stmt->execute();
        $stmt->bind_result($user_id, $screen_name);

        if ($stmt->fetch()) {
            // 4. Credentials are valid: store minimal info in the session
            $_SESSION['user_id']     = $user_id;
            $_SESSION['screen_name'] = $screen_name;

            $stmt->close();

            // 5. Redirect to Recipe List Page
            header('Location: recipe-list.php');
            exit;
        } else {
            // 6. Invalid credentials: generic error, redisplay form
            $error = ' Invalid credentials .Login failed. Please try again.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cooked | Login</title>
  <link rel="stylesheet" href="styles.css">
</head>

<body class="container login-centered">
  <div class="login-container">
    <header class="login-header">
      <a href="recipewebpage.php" class="logo">Cooked</a>
      <p>Share recipes and earn health points.</p>
    </header>

    <main class="card login-card">
      <?php if (!empty($error)): ?>
        <p class="field-error">
          <?php echo htmlspecialchars($error); ?>
        </p>
      <?php endif; ?>

      <!-- Login Form -->
      <form id="login-form" class="grid" action="recipewebpage.php" method="post">
        <label for="login-email">
          <span>Email</span>
          <input
            type="email"
            name="email"
            id="login-email"
            placeholder="john@email.com"
            required
          />
        </label>

        <label for="login-password">
          <span>Password</span>
          <input
            type="password"
            name="password"
            id="login-password"
            placeholder="********"
            required
          />
        </label>

        <div class="grid buttons">
          <button class="btn primary" type="submit">Log in</button>
          <a class="btn muted" href="signup.php">Sign up</a>
        </div>

        <p class="forgot"><a href="#">Forgot your password?</a></p>
      </form>
    </main>

    <script src="script.js"></script>
  </div>
</body>

</html>
