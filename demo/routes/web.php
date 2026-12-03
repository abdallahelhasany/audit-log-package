<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/products');

Route::resource('products', ProductController::class)->except('show');
Route::get('/products/{id}/history', [AuditController::class, 'history'])->whereNumber('id')->name('products.history');
Route::get('/activity', [AuditController::class, 'activity'])->name('audit.activity');
Route::get('/integrity', [AuditController::class, 'integrity'])->name('audit.integrity');
Route::post('/acting-as', [AuditController::class, 'actingAs'])->name('acting-as');
