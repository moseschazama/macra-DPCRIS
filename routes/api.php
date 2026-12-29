<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConnectorController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:login')->name('api.register');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.logout');

        Route::prefix('agent')->group(function () {
            Route::get('/bootstrap', [AgentController::class, 'bootstrap'])->name('api.agent.bootstrap');
            Route::get('/parcels', [AgentController::class, 'parcels'])->name('api.agent.parcels');
            Route::get('/parcels/{trackingNo}/label', [AgentController::class, 'label'])->name('api.agent.parcels.label');
            Route::post('/sync', [AgentController::class, 'sync'])->name('api.agent.sync');
        });

        Route::prefix('customer')->group(function () {
            Route::get('/parcels', [CustomerController::class, 'parcels'])->name('api.customer.parcels');
            Route::get('/complaints', [CustomerController::class, 'complaints'])->name('api.customer.complaints');
        });
    });

    Route::middleware('throttle:public-api')->prefix('public')->group(function () {
        Route::get('/districts', [PublicController::class, 'districts'])->name('api.public.districts');
        Route::get('/parcels/{trackingNo}', [PublicController::class, 'track'])->name('api.public.track');
        Route::post('/parcels/{trackingNo}/verification', [PublicController::class, 'startVerification'])->name('api.public.verification.start');
        Route::post('/verification/{sessionPublicId}', [PublicController::class, 'verify'])->name('api.public.verification.verify');
        Route::post('/parcels/{trackingNo}/chat', [PublicController::class, 'chat'])->name('api.public.chat');
        Route::post('/complaints', [PublicController::class, 'complaintStore'])->name('api.public.complaints.store');
        Route::get('/complaints/{reference}', [PublicController::class, 'complaintShow'])->name('api.public.complaints.show');
    });

    Route::prefix('connector')->group(function () {
        Route::post('/parcels', [ConnectorController::class, 'storeParcel'])
            ->middleware('api.client:parcels.write')->name('api.connector.parcels.store');
        Route::post('/parcels/csv', [ConnectorController::class, 'importCsv'])
            ->middleware('api.client:parcels.write')->name('api.connector.parcels.csv');
        Route::get('/parcels/{trackingNo}', [ConnectorController::class, 'showParcel'])
            ->middleware('api.client:parcels.read')->name('api.connector.parcels.show');
        Route::get('/licence', [ConnectorController::class, 'licence'])
            ->middleware('api.client:licence.read')->name('api.connector.licence');
    });
});
