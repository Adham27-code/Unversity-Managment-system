<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$students_count = $conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()["c"];
$doctors_count = $conn->query("SELECT COUNT(*) AS c FROM doctors")->fetch_assoc()["c"];
$courses_count = $conn->query("SELECT COUNT(*) AS c FROM courses")->fetch_assoc()["c"];
$departments_count = $conn->query("SELECT COUNT(*) AS c FROM departments")->fetch_assoc()["c"];

$recent_students = $conn->query("
    SELECT users.name, students.student_code, departments.name AS department_name, students.level
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN departments ON students.department_id = departments.id
    ORDER BY students.id DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Admin Panel</div>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="doctors.php">Doctors</a>
    <a href="courses.php">Courses</a>
    <a href="departments.php">Departments</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION["name"]); ?>!</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Students</h3>
            <div class="value"><?php echo $students_count; ?></div>
        </div>
        <div class="stat-card green">
            <h3>Total Doctors</h3>
            <div class="value"><?php echo $doctors_count; ?></div>
        </div>
        <div class="stat-card orange">
            <h3>Total Courses</h3>
            <div class="value"><?php echo $courses_count; ?></div>
        </div>
        <div class="stat-card purple">
            <h3>Departments</h3>
            <div class="value"><?php echo $departments_count; ?></div>
        </div>
    </div>

    <div class="card">
        <h2>Recently Added Students</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Student Code</th>
                <th>Department</th>
                <th>Level</th>
            </tr>
            <?php while ($row = $recent_students->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["name"]); ?></td>
                    <td><?php echo htmlspecialchars($row["student_code"]); ?></td>
                    <td><?php echo htmlspecialchars($row["department_name"]); ?></td>
                    <td><?php echo htmlspecialchars($row["level"]); ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
