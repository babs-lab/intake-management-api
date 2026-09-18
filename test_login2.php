<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$request = \Illuminate\Http\Request::create(
    '/api/login',
    'POST',
    ['email' => 'user@example.com', 'password' => 'password']
);
$request->headers->set('Content-Type', 'application/json');
$request->headers->set('Accept', 'application/json');

$validator = \Illuminate\Support\Facades\Validator::make(
    $request->all(),
    [
        'email' => 'required|email',
        'password' => 'required',
    ]
);

if ($validator->fails()) {
    echo "Validation failed: " . json_encode($validator->errors()) . "\n";
    exit;
}

$user = \App\Models\User::where('email', $request->email)->first();

if (!$user) {
    echo "User not found\n";
    exit;
}

if (!\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
    echo "Password mismatch\n";
    exit;
}

echo "Login OK\n";
