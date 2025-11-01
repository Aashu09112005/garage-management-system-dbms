<?php
// FILE: garage_app.php
// Purpose: Displays the registration form and handles customer/vehicle insertion using PDO.

include 'db_connect.php'; // This file creates the $pdo object

$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- 1. Sanitize and Validate Inputs ---
    $customer_name = filter_var($_POST['customer_name'] ?? '', FILTER_SANITIZE_STRING);
    $phone = filter_var($_POST['phone'] ?? '', FILTER_SANITIZE_STRING);
    $make = filter_var($_POST['make'] ?? '', FILTER_SANITIZE_STRING);
    $model = filter_var($_POST['model'] ?? '', FILTER_SANITIZE_STRING);
    $reg_number = filter_var($_POST['reg_number'] ?? '', FILTER_SANITIZE_STRING);
    
    // Basic validation
    if (empty($customer_name) || empty($reg_number)) {
        $message = "Error: Customer Name and Registration Number are required.";
        $message_type = 'error';
    } else {
        try {
            // Start transaction: Ensures either BOTH inserts succeed or NEITHER succeeds
            $pdo->beginTransaction();

            // --- 2. Insert into Customer Table ---
            $stmt_customer = $pdo->prepare("INSERT INTO Customer (name, phone) VALUES (?, ?)");
            $stmt_customer->execute([$customer_name, $phone]);

            // Get the ID of the new customer (needed for the Vehicle table)
            $customer_id = $pdo->lastInsertId();

            // --- 3. Insert into Vehicle Table ---
            $stmt_vehicle = $pdo->prepare("INSERT INTO Vehicle (customer_id, reg_number, make, model) VALUES (?, ?, ?, ?)");
            $stmt_vehicle->execute([$customer_id, $reg_number, $make, $model]);

            // Commit the transaction
            $pdo->commit();
            
            $message = "Success! Vehicle ({$reg_number}) for customer ({$customer_name}) added successfully to the queue.";
            $message_type = 'success';

        } catch (PDOException $e) {
            $pdo->rollBack();
            // Check for duplicate entry error (e.g., if reg_number already exists)
            if ($e->getCode() === '23000') {
                $message = "Error: The Registration Number ({$reg_number}) already exists. Please check the details.";
            } else {
                $message = "Error: Could not add vehicle. " . $e->getMessage();
            }
            $message_type = 'error';
        }
    }
}

// Helper functions for HTML structure
function html_header($title) {
    // [The function body remains the same, included for completeness]
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>'.$title.'</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Inter", sans-serif; background-color: #f7f9fb; }
        .header { background-color: #10B981; color: white; padding: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        label { font-weight: 600; display: block; margin-bottom: 0.25rem; }
    </style>
</head>
<body>
<div class="header shadow-lg flex justify-between items-center">
    <h1 class="text-2xl font-bold">Garage Management Dashboard</h1>
    <div class="flex space-x-4">
        <a href="garage_app.php" class="bg-white text-green-600 hover:bg-gray-100 font-semibold py-2 px-4 rounded-lg shadow-md transition duration-150">Register New</a>
        <a href="view_vehicles.php" class="bg-green-700 hover:bg-green-800 font-semibold py-2 px-4 rounded-lg shadow-md transition duration-150">View Queue</a>
    </div>
</div>
<div class="container mx-auto p-6">';
}

function html_footer() {
    echo '</div></body></html>';
}

html_header('Register Vehicle - Garage Management');

if ($message) {
    $bg_color = ($message_type == 'success') ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    echo "<div class='{$bg_color} border px-4 py-3 rounded-lg relative mb-6' role='alert'>
            <span class='block sm:inline'>{$message}</span>
          </div>";
}
?>

<div class="max-w-4xl mx-auto mt-6 bg-white p-8 rounded-xl shadow-2xl">
    <h2 class="text-3xl font-extrabold text-gray-800 mb-8">Register New Vehicle for Service</h2>
    
    <form method="POST" action="garage_app.php">

        <h3 class="text-xl font-semibold text-gray-700 mb-4 border-b pb-2">Customer Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group">
                <label for="customer_name">Customer Name *</label>
                <input type="text" id="customer_name" name="customer_name" required class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" placeholder="e.g., John Smith">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" placeholder="e.g., 9123456789">
            </div>
        </div>
        
        <h3 class="text-xl font-semibold text-gray-700 mb-4 mt-8 border-b pb-2">Vehicle Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group">
                <label for="reg_number">Registration Number * (License Plate)</label>
                <input type="text" id="reg_number" name="reg_number" required class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3 uppercase" placeholder="E.g., MH12AB1234">
            </div>
            <div class="form-group">
                <label for="make">Make (Manufacturer)</label>
                <input type="text" id="make" name="make" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" placeholder="e.g., Honda, Ford">
            </div>
            <div class="form-group">
                <label for="model">Model</label>
                <input type="text" id="model" name="model" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" placeholder="e.g., City, Endeavour">
            </div>
        </div>

        <div class="mt-10">
            <button type="submit" class="w-full py-3 px-6 border border-transparent rounded-lg shadow-xl text-lg font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150">
                Add Vehicle to Queue
            </button>
        </div>
    </form>
</div>

<?php html_footer(); ?>
