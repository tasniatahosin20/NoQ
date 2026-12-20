<?php

session_start();

// Clear business session data
unset(
    $_SESSION['business_account_id'],
    $_SESSION['business_id'],
    $_SESSION['business_name']
);

// Regenerate session ID
session_regenerate_id(true);

// Redirect to NoQ home page
header("Location: ../index.php");
exit;

?>