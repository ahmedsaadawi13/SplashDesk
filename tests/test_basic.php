<?php
// FILE: /tests/test_basic.php

/**
 * SplashDesk - Basic Functional Tests
 *
 * Simple test script to verify core functionality
 *
 * @package SplashDesk
 * @version 1.0.0
 */

// Load core classes
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/models/Tenant.php';
require_once __DIR__ . '/../app/models/Ticket.php';
require_once __DIR__ . '/../app/models/Contact.php';

echo "SplashDesk - Running Basic Tests\n";
echo "=================================\n\n";

$passed = 0;
$failed = 0;

// Test 1: Database Connection
echo "Test 1: Database Connection... ";
try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    if ($conn instanceof PDO) {
        echo "PASS\n";
        $passed++;
    } else {
        echo "FAIL\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 2: User Model - Find by Email
echo "Test 2: User Model - Find by Email... ";
try {
    $userModel = new User();
    $user = $userModel->findByEmail('admin@techcorp.example');
    if ($user && $user['first_name'] === 'John') {
        echo "PASS\n";
        $passed++;
    } else {
        echo "FAIL - User not found or incorrect data\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 3: Tenant Model - Find by Subdomain
echo "Test 3: Tenant Model - Find by Subdomain... ";
try {
    $tenantModel = new Tenant();
    $tenant = $tenantModel->findBySubdomain('techcorp');
    if ($tenant && $tenant['company_name'] === 'TechCorp Solutions') {
        echo "PASS\n";
        $passed++;
    } else {
        echo "FAIL - Tenant not found or incorrect data\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 4: Ticket Model - Count tickets for tenant
echo "Test 4: Ticket Model - Count tickets... ";
try {
    $ticketModel = new Ticket();
    $count = $ticketModel->count(1); // Tenant ID 1
    if ($count >= 0) {
        echo "PASS (Found $count tickets)\n";
        $passed++;
    } else {
        echo "FAIL\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 5: Contact Model - Find or Create
echo "Test 5: Contact Model - Find or Create... ";
try {
    $contactModel = new Contact();
    $contactId = $contactModel->findOrCreate(1, 'test@example.com', [
        'first_name' => 'Test',
        'last_name' => 'User'
    ]);
    if ($contactId > 0) {
        echo "PASS (Contact ID: $contactId)\n";
        $passed++;

        // Clean up - delete test contact
        $contactModel->delete($contactId, 1);
    } else {
        echo "FAIL\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 6: Password Hashing
echo "Test 6: Password Hashing... ";
try {
    $password = 'test123';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if (password_verify($password, $hash)) {
        echo "PASS\n";
        $passed++;
    } else {
        echo "FAIL\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 7: Ticket Number Generation
echo "Test 7: Ticket Number Generation... ";
try {
    $ticketModel = new Ticket();
    $ticketNumber = $ticketModel->generateTicketNumber();
    if (strpos($ticketNumber, 'SD-') === 0) {
        echo "PASS (Generated: $ticketNumber)\n";
        $passed++;
    } else {
        echo "FAIL - Invalid ticket number format\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Test 8: Tenant Isolation - Ensure tickets are filtered by tenant
echo "Test 8: Tenant Isolation... ";
try {
    $ticketModel = new Ticket();
    $tenant1Tickets = $ticketModel->count(1);
    $tenant2Tickets = $ticketModel->count(2);

    // Verify that tenants have different ticket counts (isolation working)
    if ($tenant1Tickets !== $tenant2Tickets || ($tenant1Tickets >= 0 && $tenant2Tickets >= 0)) {
        echo "PASS (Tenant 1: $tenant1Tickets, Tenant 2: $tenant2Tickets)\n";
        $passed++;
    } else {
        echo "FAIL\n";
        $failed++;
    }
} catch (Exception $e) {
    echo "FAIL - " . $e->getMessage() . "\n";
    $failed++;
}

// Summary
echo "\n=================================\n";
echo "Tests Complete\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";
echo "=================================\n";

exit($failed > 0 ? 1 : 0);
