<?php
// FILE: update_vehicle.php
// Purpose: Processes the submitted form data and updates the Customer and Vehicle records.

include 'db_connect.php';

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_vehicles.php");
    exit();
}

// --- 1. Sanitize and Validate Inputs ---
// These hidden fields identify WHICH records to update
$vehicle_id = filter_var($_POST['vehicle_id'] ?? null, FILTER_SANITIZE_NUMBER_INT);
$customer_id = filter_var($_POST['customer_id'] ?? null, FILTER_SANITIZE_NUMBER_INT);

// Customer details
$customer_name = filter_var($_POST['customer_name'] ?? '', FILTER_SANITIZE_STRING);
$phone = filter_var($_POST['phone'] ?? '', FILTER_SANITIZE_STRING);
$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$address = filter_var($_POST['address'] ?? '', FILTER_SANITIZE_STRING);

// Vehicle details
// reg_number is read-only, used only for success message
$reg_number = filter_var($_POST['reg_number'] ?? '', FILTER_SANITIZE_STRING);
$make = filter_var($_POST['make'] ?? '', FILTER_SANITIZE_STRING);
$model = filter_var($_POST['model'] ?? '', FILTER_SANITIZE_STRING);
$year = filter_var($_POST['year'] ?? null, FILTER_SANITIZE_NUMBER_INT);
$vin = filter_var($_POST['vin'] ?? '', FILTER_SANITIZE_STRING);

if (!$vehicle_id || !$customer_id) {
    header("Location: view_vehicles.php?error=Invalid record IDs provided.");
    exit();
}

// --- 2. Execute Transactions (Update both Customer and Vehicle tables) ---
try {
    $pdo->beginTransaction();

    // UPDATE Customer Record
    $stmt_cust = $pdo->prepare("
        UPDATE Customer SET 
            name = ?, 
            phone = ?, 
            email = ?, 
            address = ?
        WHERE customer_id = ?
    ");
    $stmt_cust->execute([$customer_name, $phone, $email, $address, $customer_id]);

    // UPDATE Vehicle Record
    $stmt_veh = $pdo->prepare("
        UPDATE Vehicle SET 
            make = ?, 
            model = ?, 
            year = ?, 
            vin = ?
        WHERE vehicle_id = ?
    ");
    $stmt_veh->execute([$make, $model, $year, $vin, $vehicle_id]);

    $pdo->commit();
    
    // Redirect back to the queue with a success message
    header("Location: view_vehicles.php?success=Vehicle+(" . urlencode($reg_number) . ")+details+updated.");
    exit();

} catch (PDOException $e) {
    $pdo->rollBack();
    $error_message = urlencode("Update Failed: " . $e->getMessage());
    header("Location: view_vehicles.php?error=" . $error_message);
    exit();
}
?>
