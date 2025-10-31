<?php
// dashboard.php

require_once 'includes/session_check.php'; // This will start session and check login status

// If the user is logged in, $loggedInUserName will be available from session_check.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($loggedInUserName); ?>!</h2>
        <div class="button-group" style="flex-direction: column; align-items: center;">
            <button onclick="window.location.href='profile.php'">Profile</button>
            <button onclick="window.location.href='add_fitness_data.php'">Add Fitness Data</button>
            <button onclick="window.location.href='track_fitness_data.php'">Track Fitness Data</button>
            <button onclick="window.location.href='logout.php'" style="background-color: #dc3545;">Logout</button> </div>
    </div>
</body>
</html>