<?php
// quick_test.php
require_once './config/database.php';
require_once './functions/client_crud.php';

echo "<h3>Testing Fixed ClientCRUD</h3>";

try {
    $clientCRUD = new ClientCrud();
    echo "<p style='color: green;'>✅ ClientCRUD instantiated</p>";
    
    // Test data
    $testData = [
        'name' => 'Mr. John Smith',
        'title' => 'Mr.',
        'phone' => '1234567890',
        'email' => 'john@example.com',
        'address' => '123 Test Street',
        'location' => 'Test City',
        'url' => '',
        'note' => 'Test client'
    ];
    
    echo "<p>Test data prepared</p>";
    
    // Try to create client
    $result = $clientCRUD->createClientSimple($testData, []);
    
    if ($result['success']) {
        echo "<p style='color: green;'>✅ Client created successfully!</p>";
        echo "<p>Client ID: " . $result['id'] . "</p>";
        
        // Verify the client was saved
        $client = $clientCRUD->getClientByIdSimple($result['id']);
        if ($client) {
            echo "<p style='color: green;'>✅ Client retrieved from database</p>";
            echo "<p>Name: " . $client['name'] . "</p>";
            echo "<p>Title: " . $client['title'] . "</p>";
            echo "<p>Email: " . $client['email'] . "</p>";
        } else {
            echo "<p style='color: red;'>❌ Could not retrieve client</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Client creation failed: " . $result['message'] . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace: " . $e->getTraceAsString() . "</p>";
}

echo "<hr>";
echo "<p><a href='event-add.php'>Try Event Add Form Now</a></p>";
?>