<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

User::create([
    'name' => 'Admin',
    'email' => 'admin@imonitor.com',
    'password' => Hash::make('password123'),
    'role' => 'admin',
    'must_change_password' => false,
]);

echo "Admin user created.\n";
?>
