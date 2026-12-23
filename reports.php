
<?php
require_once 'db.php';
require_once 'admin_auth.php';
$pageTitle = 'Reports';


// Report 1: Sales within a date range.
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$sales = null;
$salesTotal = 0;
$salesCount = 0;

if (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) &&
    $startDate <= $endDate
) {

    $stmt = $conn->prepare(
        "SELECT
            b.ISBN,
            b.title,
            SUM(coi.quantity) AS copies_sold,
            SUM(coi.quantity * coi.unit_price) AS total_sales

         FROM Customer_Orders co

         JOIN Customer_Order_Items coi
            ON coi.order_id = co.order_id

         JOIN Books b
            ON b.ISBN = coi.ISBN

         WHERE co.order_date >= ?
           AND co.order_date < DATE_ADD(?, INTERVAL 1 DAY)
           AND co.status IN ('Paid', 'Shipped', 'Completed')

         GROUP BY b.ISBN, b.title
         ORDER BY total_sales DESC"
    );

    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();

    $sales = $stmt->get_result();

    while ($row = $sales->fetch_assoc()) {
        $salesTotal += (float)$row['total_sales'];
        $salesCount += (int)$row['copies_sold'];
    }

    // Run the query again to display its rows.
    $stmt->execute();
    $sales = $stmt->get_result();
}


// Report 2: Top 5 customers during the last 3 months.
$topCustomers = $conn->query(
    "SELECT
        u.user_id,
        CONCAT(u.first_name, ' ', u.last_name) AS customer_name,
        u.email,
        SUM(co.total_amount) AS total_purchases

     FROM Customer_Orders co

     JOIN Users u
        ON u.user_id = co.customer_id

     WHERE co.order_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
       AND co.status IN ('Paid', 'Shipped', 'Completed')

     GROUP BY
        u.user_id,
        u.first_name,
        u.last_name,
        u.email

     ORDER BY total_purchases DESC
     LIMIT 5"
);


// Report 3: Top 3 selling books in a selected category.
$categories = [
    'Science',
    'Art',
    'Religion',
    'History',
    'Geography'
];

$selectedCategory = $_GET['category'] ?? 'Science';

if (!in_array($selectedCategory, $categories, true)) {
    $selectedCategory = 'Science';
}

$stmt = $conn->prepare(
    "SELECT
        b.ISBN,
        b.title,
        SUM(coi.quantity) AS copies_sold

     FROM Customer_Order_Items coi

     JOIN Customer_Orders co
        ON co.order_id = coi.order_id

     JOIN Books b
        ON b.ISBN = coi.ISBN

     WHERE b.category = ?
       AND co.status IN ('Paid', 'Shipped', 'Completed')

     GROUP BY b.ISBN, b.title
     ORDER BY copies_sold DESC
     LIMIT 3"
);

$stmt->bind_param('s', $selectedCategory);
$stmt->execute();

$topBooks = $stmt->get_result();


// Report 4: Number of publisher orders for a selected book.
$selectedISBN = trim($_GET['isbn'] ?? '');

$publisherOrderCount = null;
$selectedBook = null;

$bookOptions = $conn->query(
    'SELECT ISBN, title FROM Books ORDER BY title'
);

if ($selectedISBN !== '') {

    $stmt = $conn->prepare(
        "SELECT ISBN, title
         FROM Books
         WHERE ISBN = ?"
    );

    $stmt->bind_param('s', $selectedISBN);
    $stmt->execute();

    $selectedBook = $stmt->get_result()->fetch_assoc();

    if ($selectedBook) {

        $stmt = $conn->prepare(
            "SELECT COUNT(DISTINCT po.order_id) AS order_count

             FROM Publisher_Orders po

             JOIN Publisher_Order_Items poi
                ON poi.order_id = po.order_id

             WHERE poi.ISBN = ?"
        );

        $stmt->bind_param('s', $selectedISBN);
        $stmt->execute();

        $publisherOrderCount = (int)$stmt->get_result()
            ->fetch_assoc()['order_count'];
    }
}


// Report 5: Pending publisher orders.
$pendingOrders = $conn->query(
    "SELECT
        po.order_id,
        poi.ISBN,
        b.title,
        poi.quantity,
        po.order_date,
        p.name AS publisher_name

     FROM Publisher_Orders po

     JOIN Publishers p
        ON p.publisher_id = po.publisher_id

     JOIN Publisher_Order_Items poi
        ON poi.order_id = po.order_id

     JOIN Books b
        ON b.ISBN = poi.ISBN

     WHERE po.status = 'Pending'

     ORDER BY po.order_date DESC"
);


include 'includes/header.php';
?>


<div class="page-head">

    <div>
        <div class="eyebrow">Analytics</div>

        <h1>Reports</h1>

        <p class="subtext">
            View bookstore sales, customer activity, and publisher order reports.
        </p>
    </div>

</div>


