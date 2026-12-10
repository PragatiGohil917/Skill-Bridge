<?php
/**
 * SkillBridge - User Logout
 * Terminates the active user session and redirects to sign-in.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

logoutUser();

// Start a fresh session to set the farewell flash message
session_start();
setFlash('info', 'You have been successfully signed out.');
redirect('login.php');
