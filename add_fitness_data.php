<?php
session_start();
require_once 'includes/db_connection.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errorMessage = '';
$successMessage = '';

// Initialize form values to retain them after submission attempts
$activity_date = htmlspecialchars($_POST['activity_date'] ?? date('Y-m-d')); // Default to today's date
$exercise_type = htmlspecialchars($_POST['exercise_type'] ?? '');
$duration_minutes = htmlspecialchars($_POST['duration_minutes'] ?? '');
$calories_burned = htmlspecialchars($_POST['calories_burned'] ?? '');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_activity'])) {
    // Server-side validation
    if (empty($activity_date) || empty($exercise_type) || empty($duration_minutes) || empty($calories_burned)) {
        $errorMessage = "Please fill in all required fields.";
    } elseif (!strtotime($activity_date)) { // Basic check for valid date format
        $errorMessage = "Invalid activity date format.";
    } elseif (!is_numeric($duration_minutes) || $duration_minutes <= 0) {
        $errorMessage = "Duration must be a positive number of minutes.";
    } elseif (!is_numeric($calories_burned) || $calories_burned <= 0) {
        $errorMessage = "Calories burned must be a positive number.";
    } else {
        // Prepare and execute the insert statement for the 'fitness' table
        // NOW INCLUDING activity_date
        $stmt = $conn->prepare("INSERT INTO fitness (user_id, activity_date, exercise_type, duration_minutes, calories_burned) VALUES (?, ?, ?, ?, ?)");
        
        if ($stmt) {
            // 'isii' for user_id (integer), activity_date (string), exercise_type (string), duration_minutes (integer), calories_burned (integer)
            $stmt->bind_param("issii", $user_id, $activity_date, $exercise_type, $duration_minutes, $calories_burned);
            
            if ($stmt->execute()) {
                $successMessage = "Fitness activity added successfully!";
                // Clear form fields on success
                $activity_date = date('Y-m-d'); // Reset to today
                $exercise_type = '';
                $duration_minutes = '';
                $calories_burned = '';
            } else {
                $errorMessage = "Error adding fitness activity: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errorMessage = "Database prepare error: " . $conn->error;
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Fitness Data - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Add Fitness Activity</h2>
        <?php if (!empty($errorMessage)): ?>
            <script>alert("<?php echo $errorMessage; ?>");</script>
        <?php elseif (!empty($successMessage)): ?>
            <script>alert("<?php echo $successMessage; ?>");</script>
        <?php endif; ?>

        <form id="addFitnessForm" action="add_fitness_data.php" method="POST">
            <label for="activity_date">Date:</label>
            <input type="date" id="activity_date" name="activity_date" value="<?php echo $activity_date; ?>" required>

            <label for="exercise_type">Exercise Type:</label>
            <select id="exercise_type" name="exercise_type" required>
                <option value="">Select Activity</option>
                <option value="Running" <?php echo ($exercise_type === 'Running') ? 'selected' : ''; ?>>Running</option>
                <option value="Weightlifting" <?php echo ($exercise_type === 'Weightlifting') ? 'selected' : ''; ?>>Weightlifting</option>
                <option value="Swimming" <?php echo ($exercise_type === 'Swimming') ? 'selected' : ''; ?>>Swimming</option>
                </select>

            <label for="duration_minutes">Duration (minutes):</label>
            <input type="number" id="duration_minutes" name="duration_minutes" placeholder="e.g., 30" value="<?php echo $duration_minutes; ?>" required min="1">

            <label for="calories_burned">Calories Burned:</label>
            <input type="number" id="calories_burned" name="calories_burned" placeholder="Calculated automatically" value="<?php echo $calories_burned; ?>" required min="1" readonly>

            <div class="button-group">
                <button type="button" onclick="clearAddFitnessForm();">Clear</button>
                <button type="submit" name="add_activity">Add Activity</button>
                <button type="button" onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const activityTypeSelect = document.getElementById('exercise_type');
            const durationInput = document.getElementById('duration_minutes');
            const caloriesBurnedInput = document.getElementById('calories_burned');
            const addFitnessForm = document.getElementById('addFitnessForm'); 

            const calorieRates = {
                "Running": 10,
                "Weightlifting": 6,
                "Swimming": 8
            };

            function calculateCalories() {
                const type = activityTypeSelect.value;
                const duration = parseFloat(durationInput.value);

                if (type && !isNaN(duration) && duration > 0) {
                    const rate = calorieRates[type] || 0; 
                    const calculatedCalories = rate * duration;
                    caloriesBurnedInput.value = Math.round(calculatedCalories);
                } else {
                    caloriesBurnedInput.value = '';
                }
            }

            // Attach event listeners for dynamic calculation
            activityTypeSelect.addEventListener('change', calculateCalories);
            durationInput.addEventListener('input', calculateCalories);

            // Initial calculation if values are pre-filled (e.g., after a failed submission)
            if (addFitnessForm) { // Ensure form exists before trying to calculate
                calculateCalories();
            }
        });

        // Function for clearing form inputs
        function clearAddFitnessForm() {
            document.getElementById('addFitnessForm').reset();
            document.getElementById('calories_burned').value = ''; 
            document.getElementById('exercise_type').value = ''; 
            // Optionally, reset the date to today's date after clearing
            document.getElementById('activity_date').value = '<?php echo date('Y-m-d'); ?>';
        }
    </script>
</body>
</html>