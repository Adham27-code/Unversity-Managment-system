<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "student") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$success = "";

$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$student_id = $student["id"];

if (isset($_GET["unenroll"])) {
    $enrollment_id = (int) $_GET["unenroll"];
    $del = $conn->prepare("DELETE FROM enrollments WHERE id = ? AND student_id = ?");
    $del->bind_param("ii", $enrollment_id, $student_id);
    $del->execute();
    $success = "Unenrolled successfully.";
}

$courses = $conn->query("
    SELECT enrollments.id AS enrollment_id, courses.name, courses.code, courses.credit_hours,
           users.name AS doctor_name, enrollments.grade
    FROM enrollments
    JOIN courses ON enrollments.course_id = courses.id
    LEFT JOIN doctors ON courses.doctor_id = doctors.id
    LEFT JOIN users ON doctors.user_id = users.id
    WHERE enrollments.student_id = $student_id
    ORDER BY enrollments.id DESC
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
    <div class="role-tag">Student Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="my_courses.php" class="active">My Courses</a>
    <a href="courses.php">Available Courses</a>
    <a href="grades.php">My Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>My Courses</h1>
            <p>Courses you are currently enrolled in.</p>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Instructor</th>
                <th>Credit Hours</th>
                <th>Grade</th>
                <th>Actions</th>
            </tr>
            <?php if ($courses->num_rows > 0): ?>
                <?php while ($c = $courses->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c["code"]); ?></td>
                        <td><?php echo htmlspecialchars($c["name"]); ?></td>
                        <td><?php echo $c["doctor_name"] ? htmlspecialchars($c["doctor_name"]) : "TBA"; ?></td>
                        <td><?php echo $c["credit_hours"]; ?></td>
                        <td>
                            <?php if ($c["grade"]): ?>
                                <span class="badge badge-green"><?php echo htmlspecialchars($c["grade"]); ?></span>
                            <?php else: ?>
                                <span class="badge badge-gray">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="btn btn-danger btn-sm" href="my_courses.php?unenroll=<?php echo $c['enrollment_id']; ?>" onclick="return confirm('Unenroll from this course?');">Unenroll</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">You haven't enrolled in any courses yet. <a href="courses.php">Browse available courses</a>.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>
