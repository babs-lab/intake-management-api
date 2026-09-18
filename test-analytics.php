<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Http\Controllers\Api\AnalyticsController;
use Illuminate\Http\Request;

try {
    $controller = new AnalyticsController();
    $response = $controller->overview(new Request());
    echo $response->getContent();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
