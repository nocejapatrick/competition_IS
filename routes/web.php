<?php

use App\Http\Controllers\Admin\ContestantController;
use App\Http\Controllers\Admin\CriteriaGroupController;
use App\Http\Controllers\Admin\CriteriaItemController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\JudgeController as AdminJudgeController;
use App\Http\Controllers\Admin\JudgeLockController as AdminJudgeLockController;
use App\Http\Controllers\JudgeAuthController;
use App\Http\Controllers\JudgePortalController;
use App\Http\Controllers\JudgeRoundController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScoreController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return redirect()->route('admin.events.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('events', EventController::class)->except(['edit']);

        Route::prefix('events/{event}')->name('events.')->group(function () {
            Route::get('results', [EventController::class, 'results'])->name('results');

            Route::post('contestants', [ContestantController::class, 'store'])->name('contestants.store');
            Route::patch('contestants/{contestant}', [ContestantController::class, 'update'])->name('contestants.update');
            Route::delete('contestants/{contestant}', [ContestantController::class, 'destroy'])->name('contestants.destroy');

            Route::post('judges', [AdminJudgeController::class, 'store'])->name('judges.store');
            Route::patch('judges/{judge}', [AdminJudgeController::class, 'update'])->name('judges.update');
            Route::delete('judges/{judge}', [AdminJudgeController::class, 'destroy'])->name('judges.destroy');
            Route::delete('judges/{judge}/lock', [AdminJudgeLockController::class, 'unlock'])->name('judges.locks.unlock');

            Route::post('criteria-groups', [CriteriaGroupController::class, 'store'])->name('criteria-groups.store');
            Route::patch('criteria-groups/{criteriaGroup}', [CriteriaGroupController::class, 'update'])->name('criteria-groups.update');
            Route::patch('criteria-groups/{criteriaGroup}/move', [CriteriaGroupController::class, 'move'])->name('criteria-groups.move');
            Route::delete('criteria-groups/{criteriaGroup}', [CriteriaGroupController::class, 'destroy'])->name('criteria-groups.destroy');

            Route::post('criteria-groups/{criteriaGroup}/criteria-items', [CriteriaItemController::class, 'store'])->name('criteria-groups.criteria-items.store');
            Route::patch('criteria-groups/{criteriaGroup}/criteria-items/{criteriaItem}', [CriteriaItemController::class, 'update'])->name('criteria-groups.criteria-items.update');
            Route::delete('criteria-groups/{criteriaGroup}/criteria-items/{criteriaItem}', [CriteriaItemController::class, 'destroy'])->name('criteria-groups.criteria-items.destroy');
        });
    });

Route::prefix('events/{event}/judge')->name('judge.')->group(function () {
    Route::get('/', [JudgeAuthController::class, 'create'])->name('login.form');
    Route::post('/', [JudgeAuthController::class, 'store'])->name('login');
    Route::post('/logout', [JudgeAuthController::class, 'destroy'])->name('logout');

    Route::middleware('judge.auth')->group(function () {
        Route::get('/portal', [JudgePortalController::class, 'show'])->name('portal');
        Route::post('/scores', [ScoreController::class, 'submit'])->name('scores.submit');
        Route::delete('/scores/{contestant}/{criteriaItem}', [ScoreController::class, 'destroy'])->name('scores.destroy');
        Route::post('/contestants/{contestant}/lock', [JudgeRoundController::class, 'lock'])->name('contestants.lock');
    });
});

require __DIR__.'/auth.php';
