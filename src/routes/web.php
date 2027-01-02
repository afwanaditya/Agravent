<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DatabaseHealthController;
use App\Http\Controllers\EvaluationValidationController;
use App\Http\Controllers\EventCategoryController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventEvaluationController;
use App\Http\Controllers\EventPromotionController;
use App\Http\Controllers\EventSearchController;
use App\Http\Controllers\EventStatusController;
use App\Http\Controllers\GuideReaderController;
use App\Http\Controllers\ImpactReportController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PermitApplicationController;
use App\Http\Controllers\PermitDecisionController;
use App\Http\Controllers\PermitDocumentController;
use App\Http\Controllers\PermitVerificationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserGuideController;
use App\Models\BackupArchive;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/event', EventSearchController::class)->name('portal.search');
Route::controller(PortalController::class)->group(function () {
    Route::get('/', 'index')->name('beranda');
    Route::get('/event/{event}', 'show')->where(['event' => '[0-9]{1,9}'])->name('portal.event');
});

Route::controller(GuideReaderController::class)->where(['panduan' => '[0-9]{1,9}'])->group(function () {
    Route::get('/panduan', 'publicIndex')->name('portal.panduan.index');
    Route::get('/panduan/{panduan}', 'publicShow')->name('portal.panduan.show');

    Route::middleware(['auth.session', 'active', 'can:view,panduan'])->group(function () {
        Route::get('/panduan/{panduan}/berkas', 'file')->name('panduan.file');
        Route::get('/panduan/{panduan}/unduh', 'download')->name('panduan.download');
    });
});

// Dipanggil monitoring setiap menit, jadi tanpa sesi agar tidak menumpuk berkas sesi.
Route::get('/health/db', DatabaseHealthController::class)->withoutMiddleware('web')->name('health.db');

