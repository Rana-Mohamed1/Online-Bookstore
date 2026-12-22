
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

