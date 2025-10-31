<?php
session_start();
require_once 'includes/db_connection.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fitness_activities = []; // Initialize an empty array to hold results
$errorMessage = '';

// --- Fetch User's Target Calories ---
$target_calorie = 0;
$stmt_target = $conn->prepare("SELECT target_calorie FROM users WHERE user_id = ?");
if ($stmt_target) {
    $stmt_target->bind_param("i", $user_id);
    if ($stmt_target->execute()) {
        $result_target = $stmt_target->get_result();
        if ($row_target = $result_target->fetch_assoc()) {
            $target_calorie = $row_target['target_calorie'];
        }
    }
    $stmt_target->close();
}

// --- Calculate Total Calories Burned Across ALL Logged Activities ---
$total_calories_burned_overall = 0;
// We now sum ALL calories for the user, without a date filter
$stmt_overall_calories = $conn->prepare("SELECT SUM(calories_burned) AS total_burned FROM fitness WHERE user_id = ?");
if ($stmt_overall_calories) {
    $stmt_overall_calories->bind_param("i", $user_id);
    if ($stmt_overall_calories->execute()) {
        $result_overall_calories = $stmt_overall_calories->get_result();
        if ($row_overall_calories = $result_overall_calories->fetch_assoc()) {
            // Use ?? 0 for cases where SUM returns NULL (no records yet)
            $total_calories_burned_overall = $row_overall_calories['total_burned'] ?? 0; 
        }
    }
    $stmt_overall_calories->close();
}

// Calculate remaining calories (target - overall total burned)
$remaining_calorie = $target_calorie - $total_calories_burned_overall;

// --- Fetch All Fitness Data for the User (ordered by date) ---
$stmt = $conn->prepare("SELECT fitness_id, activity_date, exercise_type, duration_minutes, calories_burned FROM fitness WHERE user_id = ? ORDER BY activity_date DESC, fitness_id DESC");

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $fitness_activities[] = $row;
            }
        } else {
            $errorMessage = "No fitness activities recorded yet.";
        }
    } else {
        $errorMessage = "Error fetching data: " . $stmt->error;
    }
    $stmt->close();
} else {
    $errorMessage = "Database prepare error: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Fitness Data - Personal Fitness Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Your Fitness Activities</h2>

        <div class="summary-box">
            <h3>Cumulative Calorie Summary</h3>
            <p><strong>Target Calories:</strong> <?php echo htmlspecialchars($target_calorie); ?> kcal</p>
            <p><strong>Total Calories Burned (All Time):</strong> <?php echo htmlspecialchars($total_calories_burned_overall); ?> kcal</p>
            <p><strong>Remaining Calories:</strong> <span style="font-weight: bold; color: <?php echo ($remaining_calorie <= 0) ? 'green' : 'red'; ?>;">
                <?php echo htmlspecialchars($remaining_calorie); ?> kcal
            </span></p>
        </div>

        ---

        <h3>All Logged Activities</h3>
        <?php if (!empty($errorMessage)): ?>
            <div class="message error"><?php echo $errorMessage; ?></div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Exercise Type</th>
                        <th>Duration (minutes)</th>
                        <th>Calories Burned</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fitness_activities as $activity): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($activity['activity_date']); ?></td>
                        <td><?php echo htmlspecialchars($activity['exercise_type']); ?></td>
                        <td><?php echo htmlspecialchars($activity['duration_minutes']); ?></td>
                        <td><?php echo htmlspecialchars($activity['calories_burned']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="button-group">
            <button type="button" onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
        </div>
    </div>
</body>
</html>