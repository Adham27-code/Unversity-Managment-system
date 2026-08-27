<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "student") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$sql = "SELECT
            users.name,
            users.email,
            students.id AS student_id,
            students.student_code,
            students.level,
            students.phone,
            departments.name AS department_name
        FROM students
        JOIN users ON students.user_id = users.id
        JOIN departments ON students.department_id = departments.id
        WHERE students.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$student_id = $student["student_id"];

$courses_count = $conn->query("SELECT COUNT(*) AS c FROM enrollments WHERE student_id = $student_id")->fetch_assoc()["c"];
$graded_count = $conn->query("SELECT COUNT(*) AS c FROM enrollments WHERE student_id = $student_id AND grade IS NOT NULL")->fetch_assoc()["c"];

$recent_courses = $conn->query("
    SELECT courses.name, courses.code, enrollments.grade
    FROM enrollments
    JOIN courses ON enrollments.course_id = courses.id
    WHERE enrollments.student_id = $student_id
    ORDER BY enrollments.id DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<div class="sidebar">

    <h2>University</h2>

    <div class="role-tag">Student Panel</div>

    <a href="dashboard.php" class="active">Dashboard</a>

    <a href="my_courses.php">My Courses</a>

    <a href="courses.php">Available Courses</a>

    <a href="grades.php">My Grades</a>

    <a href="profile.php">Profile</a>

    <a href="../auth/logout.php" class="logout">Logout</a>

</div>


<div class="main">

    <div class="header">

        <div>
            <h1>Student Dashboard</h1>

            <p>
                Welcome, <?php echo htmlspecialchars($student["name"]); ?>!
            </p>
        </div>

    </div>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Enrolled Courses</h3>
            <div class="value"><?php echo $courses_count; ?></div>
        </div>

        <div class="stat-card green">
            <h3>Graded Courses</h3>
            <div class="value"><?php echo $graded_count; ?></div>
        </div>

        <div class="stat-card orange">
            <h3>Current Level</h3>
            <div class="value"><?php echo htmlspecialchars($student["level"]); ?></div>
        </div>

    </div>


    <div class="info">

        <h2>Student Information</h2>

        <p>
            <strong>Name:</strong>
            <?php echo htmlspecialchars($student["name"]); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($student["email"]); ?>
        </p>

        <p>
            <strong>Student Code:</strong>
            <?php echo htmlspecialchars($student["student_code"]); ?>
        </p>

        <p>
            <strong>Department:</strong>
            <?php echo htmlspecialchars($student["department_name"]); ?>
        </p>

        <p>
            <strong>Level:</strong>
            <?php echo htmlspecialchars($student["level"]); ?>
        </p>

        <p>
            <strong>Phone:</strong>
            <?php echo htmlspecialchars($student["phone"]); ?>
        </p>

    </div>

    <div class="card">
        <h2>Recent Courses</h2>
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Grade</th>
            </tr>
            <?php if ($recent_courses->num_rows > 0): ?>
                <?php while ($c = $recent_courses->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c["code"]); ?></td>
                        <td><?php echo htmlspecialchars($c["name"]); ?></td>
                        <td>
                            <?php if ($c["grade"]): ?>
                                <span class="badge badge-green"><?php echo htmlspecialchars($c["grade"]); ?></span>
                            <?php else: ?>
                                <span class="badge badge-gray">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3">You are not enrolled in any courses yet. <a href="courses.php">Browse available courses</a>.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>

</html>
