<?php

use App\Http\Controllers\Auth\NotificationController;
use App\Http\Controllers\Auth\PushSubscriptionController;
use App\Http\Controllers\Auth\UserController;
use Illuminate\Support\Facades\Route;
use Rivet\Http\Controllers\Auth\PermissionController;
use Rivet\Http\Controllers\Auth\RoleController;
use Rivet\Http\Controllers\RouteController;
use Rivet\Http\Controllers\Storage\FileController;
use Rivet\Http\Controllers\Storage\MediaController;

/*
 * The routes of api/auth come from Rivet. After adding one here, run `make seed`:
 * without its permission, a route is open to any logged-in user.
 */

Route::middleware('rivet.auth:sanctum')->group(function () {
    // Replaces the one of Rivet, to validate the profile with the rules of the application.
    Route::put('auth', [UserController::class, 'editProfile'])->middleware('dataValidation:auth.user');

    Route::prefix('auth/notification')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'list');
        Route::put('read', 'read');
        Route::delete('{id}', 'delete')->whereUuid('id');
        Route::delete('/', 'clear');
    });

    Route::prefix('auth/notification/push')->controller(PushSubscriptionController::class)->group(function () {
        Route::get('/', 'key');
        Route::post('/', 'subscribe')->middleware('dataValidation:auth.pushSubscription');
    });

    Route::prefix('user')->controller(UserController::class)->middleware('dataValidation:auth.user')->group(function () {
        Route::get('/', 'list');
        Route::get('{uid}', 'show')->whereNumber('uid');
        Route::post('/', 'add');
        Route::put('{uid}', 'edit')->whereNumber('uid');
        Route::delete('{uid}', 'remove')->whereNumber('uid');
        Route::delete('{uid}/2fa', 'resetTwoFactor')->whereNumber('uid');
        Route::put('{uid}/pwd/renew', 'sendPasswordLink')->whereNumber('uid')->withoutMiddleware('dataValidation:auth.user');
    });

    Route::prefix('role')->controller(RoleController::class)->middleware('dataValidation:auth.role,rivet')->group(function () {
        Route::get('/', 'list');
        Route::get('{uid}', 'show')->whereNumber('uid');
        Route::post('/', 'add');
        Route::put('{uid}', 'edit')->whereNumber('uid');
        Route::delete('{uid}', 'remove')->whereNumber('uid');
    });

    Route::prefix('permission')->controller(PermissionController::class)->middleware('dataValidation:auth.permission,rivet')->group(function () {
        Route::get('/', 'list');
        Route::get('{uid}', 'show')->whereNumber('uid');
        Route::post('/', 'add');
        Route::put('{uid}', 'edit')->whereNumber('uid');
        Route::delete('{uid}', 'remove')->whereNumber('uid');
    });

    Route::get('route', [RouteController::class, 'routes']);

    Route::prefix('storage/media')->controller(MediaController::class)->middleware('dataValidation:storage.media,rivet')->group(function () {
        Route::get('/', 'list');
        Route::get('{uid}', 'show')->whereNumber('uid');
        Route::post('/', 'add');
        Route::put('{uid}', 'edit')->whereNumber('uid');
        Route::delete('{uid}', 'remove')->whereNumber('uid');
    });

    Route::prefix('storage/file')->controller(FileController::class)->group(function () {
        Route::get('/', 'list');
        Route::get('{uid}', 'show')->whereNumber('uid');
        Route::post('upload', 'upload')->middleware('dataValidation:storage.file,rivet');
        Route::delete('{uid}', 'remove')->whereNumber('uid');
        Route::get('stream/{token}.{action}', 'stream')->where(['token' => '[0-9A-Za-z]+', 'action' => 'show|down']);
    });
});
