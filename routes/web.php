<?php

use App\Http\Controllers\ExchangeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExchangeController::class, 'home'])->name('home');
Route::post('/exchanges', [ExchangeController::class, 'create'])->name('exchange.create');
Route::post('/exchange-code', [ExchangeController::class, 'accessExchange'])
    ->middleware('throttle:12,1,giftroll-exchange-code:')
    ->name('exchange.access');
Route::post('/creator-access', [ExchangeController::class, 'accessCreator'])
    ->middleware('throttle:6,1,giftroll-creator-access:')
    ->name('exchange.creator-access');
Route::post('/my-draw', [ExchangeController::class, 'recover'])
    ->middleware('throttle:12,1,giftroll-recover:')
    ->name('exchange.recover');
Route::get('/my-draw/{id}', [ExchangeController::class, 'myDraw'])->name('exchange.my-draw');

Route::get('/join/{token}', [ExchangeController::class, 'joinPage'])->name('exchange.join');
Route::post('/join/{token}', [ExchangeController::class, 'join'])
    ->middleware('throttle:12,1,giftroll-join:')
    ->name('exchange.join.store');
Route::get('/exchange/{token}/result', [ExchangeController::class, 'joinPage'])->name('exchange.result');

Route::get('/manage/{token}', [ExchangeController::class, 'managePage'])->name('exchange.manage');
Route::post('/manage/{token}', [ExchangeController::class, 'verifyCreator'])
    ->middleware('throttle:6,1,giftroll-creator:')
    ->name('exchange.manage.verify');
Route::post('/manage/{token}/draw', [ExchangeController::class, 'draw'])
    ->middleware('throttle:3,1,giftroll-draw:')
    ->name('exchange.draw');
Route::post('/manage/{token}/creator-code', [ExchangeController::class, 'replaceCreatorCode'])
    ->middleware('throttle:6,1,giftroll-creator-replace:')
    ->name('exchange.creator-code.replace');
Route::get('/join/{token}/reveal/{revealToken}', [ExchangeController::class, 'reveal'])
    ->name('exchange.reveal');
