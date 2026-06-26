<?php
/**
 * Time Shop Save - Logout
 * 
 * Destroys user session and redirects to login page.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/config/config.php';

auth()->logout();
setFlash('info', 'You have been logged out successfully.');
redirect('/login.php');
