<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetImageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExchangeRateController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\HardwareAssetController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LabelPrintController;
use App\Http\Controllers\LarkUserController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MaintenanceJobController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\PartImageController;
use App\Http\Controllers\PartInstallationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockLaptopController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureMenuAccess;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1');
Route::get('/auth/google/url', [GoogleAuthController::class, 'url'])->middleware('throttle:10,1');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1');
Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange'])->middleware('throttle:10,1');

Route::middleware([AuthenticateApiToken::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/password', [PasswordController::class, 'update']);

    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/options', [SettingsController::class, 'addOption']);
    Route::delete('/settings/options', [SettingsController::class, 'removeOption']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::get('/lark/users', LarkUserController::class);
    Route::get('/notifications', NotificationController::class);

    Route::middleware([EnsureMenuAccess::class])->group(function () {
        Route::get('/meta', [AssetController::class, 'meta']);
        Route::get('/dashboard', [AssetController::class, 'dashboard']);
        Route::get('/overview', OverviewController::class);
        Route::get('/exports/{menu}', ExportController::class)->where('menu', '[a-z0-9-]+');
        Route::get('/assets/export', [AssetController::class, 'export']);
        Route::get('/assets', [AssetController::class, 'index']);
        Route::post('/assets', [AssetController::class, 'store']);
        Route::get('/assets/{asset}', [AssetController::class, 'show']);
        Route::put('/assets/{asset}', [AssetController::class, 'update']);
        Route::post('/assets/{asset}/print-logs', [LabelPrintController::class, 'storeForAsset']);
        Route::post('/assets/{asset}/images', [AssetImageController::class, 'store']);
        Route::get('/assets/{asset}/images/{image}', [AssetImageController::class, 'show'])->scopeBindings()->withTrashed();
        Route::put('/assets/{asset}/images/{image}', [AssetImageController::class, 'update'])->scopeBindings();
        Route::delete('/assets/{asset}/images/{image}', [AssetImageController::class, 'destroy'])->scopeBindings();
        Route::get('/loans', [LoanController::class, 'index']);
        Route::get('/maintenance-jobs', [MaintenanceJobController::class, 'index']);

        Route::get('/inventory/{group}', [InventoryController::class, 'index'])->where('group', '[a-z0-9-]+');
        Route::get('/inventory-items/{identifier}', [InventoryController::class, 'show'])->where('identifier', '[A-Za-z0-9._-]+');

        Route::get('/stock-laptops', [StockLaptopController::class, 'index']);
        Route::get('/stock-laptops/{barcode}', [StockLaptopController::class, 'show'])->where('barcode', '[A-Za-z0-9._-]+');
        Route::delete('/stock-laptops/{asset}', [StockLaptopController::class, 'destroy']);

        Route::get('/hardware-assets', [HardwareAssetController::class, 'index']);
        Route::get('/hardware-assets/{identifier}', [HardwareAssetController::class, 'show'])->where('identifier', '[A-Za-z0-9._-]+');
        Route::put('/hardware-assets/{asset}', [HardwareAssetController::class, 'update']);
        Route::put('/hardware-assets/{asset}/barcode', [HardwareAssetController::class, 'updateBarcode']);
        Route::delete('/hardware-assets/{asset}', [HardwareAssetController::class, 'destroy']);

        Route::get('/parts', [PartController::class, 'index']);
        Route::post('/parts', [PartController::class, 'store']);
        Route::post('/parts/{part}/images', [PartImageController::class, 'store']);
        Route::get('/parts/{part}/images/{image}', [PartImageController::class, 'show'])->scopeBindings()->withTrashed();
        Route::put('/parts/{part}/images/{image}', [PartImageController::class, 'update'])->scopeBindings();
        Route::delete('/parts/{part}/images/{image}', [PartImageController::class, 'destroy'])->scopeBindings();
        Route::get('/parts/{identifier}', [PartController::class, 'show'])->where('identifier', '[A-Za-z0-9._-]+');
        Route::post('/parts/{part}/print-logs', [LabelPrintController::class, 'storeForPart']);
        Route::put('/parts/{part}', [PartController::class, 'update']);
        Route::delete('/parts/{part}', [PartController::class, 'destroy']);

        Route::get('/part-installations', [PartInstallationController::class, 'index']);
        Route::post('/part-installations', [PartInstallationController::class, 'store']);
        Route::delete('/part-installations/{partInstallation}', [PartInstallationController::class, 'destroy']);

        Route::get('/exchange-rates/usd-idr', ExchangeRateController::class);
        Route::get('/subscriptions', [SubscriptionController::class, 'index']);
        Route::post('/subscriptions', [SubscriptionController::class, 'store']);
        Route::get('/subscriptions/{identifier}', [SubscriptionController::class, 'show'])->where('identifier', '[A-Za-z0-9._+-]+');
        Route::put('/subscriptions/{subscription}', [SubscriptionController::class, 'update']);
        Route::delete('/subscriptions/{subscription}', [SubscriptionController::class, 'destroy']);
        Route::post('/subscriptions/{subscription}/payments', [SubscriptionController::class, 'pay']);
        Route::post('/subscriptions/{subscription}/payments/{payment}/invoice', [SubscriptionController::class, 'storeInvoice'])->scopeBindings();
        Route::get('/subscriptions/{subscription}/payments/{payment}/invoice', [SubscriptionController::class, 'showInvoice'])->scopeBindings();
        Route::delete('/subscriptions/{subscription}/payments/{payment}/invoice', [SubscriptionController::class, 'destroyInvoice'])->scopeBindings();
        Route::post('/subscriptions/{subscription}/decision', [SubscriptionController::class, 'decide']);
        Route::post('/subscriptions/{subscription}/discontinue', [SubscriptionController::class, 'discontinue']);
        Route::post('/subscriptions/{subscription}/reactivate', [SubscriptionController::class, 'reactivate']);

        Route::get('/repairs', [RepairController::class, 'index']);
        Route::get('/repairs/{repair}', [RepairController::class, 'show']);
        Route::post('/repairs', [RepairController::class, 'store']);
        Route::post('/repairs/{repair}/complete', [RepairController::class, 'complete']);
        Route::put('/repairs/{repair}', [RepairController::class, 'update']);
        Route::delete('/repairs/{repair}', [RepairController::class, 'destroy']);

        Route::get('/rentals', [RentalController::class, 'index']);
        Route::post('/rentals', [RentalController::class, 'store']);
        Route::post('/rentals/{rental}/return', [RentalController::class, 'giveBack']);
        Route::delete('/rentals/{rental}', [RentalController::class, 'destroy']);

        Route::get('/handovers', [HandoverController::class, 'index']);
        Route::post('/handovers', [HandoverController::class, 'store']);
        Route::post('/handovers/{handover}/stock', [HandoverController::class, 'toStock']);
        Route::delete('/handovers/{handover}', [HandoverController::class, 'destroy']);

        Route::get('/trash', [TrashController::class, 'index']);
        Route::post('/trash/empty', [TrashController::class, 'empty']);
        Route::post('/trash/restore-many', [TrashController::class, 'restoreMany']);
        Route::post('/trash/force-delete', [TrashController::class, 'forceDeleteMany']);
        Route::get('/trash/{type}/{id}', [TrashController::class, 'show']);
        Route::post('/trash/restore', [TrashController::class, 'restore']);
    });
});
