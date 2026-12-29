<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicationDocumentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterApplicantController;
use App\Http\Controllers\CampusController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProgrammeController;
use App\Http\Controllers\StatementController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/apply/register', [RegisterApplicantController::class, 'create'])->name('applicant.register');
    Route::post('/apply/register', [RegisterApplicantController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('applicant.register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware(EnsureRole::class.':admin')
        ->prefix('admin')
        ->group(function () {
            Route::get('/campuses', [CampusController::class, 'index'])->name('campuses.index');
            Route::post('/campuses', [CampusController::class, 'store'])->name('campuses.store');

            Route::get('/programmes', [ProgrammeController::class, 'index'])->name('programmes.index');
            Route::post('/programmes', [ProgrammeController::class, 'store'])->name('programmes.store');
        });

    Route::middleware(EnsureRole::class.':accountant,admin')
        ->prefix('fees')
        ->name('fees.')
        ->group(function () {
            Route::get('/structures', [FeeStructureController::class, 'index'])->name('structures.index');
            Route::get('/structures/create', [FeeStructureController::class, 'create'])->name('structures.create');
            Route::post('/structures', [FeeStructureController::class, 'store'])->name('structures.store');
            Route::get('/structures/{feeStructure}', [FeeStructureController::class, 'show'])->name('structures.show');
            Route::post('/structures/{feeStructure}/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');

            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');

            Route::get('/students/{student}', [StatementController::class, 'show'])->name('statements.show');
        });

    Route::middleware(EnsureRole::class.':applicant')
        ->prefix('apply')
        ->name('applications.')
        ->group(function () {
            Route::get('/', [ApplicationController::class, 'show'])->name('show');
            Route::post('/', [ApplicationController::class, 'store'])->name('store');
            Route::put('/', [ApplicationController::class, 'update'])->name('update');
            Route::post('/submit', [ApplicationController::class, 'submit'])->name('submit');
            Route::post('/documents', [ApplicationDocumentController::class, 'store'])->name('documents.store');
            Route::delete('/documents/{document}', [ApplicationDocumentController::class, 'destroy'])->name('documents.destroy');
        });

    // Open to anyone with an application, because the applicant becomes a student once admitted.
    Route::get('/apply/letter', [ApplicationController::class, 'letter'])->name('applications.letter');
    Route::get('/application-documents/{document}', [ApplicationDocumentController::class, 'download'])->name('applications.documents.download');

    Route::middleware(EnsureRole::class.':admissions_officer,admin')
        ->prefix('admissions')
        ->name('admissions.')
        ->group(function () {
            Route::get('/applications', [AdmissionController::class, 'index'])->name('index');
            Route::get('/applications/{application}', [AdmissionController::class, 'show'])->name('show');
            Route::post('/applications/{application}/fee', [AdmissionController::class, 'recordFee'])->name('fee');
            Route::post('/applications/{application}/shortlist', [AdmissionController::class, 'shortlist'])->name('shortlist');
            Route::post('/applications/{application}/accept', [AdmissionController::class, 'accept'])->name('accept');
            Route::post('/applications/{application}/reject', [AdmissionController::class, 'reject'])->name('reject');
            Route::post('/applications/{application}/convert', [AdmissionController::class, 'convert'])->name('convert');
            Route::get('/applications/{application}/letter', [AdmissionController::class, 'letter'])->name('letter');
        });

    Route::get('/my/fees', [StatementController::class, 'mine'])
        ->middleware(EnsureRole::class.':student')
        ->name('fees.mine');
});
