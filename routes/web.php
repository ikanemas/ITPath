<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssessmentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/assessment/start', [AssessmentController::class, 'start'])
    ->middleware('auth')
    ->name('assessment.start');

Route::livewire('/assessment/{attempt}', 'take-assessment')
    ->middleware('auth')
    ->name('assessment.take');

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

Route::view('/dashboard', 'dashboard')
    ->middleware('auth')
    ->name('dashboard');

Route::livewire('/history.php', 'history')
    ->middleware('auth')
    ->name('history');

Route::livewire('/information.php', 'information')
    ->middleware('auth')
    ->name('information');

Route::livewire('/chatbot', 'chatbot')
    ->middleware('auth')
    ->name('chatbot');

Route::livewire(
    '/assessment/{attempt}/result',
    'result')
    ->middleware('auth')
    ->name('assessment.result');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('users', Admin\UserController::class)->only(['index', 'edit', 'update']);
    Route::resource('careers', Admin\CareerController::class)->except(['show', 'destroy']);
    Route::resource('questions', Admin\QuestionController::class)->only(['index', 'edit', 'update']);
    Route::resource('information', Admin\InformationController::class)->except('show');
    Route::resource('assessments', Admin\AssessmentController::class)->only(['index', 'show'])->parameters(['assessments' => 'attempt']);
});
