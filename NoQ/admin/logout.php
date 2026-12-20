<?php

session_start();

// Clear all session data
session_unset();

// Destroy the session
session_destroy();

// Redirect to NoQ Home Page
header("Location: ../index.php");
exit;

?>