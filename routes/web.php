<?php

use App\Http\Controllers\QrController;
use App\Http\Controllers\QrSvgController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/qr', [QrController::class, 'index'])->name('qr.form');
Route::post('/qr/generate', [QrController::class, 'generate'])->name('qr.generate');
Route::get('/qr/download/{filename}', [QrController::class, 'download'])->name('qr.download');

Route::get('/qr-svg', [QrSvgController::class, 'index'])->name('qr.svg.form');
Route::post('/qr-svg/generate', [QrSvgController::class, 'generate'])->name('qr.svg.generate');
Route::get('/qr-svg/download/{filename}', [QrSvgController::class, 'download'])->name('qr.svg.download');
