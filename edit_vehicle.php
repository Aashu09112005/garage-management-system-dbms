<?php
// FILE: edit_vehicle.php
// Purpose: Loads the details of a single vehicle and customer into a form for editing.

include 'db_connect.php';

$message = '';
$message_type = '';

// Check if a vehicle ID was passed in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid Vehicle ID specified.");
}

$vehicle_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);

try {
    // Fetch the vehicle and its customer data
    $stmt = $pdo->prepare("
        SELECT 
            v.vehicle_id, v.reg_number, v.make, v.model, v.year, v.vin, v.customer_id,
            c.name AS customer_name, c.phone
        FROM Vehicle v
        JOIN Customer c ON v.customer_id = c.customer_id
        WHERE v.vehicle_id = ?
    ");
    $stmt->execute([$vehicle_id]);
    $vehicle_data = $stmt->fetch();

    if (!$vehicle_data) {
        die("Error: Vehicle not found in database.");
    }
} catch (PDOException $e) {
    die("Database Error: Could not load vehicle data. " . $e->getMessage());
}

// Helper function for HTML structure (same as in view_vehicles.php)
function html_header($title) {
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

html_header('Edit Vehicle - Garage Management');

// Display message if available (from update_vehicle.php redirect)
if (isset($_GET['status']) && $_GET['status'] == 'success') {
    $message = "Success! Vehicle details updated.";
    $message_type = 'success';
}

if ($message) {
    $bg_color = ($message_type == 'success') ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    echo "<div class='{$bg_color} border px-4 py-3 rounded-lg relative mb-6' role='alert'>
            <span class='block sm:inline'>{$message}</span>
          </div>";
}
?>

<div class="max-w-4xl mx-auto mt-6 bg-white p-8 rounded-xl shadow-2xl">
    <h2 class="text-3xl font-extrabold text-gray-800 mb-8">Edit Vehicle Details</h2>
    
    <!-- IMPORTANT: Form posts to update_vehicle.php -->
    <form method="POST" action="update_vehicle.php">

        <!-- Hidden fields to pass IDs required for UPDATE query -->
        <input type="hidden" name="vehicle_id" value="<?php echo htmlspecialchars($vehicle_data['vehicle_id']); ?>">
        <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($vehicle_data['customer_id']); ?>">

        <h3 class="text-xl font-semibold text-gray-700 mb-4 border-b pb-2">Customer Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group">
                <label for="customer_name">Customer Name</label>
                <input type="text" id="customer_name" name="customer_name" required 
                       class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" 
                       value="<?php echo htmlspecialchars($vehicle_data['customer_name']); ?>"
                       placeholder="e.g., John Smith">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" 
                       class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" 
                       value="<?php echo htmlspecialchars($vehicle_data['phone']); ?>"
                       placeholder="e.g., 9123456789">
            </div>
        </div>
        
        <h3 class="text-xl font-semibold text-gray-700 mb-4 mt-8 border-b pb-2">Vehicle Details (Reg. No. cannot be edited)</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group">
                <label for="reg_number">Registration Number (Locked)</label>
                <!-- Reg number is often the primary identifier, so we lock it -->
                <input type="text" id="reg_number" name="reg_number" 
                       value="<?php echo htmlspecialchars($vehicle_data['reg_number']); ?>"
                       class="mt-1 block w-full border-gray-300 bg-gray-100 rounded-lg shadow-sm p-3 uppercase cursor-not-allowed" 
                       readonly>
            </div>
            <div class="form-group">
                <label for="make">Make (Manufacturer)</label>
                <input type="text" id="make" name="make" 
                       class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" 
                       value="<?php echo htmlspecialchars($vehicle_data['make']); ?>"
                       placeholder="e.g., Honda, Ford">
            </div>
            <div class="form-group">
                <label for="model">Model</label>
                <input type="text" id="model" name="model" 
                       class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" 
                       value="<?php echo htmlspecialchars($vehicle_data['model']); ?>"
                       placeholder="e.g., City, Endeavour">
            </div>
            <div class="form-group">
                <label for="year">Year</label>
                <input type="number" id="year" name="year" 
                       class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 p-3" 
                       value="<?php echo htmlspecialchars($vehicle_data['year']); ?>"
                       placeholder="e.g., 2018">
            </div>
        </div>

        <div class="mt-10">
            <button type="submit" class="w-full py-3 px-6 border border-transparent rounded-lg shadow-xl text-lg font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150">
                Update Vehicle Details
            </button>
        </div>
    </form>
</div>

<?php html_footer(); ?>
