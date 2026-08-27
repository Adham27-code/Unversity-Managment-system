<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "student") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$success = "";
$error = "";

$stmt = $conn->prepare("SELECT id, department_id FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$student_id = $student["id"];

// Handle enrollment
if (isset($_GET["enroll"])) {
    $course_id = (int) $_GET["enroll"];

    $check = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $check->bind_param("ii", $student_id, $course_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $error = "You are already enrolled in this course.";
    } else {
        $ins = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
        $ins->bind_param("ii", $student_id, $course_id);
        $ins->execute();
        $success = "Enrolled successfully!";
    }
}

$courses = $conn->query("
    SELECT courses.id, courses.name, courses.code, courses.credit_hours,
           departments.name AS department_name, users.name AS doctor_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = courses.id AND e.student_id = $student_id) AS is_enrolled
    FROM courses
    JOIN departments ON courses.department_id = departments.id
    LEFT JOIN doctors ON courses.doctor_id = doctors.id
    LEFT JOIN users ON doctors.user_id = users.id
    ORDER BY courses.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Courses</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Student Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="my_courses.php">My Courses</a>
    <a href="courses.php" class="active">Available Courses</a>
    <a href="grades.php">My Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Available Courses</h1>
            <p>Browse and enroll in courses.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <table>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Department</th>
                <th>Instructor</th>
                <th>Credit Hours</th>
                <th>Actions</th>
            </tr>
            <?php while ($c = $courses->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c["code"]); ?></td>
                    <td><?php echo htmlspecialchars($c["name"]); ?></td>
                    <td><?php echo htmlspecialchars($c["department_name"]); ?></td>
                    <td><?php echo $c["doctor_name"] ? htmlspecialchars($c["doctor_name"]) : "TBA"; ?></td>
                    <td><?php echo $c["credit_hours"]; ?></td>
                    <td>
                        <?php if ($c["is_enrolled"] > 0): ?>
                            <span class="badge badge-green">Enrolled</span>
                        <?php else: ?>
                            <a class="btn btn-success btn-sm" href="courses.php?enroll=<?php echo $c['id']; ?>">Enroll</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
