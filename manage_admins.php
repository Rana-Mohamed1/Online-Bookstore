
<?php
require_once 'db.php';
require_once 'admin_auth.php';

$pageTitle = 'Admin Management';

$message = '';
$error = '';

$editId = (int)($_GET['edit'] ?? 0);

// Handle form actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // ADD ADMIN
    if ($action === 'add') {

        $username = trim($_POST['username'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            $username === '' || $firstName === '' ||
            $lastName === '' || $email === '' ||
            $password === '' || $confirmPassword === ''
        ) {
            $error = 'Please fill in all required fields.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';

        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';

        } else {

            $check = $conn->prepare(
                "SELECT user_id FROM Users
                 WHERE username = ? OR email = ?"
            );

            $check->bind_param("ss", $username, $email);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {

                $error = 'Username or email already exists.';

            } else {

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'Admin';

                $stmt = $conn->prepare(
                    "INSERT INTO Users
                    (username, password_hash, first_name, last_name,
                     email, phone, role)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssssss",
                    $username,
                    $passwordHash,
                    $firstName,
                    $lastName,
                    $email,
                    $phone,
                    $role
                );

                if ($stmt->execute()) {
                    $message = 'Admin account created successfully.';
                } else {
                    $error = 'Could not create admin account.';
                }

                $stmt->close();
            }

            $check->close();
        }

        $editId = 0;
    }


    // UPDATE ADMIN
    elseif ($action === 'update') {

        $editId = (int)($_POST['edit_id'] ?? 0);

        $username = trim($_POST['username'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            $username === '' || $firstName === '' ||
            $lastName === '' || $email === ''
        ) {
            $error = 'Please fill in all required fields.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';

        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';

        } else {

            // Check username and email, excluding this admin.
            $check = $conn->prepare(
                "SELECT user_id FROM Users
                 WHERE (username = ? OR email = ?)
                 AND user_id != ?"
            );

            $check->bind_param("ssi", $username, $email, $editId);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {

                $error = 'Username or email already exists.';

            } else {

                if ($password !== '') {

                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "UPDATE Users
                         SET username = ?, first_name = ?, last_name = ?,
                             email = ?, phone = ?, password_hash = ?
                         WHERE user_id = ? AND role = 'Admin'"
                    );

                    $stmt->bind_param(
                        "ssssssi",
                        $username,
                        $firstName,
                        $lastName,
                        $email,
                        $phone,
                        $passwordHash,
                        $editId
                    );

                } else {

                    // Keep the old password.
                    $stmt = $conn->prepare(
                        "UPDATE Users
                         SET username = ?, first_name = ?, last_name = ?,
                             email = ?, phone = ?
                         WHERE user_id = ? AND role = 'Admin'"
                    );

                    $stmt->bind_param(
                        "sssssi",
                        $username,
                        $firstName,
                        $lastName,
                        $email,
                        $phone,
                        $editId
                    );
                }

                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    $message = 'Admin details updated successfully.';
                    $editId = 0;
                } else {
                    $error = 'Could not update admin account.';
                }

                $stmt->close();
            }

            $check->close();
        }
    }


    // DELETE ADMIN
    elseif ($action === 'delete') {

        $deleteId = (int)($_POST['admin_id'] ?? 0);

        if ($deleteId === (int)$_SESSION['user_id']) {

            $error = 'You cannot delete your own account.';

        } else {

            $countResult = $conn->query(
                "SELECT COUNT(*) AS total
                 FROM Users
                 WHERE role = 'Admin'"
            );

            $adminCount = (int)$countResult->fetch_assoc()['total'];

            if ($adminCount <= 1) {

                $error = 'You cannot delete the last admin account.';

            } else {

                $stmt = $conn->prepare(
                    "DELETE FROM Users
                     WHERE user_id = ? AND role = 'Admin'"
                );

                $stmt->bind_param("i", $deleteId);

                try {

                    if ($stmt->execute() && $stmt->affected_rows > 0) {
                        $message = 'Admin account deleted successfully.';
                    } else {
                        $error = 'Admin account was not found.';
                    }

                } catch (mysqli_sql_exception $e) {
                    $error = 'Cannot delete this admin account.';
                }

                $stmt->close();
            }
        }

        $editId = 0;
    }
}


// Get admin data for editing.
$adminToEdit = null;

