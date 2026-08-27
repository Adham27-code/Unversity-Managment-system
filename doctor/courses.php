<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "doctor") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
$doctor_id = $doctor["id"];

$courses = $conn->query("
    SELECT courses.id, courses.name, courses.code, courses.credit_hours,
           (SELECT COUNT(*) FROM enrollments WHERE enrollments.course_id = courses.id) AS enrolled
    FROM courses
    WHERE courses.doctor_id = $doctor_id
    ORDER BY courses.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Doctor Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="courses.php" class="active">My Courses</a>
    <a href="grades.php">Manage Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>My Courses</h1>
            <p>Courses you are currently teaching.</p>
        </div>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Credit Hours</th>
                <th>Enrolled Students</th>
                <th>Actions</th>
            </tr>
            <?php if ($courses->num_rows > 0): ?>
                <?php while ($c = $courses->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c["code"]); ?></td>
                        <td><?php echo htmlspecialchars($c["name"]); ?></td>
                        <td><?php echo $c["credit_hours"]; ?></td>
                        <td><span class="badge badge-blue"><?php echo $c["enrolled"]; ?></span></td>
                        <td>
                            <a class="btn btn-primary btn-sm" href="grades.php?course_id=<?php echo $c['id']; ?>">Manage Grades</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5">No courses assigned yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>
