<?php

use App\Http\Controllers\ArchivoPublicoController;
use Illuminate\Support\Facades\Route;

Route::get('/archivos/{archivo}', ArchivoPublicoController::class)
    ->middleware('signed')
    ->name('archivos.publicos.show');

Route::view('/', 'app');
Route::view('/{any}', 'app')->where('any', '^(?!api/).*$');