if ($editId > 0) {

    $stmt = $conn->prepare(
        "SELECT user_id, username, first_name, last_name, email, phone
         FROM Users
         WHERE user_id = ? AND role = 'Admin'"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $adminToEdit = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$adminToEdit) {
        $error = 'Admin account not found.';
        $editId = 0;
    }
}


// Get all admins.
$admins = $conn->query(
    "SELECT user_id, username, first_name, last_name, email, phone
     FROM Users
     WHERE role = 'Admin'
     ORDER BY user_id"
);

include 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Admin Management</h1>
        <p class="subtext">
            Create, edit, and manage administrator accounts.
        </p>
    </div>

    <a class="btn secondary" href="admin_dashboard.php">
        Back to Dashboard
    </a>
</div>


<?php if ($message !== ''): ?>
    <div class="success"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="error"><?= h($error) ?></div>
<?php endif; ?>


<section class="panel">

    <?php if ($adminToEdit): ?>

        <h2>Edit Admin</h2>

        <form method="POST">

            <input type="hidden" name="action" value="update">
            <input type="hidden" name="edit_id"
                   value="<?= (int)$adminToEdit['user_id'] ?>">

            <div class="form-grid">

                <div>
                    <label>Username *</label>
                    <input type="text" name="username"
                           value="<?= h($adminToEdit['username']) ?>"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Email *</label>
                    <input type="email" name="email"
                           value="<?= h($adminToEdit['email']) ?>"
                           maxlength="100" required>
                </div>

                <div>
                    <label>First Name *</label>
                    <input type="text" name="first_name"
                           value="<?= h($adminToEdit['first_name']) ?>"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Last Name *</label>
                    <input type="text" name="last_name"
                           value="<?= h($adminToEdit['last_name']) ?>"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Phone</label>
                    <input type="text" name="phone"
                           value="<?= h($adminToEdit['phone'] ?? '') ?>"
                           maxlength="20">
                </div>

                <div>
                    <label>New Password</label>
                    <input type="password" name="password">
                    <small>Leave blank to keep the current password.</small>
                </div>

                <div>
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password">
                </div>

            </div>

            <button type="submit" class="btn">
                Save Changes
            </button>

            <a class="btn secondary" href="manage_admins.php">
                Cancel
            </a>

        </form>

    <?php else: ?>

        <h2>Add New Admin</h2>

        <form method="POST">

            <input type="hidden" name="action" value="add">

            <div class="form-grid">

                <div>
                    <label>Username *</label>
                    <input type="text" name="username"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Email *</label>
                    <input type="email" name="email"
                           maxlength="100" required>
                </div>

                <div>
                    <label>First Name *</label>
                    <input type="text" name="first_name"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Last Name *</label>
                    <input type="text" name="last_name"
                           maxlength="50" required>
                </div>

                <div>
                    <label>Phone</label>
                    <input type="text" name="phone"
                           maxlength="20">
                </div>

                <div>
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>

                <div>
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>

            </div>

            <button type="submit" class="btn">
                Create Admin
            </button>

        </form>

    <?php endif; ?>

</section>


<section class="panel">

    <h2>Existing Admins</h2>

    <div class="table-wrap">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($admins->num_rows > 0): ?>

                    <?php while ($admin = $admins->fetch_assoc()): ?>

                        <tr>
                            <td><?= (int)$admin['user_id'] ?></td>

                            <td><?= h($admin['username']) ?></td>

                            <td>
                                <?= h($admin['first_name'] . ' ' . $admin['last_name']) ?>
                            </td>

                            <td><?= h($admin['email']) ?></td>

                            <td><?= h($admin['phone'] ?? '') ?></td>

                            <td>

                                <a class="btn secondary"
                                   href="manage_admins.php?edit=<?= (int)$admin['user_id'] ?>">
                                    Edit
                                </a>

                                <?php if ((int)$admin['user_id'] !== (int)$_SESSION['user_id']): ?>

                                    <form method="POST"
                                          style="display:inline;"
                                          onsubmit="return confirm('Are you sure you want to delete this admin?');">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="admin_id"
                                               value="<?= (int)$admin['user_id'] ?>">

                                        <button type="submit" class="btn danger">
                                            Delete
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="subtext">Current account</span>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No admin accounts found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</section>

<?php include 'includes/footer.php'; ?>
