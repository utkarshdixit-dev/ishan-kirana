<?php
/**
 * Logout Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

logoutUser();

setFlash('info', 'You have been logged out securely. See you again!');
header('Location: login.php');
exit;
