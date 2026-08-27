<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "student") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);

    $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $u->bind_param("si", $name, $user_id);
    $u->execute();

    $s = $conn->prepare("UPDATE students SET phone = ? WHERE user_id = ?");
    $s->bind_param("si", $phone, $user_id);
    $s->execute();

    $_SESSION["name"] = $name;
    $success = "Profile updated successfully.";
}

$stmt = $conn->prepare("
    SELECT users.name, users.email, students.student_code, students.level,
           students.phone, departments.name AS department_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN departments ON students.department_id = departments.id
    WHERE students.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Student Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="my_courses.php">My Courses</a>
    <a href="courses.php">Available Courses</a>
    <a href="grades.php">My Grades</a>
    <a href="profile.php" class="active">Profile</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>My Profile</h1>
            <p>Update your personal information.</p>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" action="profile.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($student["name"]); ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?php echo htmlspecialchars($student["email"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Student Code</label>
                <input type="text" value="<?php echo htmlspecialchars($student["student_code"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Department</label>
                <input type="text" value="<?php echo htmlspecialchars($student["department_name"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Level</label>
                <input type="text" value="<?php echo htmlspecialchars($student["level"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($student["phone"]); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

</div>

</body>
</html>
