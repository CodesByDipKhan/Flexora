<?php
// session_check.php

// Start the session if it's not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user_id is set in the session
if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a header redirect
}

// Optional: Retrieve user's name from session if stored during login
// $_SESSION['user_name'] would be set in login.php upon successful login
$loggedInUserName = $_SESSION['user_name'] ?? 'User';
?>