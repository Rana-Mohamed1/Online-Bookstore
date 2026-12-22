
<?php
require_once 'db.php';

session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Please enter username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, username, password_hash,
                    first_name, last_name, role
             FROM Users
             WHERE username = ?"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {

            if ($user['role'] !== 'Customer') {

                $error = "This login is for customers only.";

            } else {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['role'] = $user['role'];

                header("Location: customer_home.php");
                exit;
            }

        } else {

            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="panel" style="max-width: 500px; margin: 40px auto;">

    <h1>Customer Login</h1>

    <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <div class="field">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>

        <div class="field">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit" class="btn">
            Login
        </button>

    </form>

    <p>
        Don't have an account?
        <a href="customer_signup.php">Sign Up</a>
    </p>

</div>

</body>
</html>
