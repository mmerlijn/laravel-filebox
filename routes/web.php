<?php

use Illuminate\Support\Facades\Route;
use Mmerlijn\Filebox\Http\Controllers\FileboxController;

Route::middleware(config('filebox.route_middleware', ['web', 'auth']))
    ->prefix(trim((string) config('filebox.route_prefix', 'filebox'), '/'))
    ->name('filebox.')
    ->group(function () {
        Route::get('/', [FileboxController::class, 'index'])->name('index');
        Route::post('/directories', [FileboxController::class, 'createDirectory'])->name('create-directory');
        Route::post('/files', [FileboxController::class, 'upload'])->name('upload');
        Route::get('/download/{path}', [FileboxController::class, 'download'])->where('path', '.*')->name('download');
        Route::delete('/files/{path}', [FileboxController::class, 'deleteFile'])->where('path', '.*')->name('delete-file');
        Route::delete('/directories/{path}', [FileboxController::class, 'deleteDirectory'])->where('path', '.*')->name('delete-directory');
        Route::get('/browse/{path}', [FileboxController::class, 'index'])->where('path', '.*')->name('browse');
    });
