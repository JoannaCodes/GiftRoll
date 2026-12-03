<?php

use App\Http\Controllers\ExchangeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExchangeController::class, 'home'])->name('home');
Route::post('/exchanges', [ExchangeController::class, 'create'])->name('exchange.create');
Route::post('/creator-access', [ExchangeController::class, 'accessCreator'])
    ->middleware('throttle:6,1,giftroll-creator-access:')
    ->name('exchange.creator-access');
Route::get('/join/{token}', [ExchangeController::class, 'joinPage'])->name('exchange.join');
Route::post('/join/{token}', [ExchangeController::class, 'join'])
    ->middleware('throttle:12,1,giftroll-join:')
    ->name('exchange.join.store');
Route::post('/join/{token}/draw', [ExchangeController::class, 'redeem'])
    ->middleware('throttle:12,1,giftroll-redeem:')
    ->name('exchange.redeem');
Route::delete('/join/{token}/draw', [ExchangeController::class, 'forgetGuest'])->name('exchange.forget-guest');
Route::post('/join/{token}/reveal-seen', [ExchangeController::class, 'markRevealSeen'])->name('exchange.reveal-seen');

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
