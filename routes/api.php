<?php

use App\Http\Controllers\Api\AccessController;
use App\Http\Controllers\Api\DeviceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/device/activate',[DeviceController::class,'activate']);

Route::middleware(['device.auth', 'reap.sessions'])->group(function () {
    // heartbeat route
    Route::post('/device/ping',[DeviceController::class,'heartbeat']);

    // device-initiated unpair (revokes the token server-side)
    Route::post('/device/unpair',[DeviceController::class,'unpair']);

    // global client behavior config (idle/shutdown timers + Task Manager flag)
    Route::get('/device/config',[DeviceController::class,'config']);

    // remote command delivery (client polls every ~10s) + ack
    Route::post('/device/commands',[DeviceController::class,'commands']);
    Route::post('/device/ack',[DeviceController::class,'ack']);

    // RFID scan / session endpoints used by the desktop client
    Route::post('/access/scan', [AccessController::class, 'scan']);
    Route::get('/access/blocked-students', [AccessController::class, 'blockedStudents']);
    Route::post('/access/logout', [AccessController::class, 'logout']);
    Route::post('/access/usage', [AccessController::class, 'usage']);
    Route::post('/access/visited-sites', [AccessController::class, 'visitedSites']);
    Route::post('/access/blocked-domains', [AccessController::class, 'blockedDomainAttempt']);
});