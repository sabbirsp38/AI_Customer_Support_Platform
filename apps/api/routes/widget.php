<?php

use App\Http\Controllers\Widget\WidgetController;
use Illuminate\Support\Facades\Route;

Route::get('/bots/{publicKey}', [WidgetController::class, 'config']);
Route::post('/conversations', [WidgetController::class, 'start']);
Route::get('/conversations/{conversation}', [WidgetController::class, 'history']);
Route::post('/conversations/{conversation}/messages', [WidgetController::class, 'message']);
Route::post('/conversations/{conversation}/handoff', [WidgetController::class, 'handoff']);
Route::post('/messages/{message}/feedback', [WidgetController::class, 'feedback']);
