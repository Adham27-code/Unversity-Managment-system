<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$error = "";
$success = "";

// ---- Delete ----
if (isset($_GET["delete"])) {
    $id = (int) $_GET["delete"];
    $stmt = $conn->prepare("SELECT user_id FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $del = $conn->prepare("DELETE FROM users WHERE id = ?");
        $del->bind_param("i", $row["user_id"]);
        $del->execute(); // cascades to students table
        $success = "Student deleted successfully.";
    }
}

// ---- Add ----
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "add") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $department_id = (int) $_POST["department_id"];
    $level = (int) $_POST["level"];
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
            $role = "student";
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            $stmt->execute();
            $user_id = $conn->insert_id;

            $student_code = "STU" . date("Y") . str_pad($user_id, 4, "0", STR_PAD_LEFT);
            $stmt2 = $conn->prepare("INSERT INTO students (user_id, department_id, student_code, level, phone) VALUES (?, ?, ?, ?, ?)");
            $stmt2->bind_param("iisis", $user_id, $department_id, $student_code, $level, $phone);
            $stmt2->execute();

            $conn->commit();
            $success = "Student added successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to add student.";
        }
    }
}

// ---- Edit ----
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "edit") {
    $student_id = (int) $_POST["student_id"];
    $name = trim($_POST["name"]);
    $department_id = (int) $_POST["department_id"];
    $level = (int) $_POST["level"];
    $phone = trim($_POST["phone"]);

    $stmt = $conn->prepare("SELECT user_id FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
        $u->bind_param("si", $name, $row["user_id"]);
        $u->execute();

        $s = $conn->prepare("UPDATE students SET department_id = ?, level = ?, phone = ? WHERE id = ?");
        $s->bind_param("iisi", $department_id, $level, $phone, $student_id);
        $s->execute();

        $success = "Student updated successfully.";
    }
}

$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

$students = $conn->query("
    SELECT students.id, users.name, users.email, students.student_code,
           students.level, students.phone, students.department_id, departments.name AS department_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN departments ON students.department_id = departments.id
    ORDER BY students.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>University</h2>
    <div class="role-tag">Admin Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php" class="active">Students</a>
    <a href="doctors.php">Doctors</a>
    <a href="courses.php">Courses</a>
    <a href="departments.php">Departments</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Manage Students</h1>
            <p>Add, edit, or remove student records.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="card">
        <h2>Add New Student</h2>
        <form method="POST" action="students.php">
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
                    <?php $departments->data_seek(0); while ($d = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Level</label>
                <select name="level" required>
                    <option value="1">Level 1</option>
                    <option value="2">Level 2</option>
                    <option value="3">Level 3</option>
                    <option value="4">Level 4</option>
                </select>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <button type="submit" class="btn btn-primary">Add Student</button>
        </form>
    </div>

    <div class="card">
        <h2>All Students</h2>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Code</th>
                <th>Department</th>
                <th>Level</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
            <?php while ($s = $students->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s["name"]); ?></td>
                    <td><?php echo htmlspecialchars($s["email"]); ?></td>
                    <td><?php echo htmlspecialchars($s["student_code"]); ?></td>
                    <td><?php echo htmlspecialchars($s["department_name"]); ?></td>
                    <td><span class="badge badge-blue">Level <?php echo $s["level"]; ?></span></td>
                    <td><?php echo htmlspecialchars($s["phone"]); ?></td>
                    <td>
                        <button class="btn btn-primary btn-sm" onclick="openEdit(<?php echo htmlspecialchars(json_encode($s)); ?>)">Edit</button>
                        <a class="btn btn-danger btn-sm" href="students.php?delete=<?php echo $s['id']; ?>" onclick="return confirm('Delete this student?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="card" id="editCard" style="display:none;">
        <h2>Edit Student</h2>
        <form method="POST" action="students.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="student_id" id="edit_id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" id="edit_name" required>
            </div>
            <div class="form-group">
                <label>Department</label>
                <select name="department_id" id="edit_department_id" required>
                    <?php $departments->data_seek(0); while ($d = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Level</label>
                <select name="level" id="edit_level" required>
                    <option value="1">Level 1</option>
                    <option value="2">Level 2</option>
                    <option value="3">Level 3</option>
                    <option value="4">Level 4</option>
                </select>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" id="edit_phone">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

</div>

<script>
function openEdit(s) {
    document.getElementById('editCard').style.display = 'block';
    document.getElementById('edit_id').value = s.id;
    document.getElementById('edit_name').value = s.name;
    document.getElementById('edit_department_id').value = s.department_id;
    document.getElementById('edit_level').value = s.level;
    document.getElementById('edit_phone').value = s.phone;
    document.getElementById('editCard').scrollIntoView({behavior: 'smooth'});
}
</script>

</body>
</html>