<div class="report-grid">


    <!-- Report 1 -->
    <section class="report-card wide">

        <h2>1. Sales Report</h2>

        <p class="subtext">
            Total books sold and total sales within a selected date range.
        </p>


        <form method="get" class="searchbar">

            <div class="field">
                <label for="start_date">Start date</label>

                <input
                    id="start_date"
                    type="date"
                    name="start_date"
                    value="<?= h($startDate) ?>"
                    required
                >
            </div>


            <div class="field">
                <label for="end_date">End date</label>

                <input
                    id="end_date"
                    type="date"
                    name="end_date"
                    value="<?= h($endDate) ?>"
                    required
                >
            </div>


            <div class="field">
                <label>&nbsp;</label>
                <button type="submit">Generate Report</button>
            </div>

        </form>


        <?php if ($sales): ?>

            <div class="grid stats">

                <div class="stat">
                    <div class="stat-label">Copies sold</div>

                    <div class="stat-value">
                        <?= $salesCount ?>
                    </div>
                </div>


                <div class="stat">
                    <div class="stat-label">Total sales</div>

                    <div class="stat-value">
                        <?= number_format($salesTotal, 2) ?>
                    </div>
                </div>

            </div>


            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ISBN</th>
                            <th>Book</th>
                            <th>Copies sold</th>
                            <th>Total sales</th>
                        </tr>
                    </thead>


                    <tbody>

                        <?php if ($sales->num_rows): ?>

                            <?php while ($row = $sales->fetch_assoc()): ?>

                                <tr>
                                    <td><?= h($row['ISBN']) ?></td>

                                    <td><?= h($row['title']) ?></td>

                                    <td><?= (int)$row['copies_sold'] ?></td>

                                    <td>
                                        <?= number_format(
                                            (float)$row['total_sales'],
                                            2
                                        ) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">
                                    No sales found during this period.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="alert info">
                Please select a valid date range.
            </div>

        <?php endif; ?>

    </section>


    <!-- Report 2 -->
    <section class="report-card">

        <h2>2. Top 5 Customers</h2>

        <p class="subtext">
            Customers ranked by total purchase amount during the last 3 months.
        </p>


        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Total purchases</th>
                    </tr>
                </thead>


                <tbody>

                    <?php if ($topCustomers->num_rows): ?>

                        <?php while ($customer = $topCustomers->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?= h($customer['customer_name']) ?>
                                </td>

                                <td>
                                    <?= h($customer['email']) ?>
                                </td>

                                <td>
                                    <?= number_format(
                                        (float)$customer['total_purchases'],
                                        2
                                    ) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">
                                No customer purchases found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Report 3 -->
    <section class="report-card">

        <h2>3. Top 3 Selling Books</h2>

        <p class="subtext">
            Select a category to see its best-selling books.
        </p>


        <form method="get" class="searchbar">

            <div class="field">
                <label for="category">Category</label>

                <select id="category" name="category">

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= h($category) ?>"
                            <?= $selectedCategory === $category
                            ? 'selected' : '' ?>
                        >
                            <?= h($category) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label>&nbsp;</label>
                <button type="submit">Search</button>
            </div>

        </form>


        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Book</th>
                        <th>ISBN</th>
                        <th>Copies sold</th>
                    </tr>
                </thead>


                <tbody>

                    <?php if ($topBooks->num_rows): ?>

                        <?php while ($book = $topBooks->fetch_assoc()): ?>

                            <tr>
                                <td><?= h($book['title']) ?></td>

                                <td><?= h($book['ISBN']) ?></td>

                                <td><?= (int)$book['copies_sold'] ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">
                                No sales found in this category.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Report 4 -->
    <section class="report-card">

        <h2>4. Publisher Order Count</h2>

        <p class="subtext">
            Find how many times a particular book has been ordered from publishers.
        </p>


        <form method="get" class="searchbar">

            <div class="field">
                <label for="isbn">Select book</label>

                <select id="isbn" name="isbn" required>

                    <option value="">Select a book</option>

                    <?php while ($book = $bookOptions->fetch_assoc()): ?>

                        <option
                            value="<?= h($book['ISBN']) ?>"
                            <?= $selectedISBN === $book['ISBN']
                            ? 'selected' : '' ?>
                        >
                            <?= h($book['title']) ?>
                            (<?= h($book['ISBN']) ?>)
                        </option>

                    <?php endwhile; ?>

                </select>
            </div>


            <div class="field">
                <label>&nbsp;</label>
                <button type="submit">Generate</button>
            </div>

        </form>


        <?php if ($selectedISBN !== ''): ?>

            <?php if ($selectedBook): ?>

                <div class="stat">

                    <div class="stat-label">
                        Publisher orders for <?= h($selectedBook['title']) ?>
                    </div>

                    <div class="stat-value">
                        <?= $publisherOrderCount ?>
                    </div>

                    <div class="stat-note">
                        Total number of publisher orders containing this book.
                    </div>

                </div>

            <?php else: ?>

                <div class="alert error">
                    Book not found.
                </div>

            <?php endif; ?>

        <?php endif; ?>

    </section>


    <!-- Report 5 -->
    <section class="report-card wide">

        <h2>5. Pending Publisher Orders</h2>

        <p class="subtext">
            All publisher orders waiting for confirmation.
        </p>


        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Publisher</th>
                        <th>ISBN</th>
                        <th>Book</th>
                        <th>Quantity</th>
                        <th>Order date</th>
                    </tr>
                </thead>


                <tbody>

                    <?php if ($pendingOrders->num_rows): ?>

                        <?php while ($order = $pendingOrders->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?= (int)$order['order_id'] ?>
                                </td>

                                <td>
                                    <?= h($order['publisher_name']) ?>
                                </td>

                                <td>
                                    <?= h($order['ISBN']) ?>
                                </td>

                                <td>
                                    <?= h($order['title']) ?>
                                </td>

                                <td>
                                    <?= (int)$order['quantity'] ?>
                                </td>

                                <td>
                                    <?= h($order['order_date']) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                No pending publisher orders.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>


<?php include 'includes/footer.php'; ?>
