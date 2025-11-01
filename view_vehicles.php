<?php
// FILE: view_vehicles.php
// Purpose: Displays the service queue and handles the DELETE (Complete Service) action.

include 'db_connect.php';

// --- 1. HANDLE DELETE ACTION ---
if (isset($_POST['delete_id']) && isset($_POST['customer_id'])) {
    $vehicle_id = filter_var($_POST['delete_id'], FILTER_SANITIZE_NUMBER_INT);
    $customer_id = filter_var($_POST['customer_id'], FILTER_SANITIZE_NUMBER_INT);
    $reg_number = filter_var($_POST['reg_number'], FILTER_SANITIZE_STRING);

    try {
        // Start transaction
        $pdo->beginTransaction();

        // DELETE the Vehicle record
        $stmt_vehicle = $pdo->prepare("DELETE FROM Vehicle WHERE vehicle_id = ?");
        $stmt_vehicle->execute([$vehicle_id]);

        // If the customer has no other vehicles, optionally delete the customer record too (optional cleanup)
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Vehicle WHERE customer_id = ?");
        $stmt_check->execute([$customer_id]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_customer = $pdo->prepare("DELETE FROM Customer WHERE customer_id = ?");
            $stmt_customer->execute([$customer_id]);
        }

        $pdo->commit();
        $message = "Success! Vehicle ({$reg_number}) service completed and record deleted.";
        $message_type = 'success';

    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error: Could not complete service. " . $e->getMessage();
        $message_type = 'error';
    }
}

// --- 2. FETCH VEHICLE QUEUE ---
try {
    // Fetch all vehicles and join with customer data
    $stmt = $pdo->query("
        SELECT 
            v.vehicle_id, v.reg_number, v.make, v.model, v.year, v.vin, v.customer_id,
            c.name AS customer_name, c.phone
        FROM Vehicle v
        JOIN Customer c ON v.customer_id = c.customer_id
        ORDER BY v.vehicle_id DESC
    ");
    $vehicles = $stmt->fetchAll();
} catch (PDOException $e) {
    $message = "Database Error: Could not load vehicle queue. " . $e->getMessage();
    $message_type = 'error';
}

// Helper function for HTML structure - DEFINITION STARTS HERE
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

function html_footer() { // DEFINITION OF CLOSING FUNCTION IS CRITICAL
    echo '</div></body></html>';
}

html_header('Service Queue - Garage Management');

if (isset($message)) {
    $bg_color = ($message_type == 'success') ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    echo "<div class='{$bg_color} border px-4 py-3 rounded-lg relative mb-6' role='alert'>
            <span class='block sm:inline'>{$message}</span>
          </div>";
}
?>

<h2 class="text-3xl font-bold text-gray-800 mb-6">Service Queue (Active Vehicles: <?php echo count($vehicles); ?>)</h2>

<?php if (!empty($vehicles)): ?>
    <div class="bg-white shadow-xl rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. No.</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Make/Model</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($vehicles as $v): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($v['reg_number']); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($v['customer_name']); ?></div>
                        <div class="text-xs text-gray-500">Ph: <?php echo htmlspecialchars($v['phone']); ?></div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                        <?php echo htmlspecialchars($v['make'] . ' ' . $v['model']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($v['year']); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <!-- Edit Button -->
                        <a href="edit_vehicle.php?id=<?php echo $v['vehicle_id']; ?>" 
                           class="text-indigo-600 hover:text-indigo-900 transition duration-150">Edit</a>
                           
                        <!-- Delete Form -->
                        <form method="POST" onsubmit="return confirm('Are you sure you want to COMPLETE service and DELETE vehicle <?php echo htmlspecialchars($v['reg_number']); ?>?');" class="inline">
                            <input type="hidden" name="delete_id" value="<?php echo $v['vehicle_id']; ?>">
                            <input type="hidden" name="customer_id" value="<?php echo $v['customer_id']; ?>">
                            <input type="hidden" name="reg_number" value="<?php echo htmlspecialchars($v['reg_number']); ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900 transition duration-150 bg-transparent border-none p-0 cursor-pointer">
                                Complete Service
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="text-center py-12 bg-white shadow-xl rounded-xl">
        <svg class="mx-auto h-12 w-12 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No vehicles in the service queue</h3>
        <p class="mt-1 text-sm text-gray-500">Get started by registering a new vehicle for service.</p>
        <div class="mt-6">
            <a href="garage_app.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                Register New Vehicle
            </a>
        </div>
    </div>
<?php endif; ?>

<?php html_footer(); ?>
