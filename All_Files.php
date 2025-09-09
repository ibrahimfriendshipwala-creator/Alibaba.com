<?php
// connection.php
$servername = "localhost";
$username = "uaosgoziu56jm";
$password = "i0yvztqo0dbe";
$dbname = "dbrroqaqxcaa2s";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
php<?php
// setup.php - Run this once to create tables
include 'connection.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        type ENUM('buyer', 'supplier') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        moq INT NOT NULL,
        category VARCHAR(50) NOT NULL,
        image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (supplier_id) REFERENCES users(id)
    )",
    "CREATE TABLE IF NOT EXISTS quotes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        buyer_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        proposed_price DECIMAL(10,2),
        status ENUM('pending', 'accepted', 'rejected', 'negotiating') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (buyer_id) REFERENCES users(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )",
    "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_id INT NOT NULL,
        to_id INT NOT NULL,
        message TEXT NOT NULL,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (from_id) REFERENCES users(id),
        FOREIGN KEY (to_id) REFERENCES users(id)
    )",
    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        buyer_id INT NOT NULL,
        supplier_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'paid', 'shipped', 'delivered') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (buyer_id) REFERENCES users(id),
        FOREIGN KEY (supplier_id) REFERENCES users(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "Table created successfully or already exists.<br>";
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

$conn->close();
?>
php<?php
// index.php - Homepage
session_start();
include 'connection.php';

// Fetch trending products (latest 5)
$trending_sql = "SELECT p.*, u.username AS supplier FROM products p JOIN users u ON p.supplier_id = u.id ORDER BY p.created_at DESC LIMIT 5";
$trending_result = $conn->query($trending_sql);

// Fetch featured suppliers (suppliers with most products)
$suppliers_sql = "SELECT u.username, COUNT(p.id) AS products FROM users u JOIN products p ON u.id = p.supplier_id WHERE u.type = 'supplier' GROUP BY u.id ORDER BY products DESC LIMIT 5";
$suppliers_result = $conn->query($suppliers_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alibaba Clone - Homepage</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f4f4; color: #333; }
        header { background-color: #ff6600; color: white; padding: 20px; text-align: center; font-size: 24px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .section { margin-bottom: 40px; }
        .section h2 { color: #ff6600; border-bottom: 2px solid #ff6600; padding-bottom: 10px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); padding: 15px; text-align: center; transition: transform 0.3s; }
        .card:hover { transform: translateY(-5px); }
        .card img { max-width: 100%; height: auto; border-radius: 5px; }
        .card h3 { margin: 10px 0; color: #333; }
        .card p { color: #666; }
        .btn { background: #ff6600; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px; transition: background 0.3s; }
        .btn:hover { background: #e65c00; }
        footer { background: #333; color: white; text-align: center; padding: 10px; }
        @media (max-width: 768px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>Alibaba Clone - B2B Wholesale Marketplace</header>
    <div class="container">
        <?php if (isset($_SESSION['user_id'])): ?>
            <p>Welcome, <?php echo $_SESSION['username']; ?>! <a href="logout.php" class="btn">Logout</a></p>
            <a href="profile.php" class="btn">Profile</a>
            <?php if ($_SESSION['type'] == 'supplier'): ?>
                <a href="add_product.php" class="btn">Add Product</a>
            <?php endif; ?>
            <a href="products.php" class="btn">Browse Products</a>
            <a href="messages.php" class="btn">Messages</a>
            <?php if ($_SESSION['type'] == 'buyer'): ?>
                <a href="orders.php" class="btn">Orders</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php" class="btn">Login</a>
            <a href="signup.php" class="btn">Signup</a>
        <?php endif; ?>

        <div class="section">
            <h2>Trending Products</h2>
            <div class="grid">
                <?php while($row = $trending_result->fetch_assoc()): ?>
                    <div class="card">
                        <?php if ($row['image']): ?><img src="<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>"><?php endif; ?>
                        <h3><?php echo $row['name']; ?></h3>
                        <p>Supplier: <?php echo $row['supplier']; ?></p>
                        <p>Price: $<?php echo $row['price']; ?> | MOQ: <?php echo $row['moq']; ?></p>
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="btn">View Details</a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="section">
            <h2>Featured Suppliers</h2>
            <div class="grid">
                <?php while($row = $suppliers_result->fetch_assoc()): ?>
                    <div class="card">
                        <h3><?php echo $row['username']; ?></h3>
                        <p>Products: <?php echo $row['products']; ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    <footer>&copy; 2025 Alibaba Clone</footer>
    <script>
        // JS for any interactive elements if needed
        console.log('Homepage loaded');
    </script>
</body>
</html>
php<?php
// signup.php
session_start();
include 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $type = $_POST['type'];

    $sql = "INSERT INTO users (username, email, password, type) VALUES ('$username', '$email', '$password', '$type')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>window.location = 'login.php';</script>";
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 300px; }
        h2 { text-align: center; color: #ff6600; }
        input, select { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { width: 100%; padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; transition: background 0.3s; }
        button:hover { background: #e65c00; }
        a { text-align: center; display: block; margin-top: 10px; color: #ff6600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Signup</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="type" required>
                <option value="">Select Type</option>
                <option value="buyer">Buyer</option>
                <option value="supplier">Supplier</option>
            </select>
            <button type="submit">Signup</button>
        </form>
        <a href="login.php">Already have an account? Login</a>
    </div>
    <script>
        // Basic form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            if (document.querySelector('select').value === '') {
                alert('Please select user type');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
php<?php
// login.php
session_start();
include 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['type'] = $row['type'];
            echo "<script>window.location = 'index.php';</script>";
        } else {
            echo "Invalid password.";
        }
    } else {
        echo "No user found.";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 300px; }
        h2 { text-align: center; color: #ff6600; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { width: 100%; padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; transition: background 0.3s; }
        button:hover { background: #e65c00; }
        a { text-align: center; display: block; margin-top: 10px; color: #ff6600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Login</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <a href="signup.php">Don't have an account? Signup</a>
    </div>
    <script>
        console.log('Login page loaded');
    </script>
</body>
</html>
php<?php
// logout.php
session_start();
session_destroy();
echo "<script>window.location = 'index.php';</script>";
?>
php<?php
// profile.php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

// Update profile if POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $id = $_SESSION['user_id'];
    $sql = "UPDATE users SET email = '$email' WHERE id = $id";
    if ($conn->query($sql) === TRUE) {
        echo "Profile updated.";
    } else {
        echo "Error: " . $conn->error;
    }
}

// Fetch user
$id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $id";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #ff6600; }
        form { display: flex; flex-direction: column; }
        input { padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #e65c00; }
        a { color: #ff6600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Profile Management</h2>
        <p>Username: <?php echo $user['username']; ?></p>
        <p>Type: <?php echo $user['type']; ?></p>
        <form method="POST">
            <input type="email" name="email" value="<?php echo $user['email']; ?>" required>
            <button type="submit">Update Email</button>
        </form>
        <a href="index.php">Back to Home</a>
    </div>
    <script>
        console.log('Profile loaded');
    </script>
</body>
</html>
php<?php
// add_product.php - For suppliers
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'supplier') {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $moq = $_POST['moq'];
    $category = $_POST['category'];
    $supplier_id = $_SESSION['user_id'];

    // Image upload
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $target_file = $target_dir . basename($_FILES["image"]["name"]);
    move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);

    $sql = "INSERT INTO products (supplier_id, name, description, price, moq, category, image) VALUES ($supplier_id, '$name', '$description', $price, $moq, '$category', '$target_file')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>window.location = 'index.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #ff6600; }
        form { display: flex; flex-direction: column; }
        input, textarea, select { padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #e65c00; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add Wholesale Product</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="text" name="name" placeholder="Product Name" required>
            <textarea name="description" placeholder="Description" required></textarea>
            <input type="number" step="0.01" name="price" placeholder="Price" required>
            <input type="number" name="moq" placeholder="MOQ" required>
            <input type="text" name="category" placeholder="Category" required>
            <input type="file" name="image" accept="image/*">
            <button type="submit">Add Product</button>
        </form>
        <a href="index.php">Back</a>
    </div>
    <script>
        // Validate file type
        document.querySelector('form').addEventListener('submit', function(e) {
            const file = document.querySelector('input[type="file"]').files[0];
            if (file && !file.type.startsWith('image/')) {
                alert('Please upload an image');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
php<?php
// products.php - Search and filter products
session_start();
include 'connection.php';

$where = "1=1";
if (isset($_GET['search'])) {
    $search = $_GET['search'];
    $where .= " AND (name LIKE '%$search%' OR category LIKE '%$search%')";
}
if (isset($_GET['category'])) {
    $category = $_GET['category'];
    $where .= " AND category = '$category'";
}
if (isset($_GET['min_price']) && isset($_GET['max_price'])) {
    $min = $_GET['min_price'];
    $max = $_GET['max_price'];
    $where .= " AND price BETWEEN $min AND $max";
}
if (isset($_GET['moq'])) {
    $moq = $_GET['moq'];
    $where .= " AND moq <= $moq";
}

$sql = "SELECT p.*, u.username AS supplier FROM products p JOIN users u ON p.supplier_id = u.id WHERE $where";
$result = $conn->query($sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f4f4; }
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .filter-form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .filter-form input { padding: 10px; margin: 5px; }
        .filter-form button { padding: 10px 20px; background: #ff6600; color: white; border: none; border-radius: 5px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); padding: 15px; text-align: center; }
        .card img { max-width: 100%; height: auto; }
        .btn { background: #ff6600; color: white; padding: 10px; text-decoration: none; border-radius: 5px; }
        @media (max-width: 768px) { .filter-form { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Browse Products</h2>
        <form class="filter-form" method="GET">
            <input type="text" name="search" placeholder="Search by name/category">
            <input type="text" name="category" placeholder="Category">
            <input type="number" name="min_price" placeholder="Min Price">
            <input type="number" name="max_price" placeholder="Max Price">
            <input type="number" name="moq" placeholder="Max MOQ">
            <button type="submit">Filter</button>
        </form>
        <div class="grid">
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="card">
                    <?php if ($row['image']): ?><img src="<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>"><?php endif; ?>
                    <h3><?php echo $row['name']; ?></h3>
                    <p>Supplier: <?php echo $row['supplier']; ?></p>
                    <p>Price: $<?php echo $row['price']; ?> | MOQ: <?php echo $row['moq']; ?></p>
                    <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="btn">View</a>
                </div>
            <?php endwhile; ?>
        </div>
        <a href="index.php" class="btn">Back</a>
    </div>
    <script>
        console.log('Products page loaded');
    </script>
</body>
</html>
php<?php
// product_detail.php
session_start();
include 'connection.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location = 'products.php';</script>";
    exit;
}
$id = $_GET['id'];
$sql = "SELECT p.*, u.username AS supplier FROM products p JOIN users u ON p.supplier_id = u.id WHERE p.id = $id";
$result = $conn->query($sql);
$product = $result->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Detail</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); display: flex; gap: 20px; }
        img { max-width: 300px; height: auto; }
        .details { flex: 1; }
        h2 { color: #ff6600; }
        .btn { background: #ff6600; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px; }
        @media (max-width: 768px) { .container { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($product['image']): ?><img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>"><?php endif; ?>
        <div class="details">
            <h2><?php echo $product['name']; ?></h2>
            <p>Description: <?php echo $product['description']; ?></p>
            <p>Price: $<?php echo $product['price']; ?></p>
            <p>MOQ: <?php echo $product['moq']; ?></p>
            <p>Category: <?php echo $product['category']; ?></p>
            <p>Supplier: <?php echo $product['supplier']; ?></p>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['type'] == 'buyer'): ?>
                <a href="request_quote.php?product_id=<?php echo $id; ?>" class="btn">Request Quote</a>
                <a href="messages.php?to=<?php echo $product['supplier_id']; ?>" class="btn">Message Supplier</a>
                <a href="place_order.php?product_id=<?php echo $id; ?>" class="btn">Place Order</a>
            <?php endif; ?>
        </div>
    </div>
    <a href="products.php" class="btn">Back to Products</a>
    <script>
        console.log('Product detail loaded');
    </script>
</body>
</html>
php<?php
// request_quote.php - For buyers
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'buyer' || !isset($_GET['product_id'])) {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = $_GET['product_id'];
    $buyer_id = $_SESSION['user_id'];
    $quantity = $_POST['quantity'];
    $proposed_price = $_POST['proposed_price'];

    $sql = "INSERT INTO quotes (buyer_id, product_id, quantity, proposed_price) VALUES ($buyer_id, $product_id, $quantity, $proposed_price)";

    if ($conn->query($sql) === TRUE) {
        echo "<script>window.location = 'products.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Quote</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 400px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #ff6600; }
        form { display: flex; flex-direction: column; }
        input { padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Request Quotation</h2>
        <form method="POST">
            <input type="number" name="quantity" placeholder="Quantity" required>
            <input type="number" step="0.01" name="proposed_price" placeholder="Proposed Price (optional)">
            <button type="submit">Send Request</button>
        </form>
    </div>
    <script>
        console.log('Quote request loaded');
    </script>
</body>
</html>
php<?php
// messages.php - Messaging system
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

$user_id = $_SESSION['user_id'];

// If to_id is set, show conversation
$to_id = isset($_GET['to']) ? $_GET['to'] : null;

if ($to_id) {
    // Fetch messages
    $sql = "SELECT m.*, u1.username AS from_user, u2.username AS to_user FROM messages m 
            JOIN users u1 ON m.from_id = u1.id 
            JOIN users u2 ON m.to_id = u2.id 
            WHERE (m.from_id = $user_id AND m.to_id = $to_id) OR (m.from_id = $to_id AND m.to_id = $user_id) 
            ORDER BY m.timestamp ASC";
    $result = $conn->query($sql);

    // Send message
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $message = $_POST['message'];
        $sql_insert = "INSERT INTO messages (from_id, to_id, message) VALUES ($user_id, $to_id, '$message')";
        $conn->query($sql_insert);
        echo "<script>window.location = 'messages.php?to=$to_id';</script>";
    }
} else {
    // Show list of conversations (unique users messaged)
    $sql = "SELECT DISTINCT CASE WHEN from_id = $user_id THEN to_id ELSE from_id END AS contact_id, u.username 
            FROM messages m JOIN users u ON (CASE WHEN from_id = $user_id THEN to_id ELSE from_id END) = u.id 
            WHERE from_id = $user_id OR to_id = $user_id";
    $result = $conn->query($sql);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .message { margin: 10px 0; padding: 10px; border-radius: 5px; }
        .sent { background: #ff6600; color: white; align-self: flex-end; }
        .received { background: #ddd; color: #333; }
        .chat { display: flex; flex-direction: column; }
        form { display: flex; margin-top: 20px; }
        input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px 0 0 5px; }
        button { padding: 10px; background: #ff6600; color: white; border: none; border-radius: 0 5px 5px 0; }
        .contact { margin: 10px 0; }
        .btn { color: #ff6600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Messages</h2>
        <?php if ($to_id): ?>
            <div class="chat">
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="message <?php echo $row['from_id'] == $user_id ? 'sent' : 'received'; ?>">
                        <p><strong><?php echo $row['from_user']; ?>:</strong> <?php echo $row['message']; ?></p>
                        <small><?php echo $row['timestamp']; ?></small>
                    </div>
                <?php endwhile; ?>
            </div>
            <form method="POST">
                <input type="text" name="message" placeholder="Type message..." required>
                <button type="submit">Send</button>
            </form>
        <?php else: ?>
            <div>
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="contact">
                        <a href="messages.php?to=<?php echo $row['contact_id']; ?>" class="btn"><?php echo $row['username']; ?></a>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
        <a href="index.php" class="btn">Back</a>
    </div>
    <script>
        // Auto scroll to bottom
        const chat = document.querySelector('.chat');
        if (chat) chat.scrollTop = chat.scrollHeight;
    </script>
</body>
</html>
php<?php
// place_order.php - Dummy payment for buyers
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'buyer' || !isset($_GET['product_id'])) {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

$product_id = $_GET['product_id'];
$product_sql = "SELECT * FROM products WHERE id = $product_id";
$product_result = $conn->query($product_sql);
$product = $product_result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $quantity = $_POST['quantity'];
    $total = $quantity * $product['price'];
    $buyer_id = $_SESSION['user_id'];
    $supplier_id = $product['supplier_id'];

    $sql = "INSERT INTO orders (buyer_id, supplier_id, product_id, quantity, total) VALUES ($buyer_id, $supplier_id, $product_id, $quantity, $total)";

    if ($conn->query($sql) === TRUE) {
        // Dummy payment success
        $order_id = $conn->insert_id;
        $update = "UPDATE orders SET status = 'paid' WHERE id = $order_id";
        $conn->query($update);
        echo "<script>alert('Payment successful (dummy). Order placed.'); window.location = 'orders.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Order</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 400px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #ff6600; }
        form { display: flex; flex-direction: column; }
        input { padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px; background: #ff6600; color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Place Order for <?php echo $product['name']; ?></h2>
        <p>Price: $<?php echo $product['price']; ?></p>
        <form method="POST">
            <input type="number" name="quantity" placeholder="Quantity" min="<?php echo $product['moq']; ?>" required>
            <button type="submit">Pay (Dummy Gateway)</button>
        </form>
    </div>
    <script>
        console.log('Order page loaded');
    </script>
</body>
</html>
php<?php
// orders.php - View orders for buyers
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['type'] != 'buyer') {
    echo "<script>window.location = 'login.php';</script>";
    exit;
}
include 'connection.php';

$user_id = $_SESSION['user_id'];
$sql = "SELECT o.*, p.name AS product, u.username AS supplier FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.supplier_id = u.id WHERE o.buyer_id = $user_id";
$result = $conn->query($sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #ff6600; color: white; }
        .btn { color: #ff6600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Your Orders</h2>
        <table>
            <tr><th>ID</th><th>Product</th><th>Supplier</th><th>Quantity</th><th>Total</th><th>Status</th></tr>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['product']; ?></td>
                    <td><?php echo $row['supplier']; ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td>$<?php echo $row['total']; ?></td>
                    <td><?php echo $row['status']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
        <a href="index.php" class="btn">Back</a>
    </div>
    <script>
        console.log('Orders loaded');
    </script>
</body>
</html>
