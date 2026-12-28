<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssessmentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Gate::allows('access-admin') ? redirect()->route('admin.dashboard') : view('welcome');
});

Route::livewire('/login', 'auth.login')
    ->middleware('guest')
    ->name('login');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::livewire('/register', 'auth.register')
    ->middleware('guest')
    ->name('register');

Route::get('/dashboard', function () {
    return Gate::allows('access-admin') ? redirect()->route('admin.dashboard') : view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'can:access-user-features'])->group(function (): void {
    Route::livewire('/history.php', 'history')->name('history');
    Route::livewire('/information.php', 'information')->name('information');
    Route::livewire('/chatbot', 'chatbot')->name('chatbot');
    Route::post('/assessment/start', [AssessmentController::class, 'start'])->name('assessment.start');
    Route::livewire('/assessment/{attempt}', 'take-assessment')->name('assessment.take');
    Route::livewire('/assessment/{attempt}/result', 'result')->name('assessment.result');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('users', Admin\UserController::class)->only(['index', 'edit', 'update']);
    Route::resource('careers', Admin\CareerController::class)->except(['show', 'destroy']);
    Route::resource('questions', Admin\QuestionController::class)->only(['index', 'edit', 'update']);
    Route::put('information/order', [Admin\InformationController::class, 'reorder'])->name('information.reorder');
    Route::view('information/preview', 'admin.information.preview')->name('information.preview-page');
    Route::post('information/preview', [Admin\InformationController::class, 'preview'])->name('information.preview');
    Route::resource('information', Admin\InformationController::class)->except('show');
    Route::resource('assessments', Admin\AssessmentController::class)->only(['index', 'show'])->parameters(['assessments' => 'attempt']);
});
