<?php
// logout.php

require_once 'includes/database.php';

// Destroy all session data
session_start();
session_unset();
session_destroy();

// Redirect to home page
header('Location: index.php');
exit();
?>