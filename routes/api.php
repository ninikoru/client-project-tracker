<?php

use App\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

// Prefixed with /api by bootstrap/app.php, so this serves GET /api/projects.

Route::apiResource('projects', ProjectController::class);
