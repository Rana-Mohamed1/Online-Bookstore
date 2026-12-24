```php
<?php
session_start();

require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Customer") {
    redirect_to("customer_login.php");
}

$user_id = $_SESSION["user_id"];
$message = "";
$error = "";

$stmt = $conn->prepare(
    "SELECT username, first_name, last_name, email, phone, shipping_address
     FROM users
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $shipping_address = trim($_POST["shipping_address"]);
    $password = $_POST["password"];

    if (empty($first_name) || empty($last_name) || empty($email)) {

        $error = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        if (!empty($password)) {

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "UPDATE users
                 SET first_name = ?, last_name = ?, email = ?,
                     phone = ?, shipping_address = ?, password_hash = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param(
                "ssssssi",
                $first_name,
                $last_name,
                $email,
                $phone,
                $shipping_address,
                $password_hash,
                $user_id
            );

        } else {

            $stmt = $conn->prepare(
                "UPDATE users
                 SET first_name = ?, last_name = ?, email = ?,
                     phone = ?, shipping_address = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param(
                "sssssi",
                $first_name,
                $last_name,
                $email,
                $phone,
                $shipping_address,
                $user_id
            );
        }

        if ($stmt->execute()) {

            $_SESSION["first_name"] = $first_name;

            $message = "Profile updated successfully!";

        } else {

            $error = "Email may already be used by another account.";
        }
    }

    $stmt = $conn->prepare(
        "SELECT username, first_name, last_name, email, phone, shipping_address
         FROM users
         WHERE user_id = ?"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile | Online Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topbar">
    <div class="brand">
        <span class="brand-mark">B</span>
        <span class="brand-light">Online Bookstore</span>
    </div>

    <nav class="main-nav">
        <a href="customer_home.php">Home</a>
        <a href="customer_books.php">Books</a>
        <a href="customer_cart.php">My Cart</a>
        <a href="customer_orders.php">My Orders</a>
        <a href="customer_profile.php" class="active">My Profile</a>
        <a href="customer_logout.php">Logout</a>
    </nav>
</header>

<main class="container">

    <div class="page-head">
        <div>
            <h1>My Profile</h1>
            <p class="subtext">
                Manage your personal information and account details.
            </p>
        </div>
    </div>

    <?php if ($message != ""): ?>
        <div style="background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <strong>✓ Success!</strong>
            
             <?php echo h($message); ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if ($error != ""): ?>
        <div class="panel">
            <p class="badge badge-danger">
                <?php echo h($error); ?>
            </p>
        </div>
    <?php endif; ?>

    <section class="panel">

        <div class="panel-head">
            <h2>Personal Information</h2>
        </div>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text"
                           value="<?php echo h($user["username"]); ?>"
                           disabled>
                </div>

                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text"
                           name="first_name"
                           value="<?php echo h($user["first_name"]); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text"
                           name="last_name"
                           value="<?php echo h($user["last_name"]); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email"
                           name="email"
                           value="<?php echo h($user["email"]); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="text"
                           name="phone"
                           value="<?php echo h($user["phone"]); ?>">
                </div>

                <div class="form-group">
                    <label>Shipping Address</label>
                    <input type="text"
                           name="shipping_address"
                           value="<?php echo h($user["shipping_address"]); ?>">
                </div>

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password"
                           name="password"
                           placeholder="Leave empty to keep current password">
                </div>

            </div>

            <p class="subtext">
                Fields marked with * are required.
            </p>

            <div class="form-actions">
                <button type="submit" class="btn">
                    Update Profile
                </button>

                <a href="customer_home.php" class="btn btn-light">
                    Back to Home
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
```