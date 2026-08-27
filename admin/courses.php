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
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $success = "Course deleted successfully.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $name = trim($_POST["name"]);
    $code = trim($_POST["code"]);
    $department_id = (int) $_POST["department_id"];
    $doctor_id = $_POST["doctor_id"] !== "" ? (int) $_POST["doctor_id"] : null;
    $credit_hours = (int) $_POST["credit_hours"];

    $check = $conn->prepare("SELECT id FROM courses WHERE code = ?");
    $check->bind_param("s", $code);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $error = "Course code already exists.";
    } else {
        $stmt = $conn->prepare("INSERT INTO courses (name, code, department_id, doctor_id, credit_hours) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiii", $name, $code, $department_id, $doctor_id, $credit_hours);
        $stmt->execute();
        $success = "Course added successfully.";
    }
}

$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");
$doctors = $conn->query("
    SELECT doctors.id, users.name FROM doctors
    JOIN users ON doctors.user_id = users.id
    ORDER BY users.name
");

$courses = $conn->query("
    SELECT courses.id, courses.name, courses.code, courses.credit_hours,
           departments.name AS department_name, users.name AS doctor_name,
           (SELECT COUNT(*) FROM enrollments WHERE enrollments.course_id = courses.id) AS student_count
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
    <title>Manage Courses</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Admin Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="doctors.php">Doctors</a>
    <a href="courses.php" class="active">Courses</a>
    <a href="departments.php">Departments</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Manage Courses</h1>
            <p>Create courses and assign instructors.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <h2>Add New Course</h2>
        <form method="POST" action="courses.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Course Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Course Code</label>
                <input type="text" name="code" required>
            </div>
            <div class="form-group">
                <label>Department</label>
                <select name="department_id" required>
                    <?php $departments->data_seek(0); while ($d = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Doctor (optional)</label>
                <select name="doctor_id">
                    <option value="">-- Unassigned --</option>
                    <?php $doctors->data_seek(0); while ($doc = $doctors->fetch_assoc()): ?>
                        <option value="<?php echo $doc['id']; ?>"><?php echo htmlspecialchars($doc['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Credit Hours</label>
                <input type="number" name="credit_hours" value="3" min="1" max="6" required>
            </div>
            <button type="submit" class="btn btn-primary">Add Course</button>
        </form>
    </div>

    <div class="card">
        <h2>All Courses</h2>
        <table>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Department</th>
                <th>Doctor</th>
                <th>Credit Hours</th>
                <th>Enrolled</th>
                <th>Actions</th>
            </tr>
            <?php while ($c = $courses->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c["code"]); ?></td>
                    <td><?php echo htmlspecialchars($c["name"]); ?></td>
                    <td><?php echo htmlspecialchars($c["department_name"]); ?></td>
                    <td><?php echo $c["doctor_name"] ? htmlspecialchars($c["doctor_name"]) : '<span class="badge badge-gray">Unassigned</span>'; ?></td>
                    <td><?php echo $c["credit_hours"]; ?></td>
                    <td><span class="badge badge-blue"><?php echo $c["student_count"]; ?></span></td>
                    <td>
                        <a class="btn btn-danger btn-sm" href="courses.php?delete=<?php echo $c['id']; ?>" onclick="return confirm('Delete this course?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
