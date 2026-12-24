```php
<?php
require_once "db.php";

session_start();

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["shipping_address"] ?? "");

    if (
        $username === "" ||
        $password === "" ||
        $firstName === "" ||
        $lastName === "" ||
        $email === "" ||
        $phone === "" ||
        $address === ""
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

            if ($stmt->execute()) {

                $message = "Account created successfully! You can now login.";

            } else {

                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Signup | Online Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="topbar">
    <div class="brand">
        <span class="brand-mark">B</span>
        <span class="brand-light">Online Bookstore</span>
    </div>

    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="customer_login.php">Login</a>
        <a href="customer_signup.php" class="active">Sign Up</a>
    </nav>
</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>Create Customer Account</h1>
            <p class="subtext">
                Join our bookstore and start exploring your favorite books.
            </p>
        </div>
    </div>

    <section class="panel" style="max-width: 700px; margin: auto;">

        <div class="panel-head">
            <h2>Personal Information</h2>
        </div>

        <?php if ($message !== ""): ?>
            <div style="background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <strong>✓ Success!</strong>
                <?php echo h($message); ?>

                <p>
                    <a href="customer_login.php" class="btn">
                        Login Now
                    </a>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <strong>✗ Error!</strong>
                <?php echo h($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required>
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required>
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Phone *</label>
                    <input type="text" name="phone" required>
                </div>

                <div class="form-group">
                    <label>Shipping Address *</label>
                    <input type="text" name="shipping_address" required>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn">
                    Create Account
                </button>

                <a href="customer_login.php" class="btn btn-light">
                    Already have an account? Login
                </a>
            </div>

        </form>

    </section>

</main>

<footer class="footer">
    Online Bookstore &copy; <?php echo date("Y"); ?>
</footer>

</body>
</html>
