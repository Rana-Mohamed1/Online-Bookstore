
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
    <title>Edit Profile</title>
</head>
<body>

<h1>Edit My Profile</h1>

<?php if ($message != ""): ?>
    <p style="color:green;"><?php echo h($message); ?></p>
<?php endif; ?>

<?php if ($error != ""): ?>
    <p style="color:red;"><?php echo h($error); ?></p>
<?php endif; ?>

<form method="POST">

    <label>Username:</label>
    <input type="text"
           value="<?php echo h($user["username"]); ?>"
           disabled>

    <br><br>

    <label>First Name:</label>
    <input type="text"
           name="first_name"
           value="<?php echo h($user["first_name"]); ?>"
           required>

    <br><br>

    <label>Last Name:</label>
    <input type="text"
           name="last_name"
           value="<?php echo h($user["last_name"]); ?>"
           required>

    <br><br>

    <label>Email:</label>
    <input type="email"
           name="email"
           value="<?php echo h($user["email"]); ?>"
           required>

    <br><br>

    <label>Phone:</label>
    <input type="text"
           name="phone"
           value="<?php echo h($user["phone"]); ?>">

    <br><br>

    <label>Shipping Address:</label>
    <input type="text"
           name="shipping_address"
           value="<?php echo h($user["shipping_address"]); ?>">

    <br><br>

    <label>New Password (leave empty if unchanged):</label>
    <input type="password" name="password">

    <br><br>

    <button type="submit">Update Profile</button>

</form>

<br>

<a href="customer_home.php">Back to Home</a>

</body>
</html>
