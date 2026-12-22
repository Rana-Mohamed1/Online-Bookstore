
<?php
require_once 'db.php';

session_start();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');

    if (
        $username === '' ||
        $password === '' ||
        $firstName === '' ||
        $lastName === '' ||
        $email === '' ||
        $phone === '' ||
        $address === ''
    ) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {

        $stmt = $conn->prepare(
            "SELECT user_id FROM Users
             WHERE username = ? OR email = ?"
        );

        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();

        $existingUser = $stmt->get_result()->fetch_assoc();

        if ($existingUser) {

            $error = "Username or email already exists.";

        } else {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO Users
                (username, password_hash, first_name, last_name,
                 email, phone, shipping_address, role)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Customer')"
            );

            $stmt->bind_param(
                "sssssss",
                $username,
                $passwordHash,
                $firstName,
                $lastName,
                $email,
                $phone,
                $address
            );

            $stmt->execute();

            $message = "Account created successfully! You can now login.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Signup</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="panel" style="max-width: 500px; margin: 40px auto;">

    <h1>Create Customer Account</h1>

    <?php if ($message !== ''): ?>
        <div class="alert success">
            <?= h($message) ?>
        </div>
    <?php endif; ?>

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

        <div class="field">
            <label>First Name</label>
            <input type="text" name="first_name" required>
        </div>

        <div class="field">
            <label>Last Name</label>
            <input type="text" name="last_name" required>
        </div>

        <div class="field">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>

        <div class="field">
            <label>Phone</label>
            <input type="text" name="phone" required>
        </div>

        <div class="field">
            <label>Shipping Address</label>
            <input type="text" name="shipping_address" required>
        </div>

        <button type="submit" class="btn">
            Sign Up
        </button>

    </form>

    <p>
        Already have an account?
        <a href="customer_login.php">Login</a>
    </p>

</div>

</body>
</html>
