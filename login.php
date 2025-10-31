<?php
// login.php

// Start the session (required for $_SESSION)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connection.php'; // Include database connection

$errorMessage = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if login button was clicked
    if (isset($_POST['login'])) {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $errorMessage = "Please fill in all fields.";
        } else {
            // Prepare a SQL statement to prevent SQL injection
            $stmt = $conn->prepare("SELECT user_id, name, password FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                // Verify the hashed password
                if (password_verify($password, $user['password'])) {
                    // Password is correct, set session variables
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['name']; // Store user's name for welcome message
                    // Redirect to dashboard
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $errorMessage = "Invalid email or password.";
                }
            } else {
                $errorMessage = "Invalid email or password.";
            }
            $stmt->close();
        }
    }
}
$conn->close(); // Close database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Login</h2>
        <form action="login.php" method="POST">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="abc@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="********" required>

            <div class="button-group">
                <button type="button" onclick="document.getElementById('email').value=''; document.getElementById('password').value='';" class="clear-button">Clear</button>
                <button type="submit" name="login">Login</button>
            </div>
        </form>
        <p>Don't have an account? <button type="button" class="link-button" onclick="window.location.href='signup.php'">Sign-up</button></p>
    </div>

    <?php if (!empty($errorMessage)): ?>
        <script>
            alert("<?php echo $errorMessage; ?>");
        </script>
    <?php endif; ?>
</body>
</html>