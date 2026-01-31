<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FileExplorerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::middleware(['auth', 'file.explorer'])->group(function () {
    Route::get('/explorer', [FileExplorerController::class, 'index']);
    Route::get('/explorer/browse', [FileExplorerController::class, 'browse']);
    Route::get('/explorer/file', [FileExplorerController::class, 'serve']); // pour PDF, TXT...
    Route::get('/explorer/html', [FileExplorerController::class, 'serveHtml']); // pour HTML
});

require __DIR__.'/auth.php';
