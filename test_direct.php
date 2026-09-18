<?php

$email = 'user@example.com';
$password = 'password';

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create(
    '/api/login',
    'POST',
    [], // data
    [], // files
    [], // server
    ['CONTENT_TYPE' => 'application/json', 'Accept' => 'application/json'],
    json_encode(['email' => $email, 'password' => $password])
);

$response = $kernel->handle($request);

echo $response->getContent();
