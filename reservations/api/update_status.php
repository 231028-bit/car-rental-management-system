<?php
require_once __DIR__ . '/functions.php';

changeBookingStatus($_POST['status'] ?? '', true);
