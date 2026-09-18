<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::where('email', 'user@example.com')->first();

if (!$user) {
    echo "User not found\n";
    exit;
}

$password = 'password';
$check = \Illuminate\Support\Facades\Hash::check($password, $user->password);

echo "User: " . $user->email . "\n";
echo "Password check: " . ($check ? "OK" : "FAIL") . "\n";
