<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ProgramExecutionController;
use App\Http\Controllers\ProposalReviewController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureWorkspaceAccess;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/admin/login', [SessionController::class, 'show'])->name('auth.login');
Route::post('/admin/login', [SessionController::class, 'store'])->name('auth.authenticate');
Route::post('/admin/logout', [SessionController::class, 'destroy'])->name('auth.logout');
Route::get('/admin', fn () => redirect()->route('workspace.index'))->middleware(EnsureWorkspaceAccess::class)->name('admin.index');
Route::get('/admin/workspace', fn () => redirect()->route('workspace.index'))->middleware(EnsureWorkspaceAccess::class);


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

    Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
    Route::post('/periods', [PeriodController::class, 'create'])->name('periods.create');
    Route::get('/periods/{period}', [PeriodController::class, 'show'])->whereNumber('period')->name('periods.show');
    Route::post('/periods/{period}/schedule', [PeriodController::class, 'update'])->whereNumber('period')->name('periods.update');
    Route::post('/periods/{period}/open', [PeriodController::class, 'open'])->whereNumber('period')->name('periods.open');
    Route::post('/periods/{period}/units/{unitPeriod}/close', [PeriodController::class, 'close'])->whereNumber('period')->whereNumber('unitPeriod')->name('periods.close');
    Route::post('/periods/{period}/units/{unitPeriod}/reopen', [PeriodController::class, 'requestReopen'])->whereNumber('period')->whereNumber('unitPeriod')->name('periods.reopen');
    Route::post('/periods/{period}/requests/{authorization}/decide', [PeriodController::class, 'decide'])->whereNumber('period')->whereNumber('authorization')->name('periods.decide');
    Route::post('/periods/{period}/units/{unitPeriod}/select', [PeriodController::class, 'select'])->whereNumber('period')->whereNumber('unitPeriod')->name('periods.select');

    Route::get('/academic', [AcademicController::class, 'index'])->name('academic.index');
    Route::get('/academic/{unitPeriod}', [AcademicController::class, 'show'])->whereNumber('unitPeriod')->name('academic.show');
    Route::post('/academic/{unitPeriod}/master/{kind}', [AcademicController::class, 'store'])->whereNumber('unitPeriod')->name('academic.store');
    Route::post('/academic/{unitPeriod}/import', [AcademicController::class, 'preview'])->whereNumber('unitPeriod')->name('academic.preview');
    Route::get('/academic/{unitPeriod}/imports/{batch}', [AcademicController::class, 'batch'])->whereNumber('unitPeriod')->whereNumber('batch')->name('academic.batch');
    Route::post('/academic/{unitPeriod}/imports/{batch}/commit', [AcademicController::class, 'commit'])->whereNumber('unitPeriod')->whereNumber('batch')->name('academic.commit');

    Route::post('/academic/{unitPeriod}/imports/{batch}/discard', [AcademicController::class, 'discard'])->whereNumber('unitPeriod')->whereNumber('batch')->name('academic.discard');
    Route::post('/academic/{unitPeriod}/students/{record}/correct-status', [AcademicController::class, 'correct'])->whereNumber('unitPeriod')->whereNumber('record')->name('academic.correct');

    Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
    Route::post('/planning/{unitPeriod}/catalog', [PlanningController::class, 'catalog'])->whereNumber('unitPeriod')->name('planning.catalog');
    Route::get('/planning/{unitPeriod}', [PlanningController::class, 'show'])->whereNumber('unitPeriod')->name('planning.show');
    Route::get('/planning/{unitPeriod}/preview/{version?}', [PlanningController::class, 'preview'])->whereNumber('unitPeriod')->whereNumber('version')->name('planning.preview');
    Route::post('/planning/{unitPeriod}/draft', [PlanningController::class, 'create'])->whereNumber('unitPeriod')->name('planning.create');
    Route::post('/planning/{unitPeriod}/versions/{version}/narrative', [PlanningController::class, 'narrative'])->whereNumber('unitPeriod')->whereNumber('version')->name('planning.narrative');
    Route::get('/planning/{unitPeriod}/programs/{program?}', [PlanningController::class, 'program'])->whereNumber('unitPeriod')->whereNumber('program')->name('planning.program');
    Route::post('/planning/{unitPeriod}/versions/{version}/programs/{program?}', [PlanningController::class, 'save'])->whereNumber('unitPeriod')->whereNumber('version')->whereNumber('program')->name('planning.save');
    Route::post('/planning/{unitPeriod}/versions/{version}/programs/{program}/remove', [PlanningController::class, 'remove'])->whereNumber('unitPeriod')->whereNumber('version')->whereNumber('program')->name('planning.remove');

    Route::get('/review', [ProposalReviewController::class, 'index'])->name('review.index');
    Route::post('/review/configure/{root}/{unitPeriod}', [ProposalReviewController::class, 'configure'])->whereNumber('root')->whereNumber('unitPeriod')->name('review.configure');
    Route::get('/review/{unitPeriod}/{version}', [ProposalReviewController::class, 'show'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.show');
    Route::post('/review/{unitPeriod}/{version}/submit', [ProposalReviewController::class, 'submit'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.submit');
    Route::post('/review/{unitPeriod}/{version}/decision', [ProposalReviewController::class, 'review'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.decision');
    Route::post('/review/{unitPeriod}/{version}/revise', [ProposalReviewController::class, 'revise'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.revise');
    Route::post('/review/notifications/{notification}/open', [ProposalReviewController::class, 'notification'])->whereNumber('notification')->name('review.notification');
    Route::post('/review/{unitPeriod}/{version}/artifacts', [ProposalReviewController::class, 'prepare'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.prepare');
    Route::get('/review/{unitPeriod}/{version}/artifacts/{format}', [ProposalReviewController::class, 'download'])->whereNumber('unitPeriod')->whereNumber('version')->whereIn('format', ['docx', 'pdf'])->name('review.download');
    Route::post('/review/{unitPeriod}/{version}/addendum', [ProposalReviewController::class, 'requestAddendum'])->whereNumber('unitPeriod')->whereNumber('version')->name('review.addendum.request');
    Route::post('/review/{unitPeriod}/{version}/addendum/{authorization}', [ProposalReviewController::class, 'decideAddendum'])->whereNumber('unitPeriod')->whereNumber('version')->whereNumber('authorization')->name('review.addendum.decide');

    Route::get('/execution', [ProgramExecutionController::class, 'index'])->name('execution.index');
    Route::get('/execution/{unitPeriod}', [ProgramExecutionController::class, 'show'])->whereNumber('unitPeriod')->name('execution.show');
    Route::get('/execution/{unitPeriod}/{program}', [ProgramExecutionController::class, 'detail'])->whereNumber('unitPeriod')->whereNumber('program')->name('execution.detail');
    Route::post('/execution/{unitPeriod}/{program}', [ProgramExecutionController::class, 'record'])->whereNumber('unitPeriod')->whereNumber('program')->name('execution.record');
    Route::post('/execution/{unitPeriod}/{program}/changes', [ProgramExecutionController::class, 'requestChange'])->whereNumber('unitPeriod')->whereNumber('program')->name('execution.change.request');
    Route::post('/execution/{unitPeriod}/{program}/changes/{authorization}', [ProgramExecutionController::class, 'decideChange'])->whereNumber('unitPeriod')->whereNumber('program')->whereNumber('authorization')->name('execution.change.decide');
});
