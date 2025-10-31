<?php
// profile.php

require_once 'includes/session_check.php'; // Checks login status and provides $loggedInUserName
require_once 'includes/db_connection.php'; // Database connection

$userId = $_SESSION['user_id'];
$userData = null;

// Fetch user data from the database
$stmt = $conn->prepare("SELECT name, email, date_of_birth, gender FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $userData = $result->fetch_assoc();
} else {
    // This should ideally not happen if session_check works, but as a fallback
    // If user data can't be fetched, redirect to login/error page
    header("Location: login.php");
    exit();
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Specific styles for profile page labels and values */
        .profile-info {
            text-align: left;
            margin-top: 20px;
            margin-bottom: 20px;
        }
        .profile-info p {
            margin-bottom: 10px;
            font-size: 1.1em;
        }
        .profile-info strong {
            display: inline-block;
            width: 120px; /* Adjust as needed for alignment */
            text-align: right;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Your Profile</h2>
        <?php if ($userData): ?>
            <div class="profile-info">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($userData['name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($userData['email']); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($userData['date_of_birth']); ?></p>
                <p><strong>Gender:</strong> <?php echo htmlspecialchars($userData['gender']); ?></p>
            </div>
        <?php else: ?>
            <p>Could not retrieve profile information.</p>
        <?php endif; ?>

        <div class="button-group">
            <button onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
        </div>
    </div>
</body>
</html>