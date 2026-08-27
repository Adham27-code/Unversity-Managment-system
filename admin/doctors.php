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
    $stmt = $conn->prepare("SELECT user_id FROM doctors WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $del = $conn->prepare("DELETE FROM users WHERE id = ?");
        $del->bind_param("i", $row["user_id"]);
        $del->execute();
        $success = "Doctor deleted successfully.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $department_id = (int) $_POST["department_id"];
    $phone = trim($_POST["phone"]);

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $error = "Email already exists.";
    } else {
        $conn->begin_transaction();
        try {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $role = "doctor";
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            $stmt->execute();
            $user_id = $conn->insert_id;

            $stmt2 = $conn->prepare("INSERT INTO doctors (user_id, department_id, phone) VALUES (?, ?, ?)");
            $stmt2->bind_param("iis", $user_id, $department_id, $phone);
            $stmt2->execute();

            $conn->commit();
            $success = "Doctor added successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to add doctor.";
        }
    }
}

$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

$doctors = $conn->query("
    SELECT doctors.id, users.name, users.email, doctors.phone, departments.name AS department_name,
           (SELECT COUNT(*) FROM courses WHERE courses.doctor_id = doctors.id) AS course_count
    FROM doctors
    JOIN users ON doctors.user_id = users.id
    JOIN departments ON doctors.department_id = departments.id
    ORDER BY doctors.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Admin Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="doctors.php" class="active">Doctors</a>
    <a href="courses.php">Courses</a>
    <a href="departments.php">Departments</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Manage Doctors</h1>
            <p>Add or remove teaching staff.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <h2>Add New Doctor</h2>
        <form method="POST" action="doctors.php">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Department</label>
                <select name="department_id" required>
                    <?php while ($d = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <button type="submit" class="btn btn-primary">Add Doctor</button>
        </form>
    </div>

    <div class="card">
        <h2>All Doctors</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Phone</th>
                <th>Courses Teaching</th>
                <th>Actions</th>
            </tr>
            <?php while ($d = $doctors->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($d["name"]); ?></td>
                    <td><?php echo htmlspecialchars($d["email"]); ?></td>
                    <td><?php echo htmlspecialchars($d["department_name"]); ?></td>
                    <td><?php echo htmlspecialchars($d["phone"]); ?></td>
                    <td><span class="badge badge-blue"><?php echo $d["course_count"]; ?></span></td>
                    <td>
                        <a class="btn btn-danger btn-sm" href="doctors.php?delete=<?php echo $d['id']; ?>" onclick="return confirm('Delete this doctor?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>
