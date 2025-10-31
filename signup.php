<?php
// signup.php

// Error reporting can be turned off or set to a lower level in a production environment
// For development, it's good to keep it enabled to catch issues.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session if it's not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db_connection.php'; // Include database connection

// Handle potential database connection error from db_connection.php if it doesn't die
if ($conn->connect_error) {
    // Fallback error message if db_connection.php somehow doesn't die on connection error
    $errorMessage = "Failed to connect to the database. Please try again later.";
}

$errorMessage = '';
$successMessage = '';

// Initialize form values to retain them after submission attempts
$name = htmlspecialchars($_POST['name'] ?? '');
$email = htmlspecialchars($_POST['email'] ?? '');
$date_of_birth = htmlspecialchars($_POST['date_of_birth'] ?? '');
$gender = htmlspecialchars($_POST['gender'] ?? '');
$target_calorie = htmlspecialchars($_POST['target_calorie'] ?? '');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if the signup button was clicked
    if (isset($_POST['signup'])) {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Server-side validation
        if (empty($name) || empty($email) || empty($password) || empty($confirm_password) || empty($date_of_birth) || empty($gender) || empty($target_calorie)) {
            $errorMessage = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Invalid email format.";
        } elseif (strlen($password) < 8) {
            $errorMessage = "Password must be at least 8 characters long.";
        } elseif ($password !== $confirm_password) {
            $errorMessage = "Password and Confirm Password do not match.";
        } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) { // Name can have only letters and spaces
            $errorMessage = "Name can only contain letters and spaces.";
        } elseif (strtotime($date_of_birth) === false) { // Basic date format check
            $errorMessage = "Invalid date of birth format.";
        } else {
            // Check minimum 15 years old for Date of Birth
            $dob = new DateTime($date_of_birth);
            $today = new DateTime();
            $age = $today->diff($dob)->y;
            if ($age < 15) {
                $errorMessage = "You must be at least 15 years old to register.";
            } elseif (!is_numeric($target_calorie) || $target_calorie <= 0) {
                $errorMessage = "Target calorie must be a positive number.";
            } else {
                // Prepare statement to check if email already exists
                $stmt_check_email = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
                if (!$stmt_check_email) {
                    $errorMessage = "Database prepare error (email check): " . $conn->error;
                } else {
                    $stmt_check_email->bind_param("s", $email);
                    if (!$stmt_check_email->execute()) {
                        $errorMessage = "Database execute error (email check): " . $stmt_check_email->error;
                    } else {
                        $stmt_check_email->store_result();

                        if ($stmt_check_email->num_rows > 0) {
                            $errorMessage = "This email is already registered. Please use a different email or log in.";
                        } else {
                            $stmt_check_email->close(); 

                            // Hash the password before storing in the database for security
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                            // Prepare statement to insert new user data
                            $stmt_insert_user = $conn->prepare("INSERT INTO users (name, email, password, date_of_birth, gender, target_calorie) VALUES (?, ?, ?, ?, ?, ?)");
                            if (!$stmt_insert_user) {
                                $errorMessage = "Database prepare error (insert user): " . $conn->error;
                            } else {
                                $stmt_insert_user->bind_param("sssssi", $name, $email, $hashed_password, $date_of_birth, $gender, $target_calorie);

                                if ($stmt_insert_user->execute()) {
                                    $successMessage = "Registration successful! You can now log in.";
                                    // Clear PHP variables to empty the form fields on successful submission
                                    $name = '';
                                    $email = '';
                                    $date_of_birth = '';
                                    $gender = '';
                                    $target_calorie = '';
                                } else {
                                    $errorMessage = "Error during registration: " . $stmt_insert_user->error;
                                }
                                $stmt_insert_user->close();
                            }
                        }
                    }
                }
            }
        }
    }
}
$conn->close(); // Close the main database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign-up - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Sign-up</h2>
        <form id="signupForm" action="signup.php" method="POST" novalidate>
            <label for="name">Name</label>
            <input type="text" id="name" name="name" placeholder="John Doe" value="<?php echo htmlspecialchars($name); ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="abc@example.com" value="<?php echo htmlspecialchars($email); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="********" required>

            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="********" required>

            <label for="date_of_birth">Date of Birth</label>
            <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($date_of_birth); ?>" required>

            <div class="radio-group">
                <label>Gender:</label>
                <input type="radio" id="gender_male" name="gender" value="Male" <?php echo ($gender === 'Male') ? 'checked' : ''; ?> required>
                <label for="gender_male">Male</label>
                <input type="radio" id="gender_female" name="gender" value="Female" <?php echo ($gender === 'Female') ? 'checked' : ''; ?> required>
                <label for="gender_female">Female</label>
            </div>

            <label for="target_calorie">Target Calories (daily)</label>
            <input type="number" id="target_calorie" name="target_calorie" placeholder="e.g., 2000" value="<?php echo htmlspecialchars($target_calorie); ?>" required min="1">

            <div class="button-group">
                <button type="button" onclick="clearSignupForm();">Clear</button>
                <button type="submit" name="signup">Sign-up</button>
            </div>
        </form>
        <p>Already have an account? <button type="button" class="link-button" onclick="window.location.href='login.php'">Login</button></p>
    </div>

    <?php 
    // Display alert messages based on PHP variables (after page load)
    if (!empty($errorMessage)): 
    ?>
        <script>
            alert("<?php echo $errorMessage; ?>");
        </script>
    <?php elseif (!empty($successMessage)): ?>
        <script>
            alert("<?php echo $successMessage; ?>");
            // Clear the form visually on successful registration
            // This needs to be called after the DOM is ready, or after form element is available
            // Since this script runs at the end, it should be fine.
            clearSignupForm(); 
        </script>
    <?php endif; ?>

    <script>
        // Ensure DOM is fully loaded before trying to access form elements
        document.addEventListener('DOMContentLoaded', function() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                // Attach the submit event listener to the form
                signupForm.addEventListener('submit', function(event) {
                    // Call the client-side validation function
                    // Only prevent default submission if client-side validation fails
                    if (!validateSignupForm()) {
                        event.preventDefault(); // Stop form submission if validation fails
                    }
                    // If validateSignupForm() returns true, event.preventDefault() is NOT called,
                    // allowing the form to submit normally to the PHP script.
                });
            }
        });

        // Function to clear the signup form inputs
        // This function is defined globally (outside DOMContentLoaded) so it can be called directly from onclick attributes
        function clearSignupForm() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                signupForm.reset(); // Resets all form fields to their initial state
                // Manually clear password fields, as reset() might not clear them reliably in some browsers
                document.getElementById('password').value = '';
                document.getElementById('confirm_password').value = '';
                // Optionally, reset gender radio buttons to default (e.g., Male) if desired
                // document.getElementById('gender_male').checked = true;
            }
        }

        // Client-side validation function for the signup form
        function validateSignupForm() {
            let isValid = true; // Flag to track overall validation status
            let errorMessage = ''; // Accumulate error messages

            // Get form element values, trimming whitespace where appropriate
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirm_password = document.getElementById('confirm_password').value;
            const date_of_birth = document.getElementById('date_of_birth').value;
            const genderMale = document.getElementById('gender_male').checked;
            const genderFemale = document.getElementById('gender_female').checked;
            const targetCalorie = document.getElementById('target_calorie').value.trim();

            // --- Validation Checks ---

            // Name validation
            if (name === '') {
                errorMessage += 'Name is required.\n';
                isValid = false;
            } else if (!/^[a-zA-Z\s]+$/.test(name)) { // Regex to allow letters and spaces
                errorMessage += 'Name can only contain letters and spaces.\n';
                isValid = false;
            }

            // Email validation
            if (email === '') {
                errorMessage += 'Email is required.\n';
                isValid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { // Basic email format regex
                errorMessage += 'Invalid email format.\n';
                isValid = false;
            }

            // Password validation
            if (password === '') {
                errorMessage += 'Password is required.\n';
                isValid = false;
            } else if (password.length < 8) {
                errorMessage += 'Password must be at least 8 characters long.\n';
                isValid = false;
            }

            // Confirm Password validation
            if (confirm_password === '') {
                errorMessage += 'Confirm Password is required.\n';
                isValid = false;
            } else if (password !== confirm_password) {
                errorMessage += 'Password and Confirm Password do not match.\n';
                isValid = false;
            }

            // Date of Birth validation
            if (date_of_birth === '') {
                errorMessage += 'Date of Birth is required.\n';
                isValid = false;
            } else {
                const dobDate = new Date(date_of_birth);
                const today = new Date();
                let age = today.getFullYear() - dobDate.getFullYear();
                const m = today.getMonth() - dobDate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < dobDate.getDate())) {
                    age--; // Adjust age if birthday hasn't occurred yet this year
                }
                if (age < 15) {
                    errorMessage += 'You must be at least 15 years old to register.\n';
                    isValid = false;
                }
            }

            // Gender validation
            if (!genderMale && !genderFemale) {
                errorMessage += 'Gender is required.\n';
                isValid = false;
            }

            // Target Calorie validation
            if (targetCalorie === '') {
                errorMessage += 'Target Calories is required.\n';
                isValid = false;
            } else if (isNaN(targetCalorie) || parseFloat(targetCalorie) <= 0) { // Check if it's a number and positive
                errorMessage += 'Target Calories must be a positive number.\n';
                isValid = false;
            }

            // If any validation failed, show alert with all accumulated messages
            if (!isValid) {
                alert("Validation Fail:\n" + errorMessage);
            }

            return isValid; // Return true if all checks pass, false otherwise
        }
    </script>
</body>
</html>