<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$error = "";
$success = "";

if (isset($_GET["delete"])) {
    $id = (int) $_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $success = "Department deleted successfully.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $name = trim($_POST["name"]);
    if ($name !== "") {
        $stmt = $conn->prepare("INSERT INTO departments (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $success = "Department added successfully.";
    }
}

$departments = $conn->query("
    SELECT departments.id, departments.name,
           (SELECT COUNT(*) FROM students WHERE students.department_id = departments.id) AS student_count,
           (SELECT COUNT(*) FROM doctors WHERE doctors.department_id = departments.id) AS doctor_count,
           (SELECT COUNT(*) FROM courses WHERE courses.department_id = departments.id) AS course_count
    FROM departments
    ORDER BY departments.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Departments</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Admin Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="doctors.php">Doctors</a>
    <a href="courses.php">Courses</a>
    <a href="departments.php" class="active">Departments</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Manage Departments</h1>
            <p>Organize the university's academic departments.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <h2>Add New Department</h2>
        <form method="POST" action="departments.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Department Name</label>
                <input type="text" name="name" required>
            </div>
            <button type="submit" class="btn btn-primary">Add Department</button>
        </form>
    </div>

    <div class="card">
        <h2>All Departments</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Students</th>
                <th>Doctors</th>
                <th>Courses</th>
                <th>Actions</th>
            </tr>
            <?php while ($d = $departments->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($d["name"]); ?></td>
                    <td><span class="badge badge-blue"><?php echo $d["student_count"]; ?></span></td>
                    <td><span class="badge badge-green"><?php echo $d["doctor_count"]; ?></span></td>
                    <td><span class="badge badge-gray"><?php echo $d["course_count"]; ?></span></td>
                    <td>
                        <a class="btn btn-danger btn-sm" href="departments.php?delete=<?php echo $d['id']; ?>" onclick="return confirm('Delete this department? This may fail if it still has students, doctors, or courses.');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
