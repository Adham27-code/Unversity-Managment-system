<?php
session_start();
require_once "../config/database.php";

$error = "";
$success = "";

$departments = $conn->query("SELECT id, name FROM departments ORDER BY name");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $role = $_POST["role"];
    $department_id = (int) $_POST["department_id"];
    $phone = trim($_POST["phone"]);

    if ($name === "" || $email === "" || $password === "" || !in_array($role, ["student", "doctor"])) {
        $error = "Please fill in all required fields.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "This email is already registered.";
        } else {
            $conn->begin_transaction();
            try {
                $hashed = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $name, $email, $hashed, $role);
                $stmt->execute();
                $user_id = $conn->insert_id;

                if ($role === "student") {
                    $student_code = "STU" . date("Y") . str_pad($user_id, 4, "0", STR_PAD_LEFT);
                    $stmt2 = $conn->prepare("INSERT INTO students (user_id, department_id, student_code, level, phone) VALUES (?, ?, ?, 1, ?)");
                    $stmt2->bind_param("iiss", $user_id, $department_id, $student_code, $phone);
                    $stmt2->execute();
                } else {
                    $stmt2 = $conn->prepare("INSERT INTO doctors (user_id, department_id, phone) VALUES (?, ?, ?)");
                    $stmt2->bind_param("iis", $user_id, $department_id, $phone);
                    $stmt2->execute();
                }

                $conn->commit();
                $success = "Account created successfully! You can now log in.";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - University Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-box">
        <h2>Create Account</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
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
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <div class="form-group">
                <label>I am a</label>
                <select name="role" required>
                    <option value="student">Student</option>
                    <option value="doctor">Doctor</option>
                </select>
            </div>
            <div class="form-group">
                <label>Department</label>
                <select name="department_id" required>
                    <?php while ($dept = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Register</button>
        </form>

        <div class="switch-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

</body>
</html>
