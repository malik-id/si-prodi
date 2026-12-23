<?php

use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureWorkspaceAccess;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(EnsureWorkspaceAccess::class)->prefix('workspace')->name('workspace.')->group(function (): void {
    Route::get('/', [WorkspaceController::class, 'index'])->name('index');
    Route::post('/context', [WorkspaceController::class, 'selectContext'])->name('context');
    Route::get('/units/{unit}', [WorkspaceController::class, 'showUnit'])->whereNumber('unit')->name('units.show');
    Route::post('/units', [WorkspaceController::class, 'createUnit'])->name('units.create');
    Route::post('/units/{unit}/update', [WorkspaceController::class, 'updateUnit'])->whereNumber('unit')->name('units.update');
    Route::post('/units/{unit}/profile', [WorkspaceController::class, 'profile'])->whereNumber('unit')->name('units.profile');
    Route::post('/units/{unit}/official', [WorkspaceController::class, 'official'])->whereNumber('unit')->name('units.official');
    Route::post('/accounts', [WorkspaceController::class, 'createAccount'])->name('accounts.create');
    Route::post('/assignments', [WorkspaceController::class, 'grant'])->name('assignments.grant');
    Route::post('/assignments/{assignment}/revoke', [WorkspaceController::class, 'revoke'])->whereNumber('assignment')->name('assignments.revoke');
    Route::post('/accounts/{user}/status', [WorkspaceController::class, 'accountStatus'])->whereNumber('user')->name('accounts.status');
});
