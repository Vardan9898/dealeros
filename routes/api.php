<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\ViewingController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WageController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\ExcelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingController;

// Dashboard & Reports
Route::get('dashboard', [DashboardController::class, 'index']);
Route::get('reports', [DashboardController::class, 'reports']);
Route::get('vat', [DashboardController::class, 'vat']);

// Vehicles
Route::get('vehicles/search/{query}', [VehicleController::class, 'search']);
Route::post('vehicles/{stockId}/sell', [VehicleController::class, 'sell']);
Route::apiResource('vehicles', VehicleController::class)->parameters(['vehicles' => 'stockId']);

// Investors
Route::get('investors/{id}/vehicles', [InvestorController::class, 'vehicles']);
Route::apiResource('investors', InvestorController::class);

// Expenses
Route::apiResource('expenses', ExpenseController::class);

// Collections & Deliveries
Route::apiResource('movements', CollectionController::class);

// Viewings
Route::apiResource('viewings', ViewingController::class);

// Fines
Route::apiResource('fines', FineController::class);

// Services
Route::apiResource('services', ServiceController::class);

// Receipts
Route::apiResource('receipts', ReceiptController::class);

// Staff & Wages
Route::apiResource('staff', StaffController::class);
Route::apiResource('wages', WageController::class);

// Invoices
Route::get('invoices', [InvoiceController::class, 'index']);
Route::get('invoices/{id}', [InvoiceController::class, 'show']);
Route::post('invoices', [InvoiceController::class, 'store']);

// Tasks
Route::apiResource('tasks', TaskController::class);

// Photos
Route::get('photos/{stockId}', [PhotoController::class, 'index']);
Route::post('photos/{stockId}', [PhotoController::class, 'store']);
Route::put('photos/{id}/update', [PhotoController::class, 'update']);
Route::delete('photos/{id}', [PhotoController::class, 'destroy']);

// Files
Route::post('files/{stockId}/{subfolder}', [FileController::class, 'upload']);
Route::get('files/{stockId}/{subfolder}', [FileController::class, 'listFiles']);
Route::get('files/{stockId}/{subfolder}/{filename}', [FileController::class, 'serve']);

// Excel
Route::post('excel/import', [ExcelController::class, 'import']);
Route::get('excel/export', [ExcelController::class, 'export']);
Route::get('excel/template', [ExcelController::class, 'template']);

// Settings
Route::get('settings', [SettingController::class, 'index']);
Route::post('settings', [SettingController::class, 'store']);
