
<?php
require_once 'db.php';
require_once 'admin_auth.php';
$pageTitle = 'Publishers & Orders';
$message = '';
$error = '';
// Add a new publisher.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_publisher') {
            $name = trim($_POST['name'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            if ($name === '' || $address === '' || $phone === '') {
                throw new RuntimeException('Publisher name, address, and phone are required');
            }
            // Check maximum lengths.
            if (strlen($name) > 100 || strlen($address) > 100 || strlen($phone) > 20) {
                throw new RuntimeException('Publisher information exceeds the allowed length');
            }
            // Allow digits, spaces, +, -, and parentheses in phone numbers
            $cleanPhone = preg_replace('/[\s\-()]/', '', $phone);
            if (!preg_match('/^\+?[0-9]{7,15}$/', $cleanPhone)) {
                throw new RuntimeException('Please enter a valid phone number');
            }
            $phone = $cleanPhone;
            $stmt = $conn->prepare('INSERT INTO Publishers (name, address, phone) VALUES (?, ?, ?)');
            $stmt->bind_param('sss',$name,$address,$phone);
            $stmt->execute();
            redirect_to('publishers.php?success=' .urlencode('Publisher added successfully.'));
        }
        // Confirm a pending publisher order
        if ($action === 'confirm_order') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            if ($orderId < 1) {
                throw new RuntimeException('Invalid order ID.');
            }
            $conn->begin_transaction();
            $stmt = $conn->prepare("SELECT status FROM Publisher_Orders WHERE order_id = ? FOR UPDATE");
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            if (!$order) {
                throw new RuntimeException('Publisher order was not found.');
            }
            if ($order['status'] !== 'Pending') {
                throw new RuntimeException('Only pending orders can be confirmed.');
            }
            $stmt = $conn->prepare("UPDATE Publisher_Orders SET status = 'Confirmed' WHERE order_id = ?");
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $conn->commit();
            redirect_to('publishers.php?success=' .urlencode('Order confirmed successfully. Book stock has been updated'));
        }
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        if ($e instanceof mysqli_sql_exception) {
            if ((int)$e->getCode() === 1062) {
                $error = 'This publisher already exists.';
            } else {
                $error = 'A database error occurred. Please check the entered information.';
            }
        } else {
            $error = $e->getMessage();
        }
    }
}
// Display success message.
if (isset($_GET['success'])) {
    $message = (string)$_GET['success'];
}
// Get all publishers.
$publishers = $conn->query('SELECT publisher_id, name, address, phone FROM Publishers ORDER BY name');
// Get all publisher orders and their books.
$orders = $conn->query("SELECT Publisher_Orders.order_id,Publisher_Orders.order_date,Publisher_Orders.status,Publishers.name AS publisher_name,
        GROUP_CONCAT(CONCAT(Books.title, ' (ISBN: ', Publisher_Order_Items.ISBN,', Qty: ', Publisher_Order_Items.quantity, ')') SEPARATOR ' | ') AS order_items
     FROM Publisher_Orders
     JOIN Publishers ON Publishers.publisher_id = Publisher_Orders.publisher_id
     JOIN Publisher_Order_Items ON Publisher_Order_Items.order_id = Publisher_Orders.order_id
     JOIN Books ON Books.ISBN = Publisher_Order_Items.ISBN
     GROUP BY Publisher_Orders.order_id,Publisher_Orders.order_date,Publisher_Orders.status,Publishers.name
     ORDER BY CASE WHEN Publisher_Orders.status = 'Pending' THEN 0 ELSE 1 END,Publisher_Orders.order_date DESC");

include 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Publishers & Orders</h1>
        <p class="subtext">
            Manage publishers and handle automatic book replenishment orders.
        </p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert success">
        <?= h($message) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert error">
        <?= h($error) ?>
    </div>

<?php endif; ?>


<!-- Add publisher form -->
<section class="panel">

    <div class="panel-head">

        <div>
            <h2>Add a publisher</h2>

            <p class="subtext">
                Register a new publisher in the bookstore database.
            </p>
        </div>

    </div>


    <form method="post" action="publishers.php">

        <input
            type="hidden"
            name="action"
            value="add_publisher"
        >

        <div class="field-grid">

            <div class="field">

                <label for="name">
                    Publisher name
                </label>

                <input
                    id="name"
                    name="name"
                    maxlength="100"
                    required
                    placeholder="Enter publisher name"
                >

            </div>


            <div class="field">

                <label for="phone">
                    Phone
                </label>

                <input
                    id="phone"
                    name="phone"
                    maxlength="20"
                    required
                    placeholder="Enter phone number"
                >

            </div>


            <div class="field full">

                <label for="address">
                    Address
                </label>

                <input
                    id="address"
                    name="address"
                    maxlength="100"
                    required
                    placeholder="Enter publisher address"
                >

            </div>

        </div>


        <div class="form-actions">

            <button type="submit">
                Add Publisher
            </button>

        </div>

    </form>

</section>


<!-- Publishers list -->
<section class="panel">

    <div class="panel-head">

        <div>
            <h2>Registered publishers</h2>

            <p class="subtext">
                All publishers currently stored in the system.
            </p>
        </div>

        <span class="muted">
            <?= $publishers->num_rows ?> publisher(s)
        </span>

    </div>


    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Publisher name</th>
                    <th>Address</th>
                    <th>Phone</th>
                </tr>

            </thead>


            <tbody>

                <?php if ($publishers->num_rows): ?>

                    <?php while ($publisher = $publishers->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$publisher['publisher_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= h($publisher['name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= h($publisher['address'] ?: '—') ?>
                            </td>

                            <td>
                                <?= h($publisher['phone'] ?: '—') ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No publishers registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<!-- Publisher orders -->
<section class="panel" id="orders">

    <div class="panel-head">

        <div>
            <h2>Publisher orders</h2>

            <p class="subtext">
                Orders are generated automatically when book stock falls below its threshold.
            </p>
        </div>

        <span class="muted">
            <?= $orders->num_rows ?> order(s)
        </span>

    </div>


    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Order ID</th>
                    <th>Publisher</th>
                    <th>Order items</th>
                    <th>Order date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

            </thead>


            <tbody>

                <?php if ($orders->num_rows): ?>

                    <?php while ($order = $orders->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= (int)$order['order_id'] ?>
                            </td>


                            <td>
                                <?= h($order['publisher_name']) ?>
                            </td>


                            <td>
                                <?= h($order['order_items']) ?>
                            </td>


                            <td>
                                <?= h($order['order_date']) ?>
                            </td>


                            <td>

                                <span class="badge <?= strtolower(h($order['status'])) ?>">
                                    <?= h($order['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($order['status'] === 'Pending'): ?>

                                    <form
                                        method="post"
                                        action="publishers.php#orders"
                                        onsubmit="return confirm('Are you sure you want to confirm this order?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="action"
                                            value="confirm_order"
                                        >
                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int)$order['order_id'] ?>"
                                        >
                                        <button
                                            type="submit"
                                            class="small"
                                        >
                                            Confirm Order
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">
                                        Completed
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty">
                            No publisher orders available yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include 'includes/footer.php'; ?>