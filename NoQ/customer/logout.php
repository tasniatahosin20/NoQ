<?php

session_start();

// Clear session data
session_unset();

// Destroy the session
session_destroy();

// Redirect to NoQ home page
header("Location: ../index.php");
exit;

?>