// Contoh komponen desain versi 2, hanya untuk pengecekan di komputer pengembang.
if (app()->environment('local')) {
    Route::view('/_komponen', 'komponen')->name('komponen');
}

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/dashboard', fn (Request $request) => redirect()->route($request->user()->dashboardRoute()))
        ->name('dashboard');

    Route::get('/ubah-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ubah-password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::controller(GuideReaderController::class)->prefix('panduan-saya')->name('panduan.')->where(['panduan' => '[0-9]{1,9}'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{panduan}', 'show')->can('view', 'panduan')->name('show');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'dashboard.admin')->name('dashboard');

        Route::controller(UserController::class)->prefix('akun')->name('akun.')->where(['user' => '[0-9]{1,9}'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::patch('/{user}/aktifkan', 'activate')->name('activate');
            Route::patch('/{user}/nonaktifkan', 'deactivate')->name('deactivate');
            Route::put('/{user}/password', 'resetPassword')->name('reset-password');
        });

        Route::controller(AuditLogController::class)->prefix('log-audit')->name('log.')->where(['log' => '[0-9]{1,18}'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{log}', 'show')->name('show');
        });

        Route::controller(BackupController::class)->prefix('backup')->name('backup.')->where(['arsip' => BackupArchive::NAME_PATTERN])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{arsip}/unduh', 'download')->name('download');
            Route::post('/{arsip}/simulasi-restore', 'restore')->name('restore');
        });

        Route::controller(UserGuideController::class)->prefix('panduan')->name('panduan.')->where(['panduan' => '[0-9]{1,9}'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{panduan}/edit', 'edit')->name('edit');
            Route::put('/{panduan}', 'update')->name('update');
            Route::delete('/{panduan}', 'destroy')->name('destroy');
        });
    });

    Route::middleware('role:kepala_dinas')->prefix('kepala-dinas')->name('kepala_dinas.')->group(function () {
        Route::view('/dashboard', 'dashboard.kepala-dinas')->name('dashboard');
    });

    Route::middleware('role:staf_dinas')->prefix('staf-dinas')->name('staf_dinas.')->group(function () {
        Route::view('/dashboard', 'dashboard.staf-dinas')->name('dashboard');

        $masterData = [
            'kategori' => EventCategoryController::class,
            'lokasi' => LocationController::class,
            'penyelenggara' => OrganizerController::class,
        ];

        foreach ($masterData as $name => $controller) {
            Route::controller($controller)->prefix($name)->name("{$name}.")->where([$name => '[0-9]{1,9}'])->group(function () use ($name) {
                Route::get('/', 'index')->name('index');
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get("/{{$name}}/edit", 'edit')->name('edit');
                Route::put("/{{$name}}", 'update')->name('update');
                Route::patch("/{{$name}}/aktifkan", 'activate')->name('activate');
                Route::patch("/{{$name}}/nonaktifkan", 'deactivate')->name('deactivate');
                Route::delete("/{{$name}}", 'destroy')->name('destroy');
            });
        }
    });

    Route::middleware('role:penyelenggara')->prefix('penyelenggara')->name('penyelenggara.')->group(function () {
        Route::view('/dashboard', 'dashboard.penyelenggara')->name('dashboard');
    });

    Route::middleware('role:staf_dinas,penyelenggara')->controller(EventController::class)
        ->prefix('kelola-event')->name('event.')->where(['event' => '[0-9]{1,9}'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{event}/edit', 'edit')->can('update', 'event')->name('edit');
            Route::put('/{event}', 'update')->can('update', 'event')->name('update');
        });

    Route::prefix('kelola-event/{event}')->name('event.')->where(['event' => '[0-9]{1,9}'])->group(function () {
        Route::get('/', [EventController::class, 'show'])
            ->middleware('role:staf_dinas,kepala_dinas,penyelenggara')->can('view', 'event')->name('show');
        Route::patch('/status', [EventStatusController::class, 'update'])
            ->middleware('role:staf_dinas')->can('changeStatus', 'event')->name('status.update');
        Route::patch('/ajukan-ulang', [EventStatusController::class, 'resubmit'])
            ->middleware('role:penyelenggara')->can('resubmit', 'event')->name('resubmit');
    });

    Route::middleware('role:staf_dinas')->controller(EventPromotionController::class)->name('promosi.')->group(function () {
        Route::get('/promosi-event', 'index')->name('index');
        Route::get('/kelola-event/{event}/promosi', 'edit')->where(['event' => '[0-9]{1,9}'])->name('edit');
        Route::put('/kelola-event/{event}/promosi', 'update')->where(['event' => '[0-9]{1,9}'])->name('update');
    });

    Route::middleware('role:staf_dinas,penyelenggara')->controller(EventEvaluationController::class)
        ->name('evaluasi.')->where(['event' => '[0-9]{1,9}'])->group(function () {
            Route::get('/evaluasi-event', 'index')->name('index');
            Route::get('/kelola-event/{event}/evaluasi', 'show')->can('viewEvaluation', 'event')->name('show');
            Route::get('/kelola-event/{event}/evaluasi/edit', 'edit')->can('fillEvaluation', 'event')->name('edit');
            Route::put('/kelola-event/{event}/evaluasi', 'update')->can('fillEvaluation', 'event')->name('update');
        });

    Route::middleware('role:staf_dinas')->controller(EvaluationValidationController::class)
        ->name('validasi.')->where(['event' => '[0-9]{1,9}'])->group(function () {
            Route::get('/validasi-evaluasi', 'index')->name('index');
            Route::put('/kelola-event/{event}/evaluasi/validasi', 'update')->can('validateEvaluation', 'event')->name('update');
        });

    Route::middleware('role:staf_dinas,kepala_dinas')->controller(ImpactReportController::class)
        ->prefix('laporan-dampak')->name('laporan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/pdf', 'pdf')->name('pdf');
            Route::get('/csv', 'csv')->name('csv');
        });

    Route::get('/kalender', CalendarController::class)->middleware('role:staf_dinas,kepala_dinas')->name('kalender.index');

    Route::prefix('pengajuan-izin')->name('izin.')->where(['izin' => '[0-9]{1,9}'])->group(function () {
        Route::middleware('role:penyelenggara')->controller(PermitApplicationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{izin}/perbaikan', 'resubmit')->can('resubmit', 'izin')->name('resubmit');
        });

        Route::get('/{izin}', [PermitApplicationController::class, 'show'])
            ->middleware('role:staf_dinas,kepala_dinas,penyelenggara')->can('view', 'izin')->name('show');
        Route::put('/{izin}/verifikasi', [PermitVerificationController::class, 'update'])
            ->middleware('role:staf_dinas')->can('verify', 'izin')->name('verify');
        Route::put('/{izin}/keputusan', [PermitDecisionController::class, 'update'])
            ->middleware('role:kepala_dinas')->can('decide', 'izin')->name('decide');
    });

    Route::get('/verifikasi-izin', [PermitVerificationController::class, 'index'])
        ->middleware('role:staf_dinas')->name('verifikasi.index');

    Route::get('/persetujuan-izin', [PermitDecisionController::class, 'index'])
        ->middleware('role:kepala_dinas')->name('persetujuan.index');

    Route::middleware('role:'.implode(',', Notification::ROLES))->controller(NotificationController::class)
        ->prefix('notifikasi')->name('notifikasi.')->where(['notifikasi' => '[0-9]{1,9}'])->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/baca-semua', 'markAllAsRead')->name('read-all');
            Route::patch('/{notifikasi}/buka', 'open')->name('open');
        });

    Route::middleware('role:staf_dinas,kepala_dinas,penyelenggara')->controller(PermitDocumentController::class)
        ->prefix('dokumen-izin/{dokumen}')->name('dokumen.')->where(['dokumen' => '[0-9]{1,9}'])->group(function () {
            Route::get('/', 'show')->name('show');
            Route::get('/unduh', 'download')->name('download');
        });

    Route::middleware('role:masyarakat')->prefix('masyarakat')->name('masyarakat.')->group(function () {
        Route::view('/dashboard', 'dashboard.masyarakat')->name('dashboard');
    });
});
