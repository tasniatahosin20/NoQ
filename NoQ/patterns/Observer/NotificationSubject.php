
<?php

class NotificationSubject {

    private $observers = [];

    // Register an observer
    public function attach($observer) {

        $this->observers[] = $observer;

    }

    // Remove an observer
    public function detach($observer) {

        foreach ($this->observers as $key => $item) {

            if ($item === $observer) {

                unset($this->observers[$key]);

            }

        }

    }

    // Notify all registered observers
    public function notify($notification) {

        foreach ($this->observers as $observer) {

            $observer->update($notification);

        }

    }

}

?>
