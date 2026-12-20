
<?php

interface Observer {

    // Every observer must implement this method
    public function update($notification);

}

?>
