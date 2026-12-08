<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\Portal;
use Illuminate\Support\Facades\Route;

// Passwordless sign in: email address -> emailed 6 digit code.
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginCodeController::class, 'create'])->name('login');
    Route::post('login', [LoginCodeController::class, 'store'])->name('login.send');
    Route::get('login/verify', [LoginCodeController::class, 'verifyForm'])->name('login.verify');
    Route::post('login/verify', [LoginCodeController::class, 'verify'])->middleware('throttle:10,1')->name('login.check');
    Route::post('login/password', [LoginCodeController::class, 'password'])->middleware('throttle:10,1')->name('login.password');
});

// Guide images (public, addressed by unguessable uuid).
Route::get('media/{media}/{filename?}', MediaFileController::class)->name('media.show');

Route::post('logout', [LoginCodeController::class, 'destroy'])->middleware('auth')->name('logout');

// Client knowledge base.
Route::middleware('auth')->group(function () {
    Route::get('/', Portal\HomeController::class)->name('home');
    Route::get('search', Portal\SearchController::class)->middleware('throttle:60,1')->name('search');
    Route::get('docs/{collection}/{guide}', [Portal\GuideController::class, 'show'])->name('docs.show');
    Route::post('docs/{collection}/{guide}/feedback', [Portal\GuideController::class, 'feedback'])->name('docs.feedback');

    Route::get('settings', [Portal\SettingsController::class, 'edit'])->name('settings');
    Route::patch('settings/profile', [Portal\SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('settings/mcp', [Portal\SettingsController::class, 'updateMcp'])->name('settings.mcp');
    Route::post('settings/mcp/tokens', [Portal\SettingsController::class, 'createToken'])->name('settings.tokens.store');
    Route::delete('settings/mcp/tokens/{token}', [Portal\SettingsController::class, 'revokeToken'])->name('settings.tokens.destroy');
});

// Admin backend.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::post('view-as', Portal\ViewAsController::class)->name('view-as');

    Route::resource('organisations', Admin\OrganisationController::class)->except('show');
    Route::post('organisations/{organisation}/contacts', [Admin\ContactController::class, 'store'])->name('organisations.contacts.store');
    Route::put('organisations/{organisation}/contacts/{contact}', [Admin\ContactController::class, 'update'])->name('organisations.contacts.update');
    Route::delete('organisations/{organisation}/contacts/{contact}', [Admin\ContactController::class, 'destroy'])->name('organisations.contacts.destroy');

    Route::resource('collections', Admin\CollectionController::class)->except('show');
    Route::post('collections/{collection}/move', [Admin\CollectionController::class, 'move'])->name('collections.move');

    Route::post('guides/preview', [Admin\GuideController::class, 'preview'])->name('guides.preview');
    Route::resource('guides', Admin\GuideController::class)->except('show');
    Route::post('guides/{guide}/revisions/{revision}/restore', [Admin\GuideController::class, 'restore'])->name('guides.restore');

    Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
    Route::post('media', [Admin\MediaController::class, 'store'])->middleware('throttle:120,1')->name('media.store');
    Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
    Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');

    Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
    Route::post('settings/admins', [Admin\SettingsController::class, 'storeAdmin'])->name('settings.admins.store');
    Route::delete('settings/admins/{user}', [Admin\SettingsController::class, 'destroyAdmin'])->name('settings.admins.destroy');
    Route::put('settings/mail', [Admin\MailSettingsController::class, 'update'])->name('settings.mail.update');
    Route::post('settings/mail/test', [Admin\MailSettingsController::class, 'test'])->middleware('throttle:10,1')->name('settings.mail.test');
    Route::put('settings/password', [Admin\PasswordController::class, 'update'])->name('settings.password.update');
    Route::delete('settings/password', [Admin\PasswordController::class, 'destroy'])->name('settings.password.destroy');
    Route::post('settings/tokens', [Admin\SettingsController::class, 'createToken'])->name('settings.tokens.store');
    Route::delete('settings/tokens/{token}', [Admin\SettingsController::class, 'revokeToken'])->name('settings.tokens.destroy');
});
