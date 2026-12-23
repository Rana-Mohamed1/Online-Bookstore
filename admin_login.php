
<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Please enter username and password.';

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, username, password_hash,
                    first_name, role
             FROM Users
             WHERE username = ?"
        );

        $stmt->bind_param('s', $username);
        $stmt->execute();

        $admin = $stmt->get_result()->fetch_assoc();

        if (
            $admin &&
            password_verify($password, $admin['password_hash']) &&
            $admin['role'] === 'Admin'
        ) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $admin['user_id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['first_name'] = $admin['first_name'];
            $_SESSION['role'] = $admin['role'];

            header('Location: admin_dashboard.php');
            exit;

        } else {

            $error = 'Invalid admin username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="panel" style="max-width: 500px; margin: 60px auto;">

    <h1>Admin Login</h1>

    <p class="subtext">
        Sign in to manage the bookstore system.
    </p>

    <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn">Login</button>

    </form>

    <p>
        <a href="index.php">Back to Home</a>
    </p>

</div>

</body>
</html>
