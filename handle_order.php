<?php
/**
 * PHP Backend for ZestyEats Online Food Ordering System
 *
 * This script securely handles POST requests from the HTML form, validates data,
 * and inserts the order into a MySQL database using prepared statements.
 */

// --- 1. DATABASE CONFIGURATION (MUST BE UPDATED) ---
$servername = "localhost";
$username = "root"; // CHANGE THIS to your database username
$password = "";     // CHANGE THIS to your database password
$dbname = "food_order_db"; // CHANGE THIS to your database name

// --- 2. ERROR HANDLING & CONNECTION ---
// Set content type to HTML for simple display of success/error messages
header('Content-Type: text/html; charset=utf-8');

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die('<h1 style="color: red; font-family: sans-serif;">Error: Invalid request method. Orders must be placed via the form.</h1>');
}

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // If the connection fails, log the detailed error (for development) but show a user-friendly message
    error_log("Database Connection Failed: " . $conn->connect_error);
    die('<h1 style="color: red; font-family: sans-serif;">Database Error: Could not connect to the database. Please try again later.</h1>');
}

// --- 3. DATA VALIDATION AND SANITIZATION ---
$customer_name = filter_input(INPUT_POST, 'customer_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$delivery_address = filter_input(INPUT_POST, 'delivery_address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$item_name = filter_input(INPUT_POST, 'item_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

// Basic validation check
if (!$customer_name || !$delivery_address || !$item_name || $quantity === false || $quantity < 1 || $quantity > 10) {
    die('<h1 style="color: red; font-family: sans-serif;">Input Error: All fields are required and quantity must be between 1 and 10.</h1><p style="font-family: sans-serif;">Please go back and correct the form.</p>');
}

// --- 4. SECURE DATABASE INSERT (USING PREPARED STATEMENTS) ---
// Define the SQL query with placeholders (?)
$sql = "INSERT INTO orders (customer_name, delivery_address, item_name, quantity, order_time) VALUES (?, ?, ?, ?, NOW())";

// Prepare the statement
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    error_log("SQL Preparation Error: " . $conn->error);
    die('<h1 style="color: red; font-family: sans-serif;">System Error: Could not prepare the order submission.</h1>');
}

// Bind parameters (s = string, i = integer)
// The 'sssi' specifies the types: 3 strings (name, address, item) and 1 integer (quantity)
$bindSuccess = $stmt->bind_param("sssi", $customer_name, $delivery_address, $item_name, $quantity);

if ($bindSuccess === false) {
    error_log("Parameter Binding Error: " . $stmt->error);
    die('<h1 style="color: red; font-family: sans-serif;">System Error: Data preparation failed.</h1>');
}

// Execute the statement
if ($stmt->execute()) {
    // SUCCESS Message
    $order_id = $stmt->insert_id;
    echo '<!DOCTYPE html><html><head><title>Order Success</title><style>@import url(\'https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap\');body{font-family:\'Inter\',sans-serif;background-color:#EFEFEF;text-align:center;padding-top:100px;}.container{background-color:#FFFFFF;padding:40px;border-radius:12px;max-width:500px;margin:0 auto;box-shadow:0 10px 25px rgba(0,0,0,0.1);}.success{color:#10B981;font-size:2.5rem;font-weight:700;margin-bottom:10px;}.text-detail{color:#4B5563;font-size:1.1rem;}.back-btn{display:inline-block;margin-top:20px;padding:10px 20px;background-color:#F97316;color:white;border-radius:8px;text-decoration:none;font-weight:600;transition:background-color 0.3s;}.back-btn:hover{background-color:#EA580C;}</style></head><body><div class="container"><div class="success">🎉 Order Placed Successfully!</div><p class="text-detail">Thank you, <strong>' . htmlspecialchars($customer_name) . '</strong>!</p><p class="text-detail">Your order (ID: <strong>' . $order_id . '</strong>) for ' . htmlspecialchars($quantity) . 'x ' . htmlspecialchars($item_name) . ' is being prepared for delivery to:<br><em>' . htmlspecialchars($delivery_address) . '</em></p><a href="online_food_order.html" class="back-btn">Return to Menu</a></div></body></html>';
} else {
    // FAILURE Message
    error_log("SQL Execution Error: " . $stmt->error);
    echo '<h1 style="color: red; font-family: sans-serif;">Order Failed: An unknown error occurred.</h1><p style="font-family: sans-serif;">Please contact support with the details: ' . htmlspecialchars($stmt->error) . '</p>';
}

// Close the statement and connection
$stmt->close();
$conn->close();

?>