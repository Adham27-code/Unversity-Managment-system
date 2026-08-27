<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "doctor") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$sql = "SELECT
            users.name,
            users.email,
            doctors.id AS doctor_id,
            doctors.phone,
            departments.name AS department_name
        FROM doctors
        JOIN users ON doctors.user_id = users.id
        JOIN departments ON doctors.department_id = departments.id
        WHERE doctors.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();

$courses_count = 0;
$students_count = 0;

if ($doctor) {
    $doctor_id = $doctor["doctor_id"];

    $courses_count = $conn->query("SELECT COUNT(*) AS c FROM courses WHERE doctor_id = $doctor_id")->fetch_assoc()["c"];

    $students_count = $conn->query("
        SELECT COUNT(DISTINCT enrollments.student_id) AS c
        FROM enrollments
        JOIN courses ON enrollments.course_id = courses.id
        WHERE courses.doctor_id = $doctor_id
    ")->fetch_assoc()["c"];

    $my_courses = $conn->query("
        SELECT courses.name, courses.code, courses.credit_hours,
               (SELECT COUNT(*) FROM enrollments WHERE enrollments.course_id = courses.id) AS enrolled
        FROM courses
        WHERE courses.doctor_id = $doctor_id
        ORDER BY courses.id DESC
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Doctor Panel</div>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="courses.php">My Courses</a>
    <a href="grades.php">Manage Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Doctor Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($doctor["name"]); ?>!</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Courses Teaching</h3>
            <div class="value"><?php echo $courses_count; ?></div>
        </div>
        <div class="stat-card green">
            <h3>Total Students</h3>
            <div class="value"><?php echo $students_count; ?></div>
        </div>
    </div>

    <div class="info">
        <h2>My Information</h2>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($doctor["name"]); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($doctor["email"]); ?></p>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($doctor["department_name"]); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($doctor["phone"]); ?></p>
    </div>

    <div class="card">
        <h2>My Courses</h2>
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Credit Hours</th>
                <th>Enrolled Students</th>
            </tr>
            <?php if ($doctor && $my_courses->num_rows > 0): ?>
                <?php while ($c = $my_courses->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c["code"]); ?></td>
                        <td><?php echo htmlspecialchars($c["name"]); ?></td>
                        <td><?php echo $c["credit_hours"]; ?></td>
                        <td><span class="badge badge-blue"><?php echo $c["enrolled"]; ?></span></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No courses assigned yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>
