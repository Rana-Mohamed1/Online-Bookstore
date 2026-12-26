<?php
require_once 'db.php';
require_once 'admin_auth.php';
$pageTitle = 'Dashboard';
$counts = [];
$queries = ['books' => "SELECT COUNT(*) AS n FROM Books",'publishers' => "SELECT COUNT(*) AS n FROM Publishers",
    'pending' => "SELECT COUNT(*) AS n FROM Publisher_Orders WHERE status='Pending'",
    'low' => "SELECT COUNT(*) AS n FROM Books WHERE stock_quantity <= stock_threshold"];

foreach ($queries as $key => $sql) {
    $row = $conn->query($sql)->fetch_assoc();
    $counts[$key] = (int)$row['n'];
}

$recent = $conn->query("SELECT Publisher_Orders.order_id,Publisher_Orders.order_date,Publisher_Orders.status,Publishers.name AS publisher_name,
    GROUP_CONCAT(CONCAT(Books.title, ' (', Publisher_Order_Items.quantity, ')') SEPARATOR ', ') AS items FROM Publisher_Orders
    JOIN Publishers ON Publishers.publisher_id = Publisher_Orders.publisher_id
    JOIN Publisher_Order_Items ON Publisher_Order_Items.order_id = Publisher_Orders.order_id
    JOIN Books ON Books.ISBN = Publisher_Order_Items.ISBN
    GROUP BY Publisher_Orders.order_id ORDER BY Publisher_Orders.order_date DESC LIMIT 5");

include 'includes/header.php';
?>

<div class="page-head">
    <div>
        <p class="subtext">
            A quick overview of your bookstore inventory and publisher activity.
        </p>
    </div>

    <a class="btn" href="books.php#book-form">＋ Add a book</a>
</div>

<div class="grid stats">

    <div class="stat">
        <div class="stat-label">Total books</div>
        <div class="stat-value"><?= $counts['books'] ?></div>
        <div class="stat-note">Titles in the catalog</div>
    </div>

    <div class="stat">
        <div class="stat-label">Publishers</div>
        <div class="stat-value"><?= $counts['publishers'] ?></div>
        <div class="stat-note">Registered publishers</div>
    </div>

    <div class="stat">
        <div class="stat-label">Pending orders</div>
        <div class="stat-value"><?= $counts['pending'] ?></div>
        <div class="stat-note">Awaiting confirmation</div>
    </div>

    <div class="stat">
        <div class="stat-label">Low-stock books</div>
        <div class="stat-value"><?= $counts['low'] ?></div>
        <div class="stat-note">At or below their threshold</div>
    </div>

</div>

<section class="panel">

    <div class="panel-head">
        <div>
            <h2>Recent publisher orders</h2>
            <p class="subtext">Latest replenishment activity.</p>
        </div>

        <a class="btn secondary" href="publishers.php#orders">
            View all orders
        </a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Publisher</th>
                    <th>Books (quantity)</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($recent->num_rows): ?>

                    <?php while ($order = $recent->fetch_assoc()): ?>

                        <tr>
                            <td>#<?= (int)$order['order_id'] ?></td>

                            <td>
                                <?= h($order['publisher_name']) ?>
                            </td>

                            <td>
                                <?= h($order['items']) ?>
                            </td>

                            <td>
                                <?= h($order['order_date']) ?>
                            </td>

                            <td>
                                <span class="badge <?= strtolower(h($order['status'])) ?>">
                                    <?= h($order['status']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No publisher orders yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>

<div class="two-col">

    <section class="panel">
        <h2>Book management</h2>

        <p class="subtext">
            Add new titles, update book details, manage authors, and search the catalog.
        </p>

        <p>
            <a class="btn" href="books.php">Open Books</a>
        </p>
    </section>

    <section class="panel">
        <h2>Reports & analytics</h2>

        <p class="subtext">
            Review sales, top customers, best-selling books, and pending replenishment orders.
        </p>

        <p>
            <a class="btn" href="reports.php">Open Reports</a>
        </p>
    </section>

</div>
<section class="panel">
    <h2>Admin Management</h2>

    <p class="subtext">
        Create and manage administrator accounts for the bookstore system.
    </p>

    <p>
        <a class="btn" href="manage_admins.php">
            Manage Admins
        </a>
    </p>
</section>

<?php include 'includes/footer.php'; ?>
