
<?php

require_once "Database.php";

$db = Database::getInstance();

$conn = $db->getConnection();

echo "NoQ Database Connected Successfully!";

?>
