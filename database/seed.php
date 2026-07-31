<?php
/**
 * Seeder script to initialize the database with basic settings,
 * a default admin account, and sample shift types.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

// Load env variables
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

echo "Initializing database seeding...\n";

try {
    $db = Database::getInstance();

    // 1. Insert System Settings
    echo "Seeding system settings...\n";
    $settings = [
        ['setting_key' => 'company_name', 'setting_value' => 'UFOSE Team', 'description' => 'Name of the company'],
        ['setting_key' => 'working_hours_start', 'setting_value' => '09:00:00', 'description' => 'Standard shift start time'],
        ['setting_key' => 'working_hours_end', 'setting_value' => '17:00:00', 'description' => 'Standard shift end time'],
        ['setting_key' => 'grace_period_minutes', 'setting_value' => '15', 'description' => 'Grace time for late check-in in minutes'],
        ['setting_key' => 'geolocation_required', 'setting_value' => '0', 'description' => 'Whether GPS location is mandatory for clock-in (1=Yes, 0=No)']
    ];

    foreach ($settings as $setting) {
        $exists = $db->fetchColumn("SELECT COUNT(*) FROM system_settings WHERE setting_key = ?", [$setting['setting_key']]);
        if (!$exists) {
            $db->insert('system_settings', $setting);
        }
    }

    // 2. Insert Shift Types
    echo "Seeding default shift types...\n";
    $shifts = [
        ['name' => 'Morning Shift', 'start_time' => '06:00:00', 'end_time' => '14:00:00', 'grace_minutes' => 15],
        ['name' => 'General Shift', 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'grace_minutes' => 15],
        ['name' => 'Evening Shift', 'start_time' => '14:00:00', 'end_time' => '22:00:00', 'grace_minutes' => 15],
        ['name' => 'Night Shift', 'start_time' => '22:00:00', 'end_time' => '06:00:00', 'grace_minutes' => 15]
    ];

    foreach ($shifts as $shift) {
        $exists = $db->fetchColumn("SELECT COUNT(*) FROM shift_types WHERE name = ?", [$shift['name']]);
        if (!$exists) {
            $db->insert('shift_types', $shift);
        }
    }

    // 3. Create Default Admin
    echo "Seeding default admin user...\n";
    $adminEmail = 'admin@company.com';
    $adminPassword = 'adminpassword123'; // Change this immediately after first login

    $adminExists = $db->fetchColumn("SELECT COUNT(*) FROM users WHERE email = ?", [$adminEmail]);
    if (!$adminExists) {
        $adminId = $db->insert('users', [
            'name' => 'System Administrator',
            'email' => $adminEmail,
            'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active',
            'activated_at' => date('Y-m-d H:i:s')
        ]);
        
        // Seed default leave balances for admin
        $leaveTypes = ['sick', 'casual', 'annual', 'unpaid'];
        foreach ($leaveTypes as $type) {
            $db->insert('leave_balances', [
                'user_id' => $adminId,
                'leave_type' => $type,
                'year' => date('Y'),
                'total_days' => ($type === 'annual' ? 14 : ($type === 'sick' ? 7 : ($type === 'casual' ? 7 : 0))),
                'used_days' => 0
            ]);
        }
        echo "--> Admin account created: \n    Email: {$adminEmail}\n    Password: {$adminPassword}\n";
    } else {
        echo "--> Admin user already exists.\n";
    }

    echo "Seeding completed successfully!\n";

} catch (Exception $e) {
    die("Seeding failed: " . $e->getMessage() . "\n");
}
