<?php

use App\Http\Controllers\AnalyticsReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\MedcytoController;
use App\Http\Controllers\NurseController;
use App\Http\Controllers\PatientReportController;
use App\Http\Controllers\PharmacistController;
use App\Http\Controllers\RegimenController;
use App\Models\Medcyto;
use App\Models\OncDayRecord;
use App\Models\OrderHeader;
use App\Models\RegimenHeader;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redirect root to home or login
Route::get('/', function () {
    return Auth::check() ? redirect()->route('home') : redirect()->route('login');
});

// Guest / Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Central Hub / Home (shows only sections permitted for the current user's role)
    Route::get('/home', function () {
        $today = today();
        $stats = [
            // ข้อมูลเฉพาะวันปัจจุบัน (Today)
            'today_orders_total'     => OrderHeader::whereDate('or_date', $today)->count(),
            'today_orders_pending'   => OrderHeader::whereDate('or_date', $today)->where('or_confirm', 0)->count(),
            'today_orders_confirmed' => OrderHeader::whereDate('or_date', $today)->where('or_confirm', 1)->count(),
            'today_doses'            => OncDayRecord::whereDate('or_daterec', $today)->count(),
            'today_delivered'        => OncDayRecord::whereDate('or_daterec', $today)->where('or_send', 1)->count(),

            // ข้อมูลสะสมทั้งหมด (All-time)
            'orders_total'           => OrderHeader::count(),
            'orders_pending'         => OrderHeader::where('or_confirm', 0)->count(),
            'orders_confirmed'       => OrderHeader::where('or_confirm', 1)->count(),
            'all_doses'              => OncDayRecord::count(),
            'all_delivered'          => OncDayRecord::where('or_send', 1)->count(),
            'regimens_count'         => RegimenHeader::where('rh_used', 1)->count(),
            'meds_count'             => Medcyto::count(),
            'users_count'            => User::count(),
        ];
        return view('home', compact('stats'));
    })->name('home');

    // 1. SUPERADMIN ONLY: User Management (onc_users)
    Route::middleware('role:superadmin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [AuthController::class, 'usersIndex'])->name('index');
        Route::post('/', [AuthController::class, 'storeUser'])->name('store');
        Route::delete('/{id}', [AuthController::class, 'destroyUser'])->name('destroy');
    });

    // 2. DOCTOR SYSTEM (Accessible by superadmin, admin, doctor)
    Route::middleware('role:superadmin,admin,doctor')->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/', [DoctorController::class, 'index'])->name('index');
        Route::get('/create', [DoctorController::class, 'create'])->name('create');
        Route::get('/patient-history', [DoctorController::class, 'patientHistory'])->name('patient-history');
        Route::post('/store', [DoctorController::class, 'store'])->name('store');
        Route::get('/order/{orId}', [DoctorController::class, 'show'])->name('show');
        Route::get('/order/{orId}/print', [DoctorController::class, 'printOrder'])->name('print');
        Route::post('/order/{orId}/cancel', [DoctorController::class, 'cancel'])->name('cancel');
    });

    // 3. PHARMACIST SYSTEM (Accessible by superadmin, admin, pharmacist)
    Route::middleware('role:superadmin,admin,pharmacist')->prefix('pharmacist')->name('pharmacist.')->group(function () {
        Route::get('/', [PharmacistController::class, 'index'])->name('index');
        Route::get('/poll', [PharmacistController::class, 'poll'])->name('poll');
        Route::get('/stickers', [PharmacistController::class, 'dailyStickers'])->name('stickers');
        Route::get('/dispatch', [PharmacistController::class, 'dispatchIndex'])->name('dispatch.index');
        Route::post('/dispatch', [PharmacistController::class, 'dispatchStore'])->name('dispatch.store');
        Route::get('/dispatch/{batchNo}/print', [PharmacistController::class, 'dispatchPrint'])->name('dispatch.print');
        Route::get('/order/{orId}', [PharmacistController::class, 'show'])->name('show');
        Route::get('/order/{orId}/edit', [PharmacistController::class, 'edit'])->name('edit');
        Route::put('/order/{orId}', [PharmacistController::class, 'update'])->name('update');
        Route::post('/order/{orId}/cancel', [PharmacistController::class, 'cancel'])->name('cancel');
        Route::post('/order/{orId}/map-fund', [PharmacistController::class, 'mapFundCodes'])->name('map-fund');
        Route::post('/order/{orId}/sequence', [PharmacistController::class, 'updateSequence'])->name('sequence');
        Route::post('/order/{orId}/confirm', [PharmacistController::class, 'confirm'])->name('confirm');
        Route::post('/order/{orId}/day-status', [PharmacistController::class, 'updateDayStatus'])->name('day-status');
        Route::get('/order/{orId}/print/order-sheet', [PharmacistController::class, 'printOrder'])->name('print.order');
        Route::get('/order/{orId}/print/working-formula', [PharmacistController::class, 'workingFormula'])->name('print.working-formula');
        Route::get('/order/{orId}/print/labels', [PharmacistController::class, 'medicationLabels'])->name('print.labels');
    });

    // 4. NURSE SYSTEM (Accessible by superadmin, admin, nurse)
    Route::middleware('role:superadmin,admin,nurse')->prefix('nurse')->name('nurse.')->group(function () {
        Route::get('/', [NurseController::class, 'index'])->name('index');
        Route::post('/acknowledge', [NurseController::class, 'acknowledge'])->name('acknowledge');
    });

    // 4.5 PATIENT PROFILE & TREATMENT REPORTS (Accessible by superadmin, admin, doctor, pharmacist)
    Route::middleware('role:superadmin,admin,doctor,pharmacist')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/patients', [PatientReportController::class, 'index'])->name('patients.index');
        Route::get('/patients/{hn}/profile', [PatientReportController::class, 'profile'])->name('patients.profile');
        Route::get('/orders/{orId}/visit-report', [PatientReportController::class, 'visitReport'])->name('visit');
    });

    // 5. REGIMEN MASTER DATA (Accessible by superadmin and admin ONLY)
    Route::middleware('role:superadmin,admin')->prefix('regimens')->name('regimens.')->group(function () {
        Route::get('/', [RegimenController::class, 'index'])->name('index');
        Route::post('/', [RegimenController::class, 'store'])->name('store');
        Route::post('/{rhId}/sequence', [RegimenController::class, 'updateSequence'])->name('sequence');
        Route::post('/{rhId}/supportive', [RegimenController::class, 'updateSupportive'])->name('supportive');
        Route::delete('/{rhId}', [RegimenController::class, 'destroy'])->name('destroy');
    });

    // 6. MEDCYTO MASTER DATA (Accessible by superadmin and admin ONLY)
    Route::middleware('role:superadmin,admin')->prefix('medcyto')->name('medcyto.')->group(function () {
        Route::get('/', [MedcytoController::class, 'index'])->name('index');
        Route::post('/', [MedcytoController::class, 'store'])->name('store');
        Route::put('/{dgCode}', [MedcytoController::class, 'update'])->name('update');
        Route::delete('/{dgCode}', [MedcytoController::class, 'destroy'])->name('destroy');
    });

    // 7. EXECUTIVE ANALYTICS & KPI REPORTS (Accessible by superadmin and admin ONLY initially)
    Route::middleware('role:superadmin,admin')->prefix('reports/analytics')->name('reports.analytics.')->group(function () {
        Route::get('/', [AnalyticsReportController::class, 'index'])->name('index');
        Route::get('/print/{section}', [AnalyticsReportController::class, 'printPreview'])->name('print');
        Route::get('/export', [AnalyticsReportController::class, 'exportCsv'])->name('export');
    });
});
