<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "student") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$student_id = $student["id"];

$grades = $conn->query("
    SELECT courses.code, courses.name, courses.credit_hours, enrollments.grade
    FROM enrollments
    JOIN courses ON enrollments.course_id = courses.id
    WHERE enrollments.student_id = $student_id
    ORDER BY courses.code
");

// Simple GPA calculation
$gpa_map = ["A" => 4.0, "B+" => 3.5, "B" => 3.0, "C+" => 2.5, "C" => 2.0, "D" => 1.5, "F" => 0.0];
$total_points = 0;
$total_hours = 0;
$rows = [];

while ($g = $grades->fetch_assoc()) {
    $rows[] = $g;
    if ($g["grade"] && isset($gpa_map[$g["grade"]])) {
        $total_points += $gpa_map[$g["grade"]] * $g["credit_hours"];
        $total_hours += $g["credit_hours"];
    }
}

$gpa = $total_hours > 0 ? round($total_points / $total_hours, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Student Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="my_courses.php">My Courses</a>
    <a href="courses.php">Available Courses</a>
    <a href="grades.php" class="active">My Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>My Grades</h1>
            <p>Your academic performance so far.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card purple">
            <h3>Current GPA</h3>
            <div class="value"><?php echo $gpa; ?></div>
        </div>
        <div class="stat-card">
            <h3>Completed Hours</h3>
            <div class="value"><?php echo $total_hours; ?></div>
        </div>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Credit Hours</th>
                <th>Grade</th>
            </tr>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $g): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g["code"]); ?></td>
                        <td><?php echo htmlspecialchars($g["name"]); ?></td>
                        <td><?php echo $g["credit_hours"]; ?></td>
                        <td>
                            <?php if ($g["grade"]): ?>
                                <span class="badge badge-green"><?php echo htmlspecialchars($g["grade"]); ?></span>
                            <?php else: ?>
                                <span class="badge badge-gray">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No grades to show yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>
