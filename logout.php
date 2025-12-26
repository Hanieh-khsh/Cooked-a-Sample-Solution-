<?php

session_start();
session_unset();
session_destroy();

header("Location: recipewebpage.php");
exit;
?>
