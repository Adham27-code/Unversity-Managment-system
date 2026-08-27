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

$success = "";

// Verify course belongs to this doctor
$course_id = isset($_GET["course_id"]) ? (int) $_GET["course_id"] : (isset($_POST["course_id"]) ? (int) $_POST["course_id"] : 0);

$courseStmt = $conn->prepare("SELECT id, name, code FROM courses WHERE id = ? AND doctor_id = ?");
$courseStmt->bind_param("ii", $course_id, $doctor_id);
$courseStmt->execute();
$course = $courseStmt->get_result()->fetch_assoc();

if (!$course) {
    header("Location: courses.php");
    exit();
}

// Handle grade update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["enrollment_id"])) {
    $enrollment_id = (int) $_POST["enrollment_id"];
    $grade = trim($_POST["grade"]);

    $update = $conn->prepare("
        UPDATE enrollments
        SET grade = ?
        WHERE id = ? AND course_id = ?
    ");
    $update->bind_param("sii", $grade, $enrollment_id, $course_id);
    $update->execute();
    $success = "Grade updated successfully.";
}

$roster = $conn->query("
    SELECT enrollments.id AS enrollment_id, users.name, students.student_code, enrollments.grade
    FROM enrollments
    JOIN students ON enrollments.student_id = students.id
    JOIN users ON students.user_id = users.id
    WHERE enrollments.course_id = $course_id
    ORDER BY users.name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Grades</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Doctor Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="courses.php">My Courses</a>
    <a href="grades.php" class="active">Manage Grades</a>
    <a href="profile.php">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Manage Grades</h1>
            <p><?php echo htmlspecialchars($course["code"]); ?> — <?php echo htmlspecialchars($course["name"]); ?></p>
        </div>
        <a href="courses.php" class="btn btn-primary btn-sm">Back to Courses</a>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <table>
            <tr>
                <th>Student Code</th>
                <th>Name</th>
                <th>Current Grade</th>
                <th>Update Grade</th>
            </tr>
            <?php if ($roster->num_rows > 0): ?>
                <?php while ($r = $roster->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r["student_code"]); ?></td>
                        <td><?php echo htmlspecialchars($r["name"]); ?></td>
                        <td>
                            <?php if ($r["grade"]): ?>
                                <span class="badge badge-green"><?php echo htmlspecialchars($r["grade"]); ?></span>
                            <?php else: ?>
                                <span class="badge badge-gray">Not graded</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="grades.php?course_id=<?php echo $course_id; ?>" style="display:flex; gap:8px;">
                                <input type="hidden" name="enrollment_id" value="<?php echo $r['enrollment_id']; ?>">
                                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                <select name="grade" style="width:100px;">
                                    <option value="">--</option>
                                    <?php foreach (["A", "B+", "B", "C+", "C", "D", "F"] as $g): ?>
                                        <option value="<?php echo $g; ?>" <?php echo $r["grade"] === $g ? "selected" : ""; ?>><?php echo $g; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No students enrolled in this course yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>
