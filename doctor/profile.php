<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "doctor") {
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

    $d = $conn->prepare("UPDATE doctors SET phone = ? WHERE user_id = ?");
    $d->bind_param("si", $phone, $user_id);
    $d->execute();

    $_SESSION["name"] = $name;
    $success = "Profile updated successfully.";
}

$stmt = $conn->prepare("
    SELECT users.name, users.email, doctors.phone, departments.name AS department_name
    FROM doctors
    JOIN users ON doctors.user_id = users.id
    JOIN departments ON doctors.department_id = departments.id
    WHERE doctors.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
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
    <div class="role-tag">Doctor Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="courses.php">My Courses</a>
    <a href="grades.php">Manage Grades</a>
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
                <input type="text" name="name" value="<?php echo htmlspecialchars($doctor["name"]); ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?php echo htmlspecialchars($doctor["email"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Department</label>
                <input type="text" value="<?php echo htmlspecialchars($doctor["department_name"]); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($doctor["phone"]); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

</div>

</body>
</html>
