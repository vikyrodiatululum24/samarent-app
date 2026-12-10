<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\MekanikController;
use App\Http\Controllers\PraPengajuanController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicBastkController;
use App\Http\Controllers\PublicPraPengajuanController;
use App\Http\Controllers\PublicReimbursementController;
use App\Http\Controllers\ReimbursementPdfController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();

    if ($user) {
        if ($user->role === 'admin') {
            return redirect('/admin');
        } else if ($user->role === 'user') {
            return redirect('/user');
        } else if ($user->role === 'finance') {
            return redirect('/finance');
        } else if ($user->role === 'manager') {
            return redirect('/manager');
        } else if ($user->role === 'asuransi') {
            return redirect('/asuransi');
        } else if ($user->role === 'admin_driver') {
            return redirect('/absensi');
        } else if ($user->role === 'admin_jual') {
            return redirect('/penjualan');
        } else if ($user->role === 'president') {
            return redirect('/president');
        } else if ($user->role === 'mekanik') {
            return redirect('/mekanik/create');
        } else {
            abort(403, 'Unauthorized action.');
        }
    }
    return redirect('/login');
})->name('dashboard');

Route::get('/holiday-dates', [HolidayController::class, 'index'])->name('holiday-dates');

// Public Reimbursement Routes (No Authentication Required)
Route::prefix('public')->name('reimbursement.')->group(function () {
    Route::get('/reimbursement/create', [PublicReimbursementController::class, 'create'])->name('create');
    Route::post('/reimbursement/store', [PublicReimbursementController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::get('/reimbursement/success', [PublicReimbursementController::class, 'success'])->name('success');
    });

Route::prefix('public/bastk')->name('bastk.')->group(function () {
    Route::get('/create', [PublicBastkController::class, 'create'])
        ->middleware('publicform:create')
        ->name('create');
    Route::get('/success', [PublicBastkController::class, 'success'])
        ->middleware('publicform:create')
        ->name('success');
    Route::get('/search/users', [PublicBastkController::class, 'searchUsers'])
        ->middleware('publicform:search')
        ->name('search-users');
    Route::get('/search/units', [PublicBastkController::class, 'searchUnits'])
        ->middleware('publicform:search')
        ->name('search-units');
    Route::post('/store', [PublicBastkController::class, 'store'])
        ->middleware('publicform:store')
        ->name('store');
});

Route::prefix('public')->name('public.')->group(function () {
    Route::get('/pra-pengajuan/create', [PublicPraPengajuanController::class, 'create'])->name('pra-pengajuan.create');
    Route::post('/pra-pengajuan/store', [PublicPraPengajuanController::class, 'store'])->middleware('throttle:10,1')->name('pra-pengajuan.store');
    Route::get('/pra-pengajuan/success', [PublicPraPengajuanController::class, 'success'])->name('pra-pengajuan.success');

    // Route::get('/mekanik-upload/create', [MekanikController::class, 'create'])->name('mekanik-upload.create');
    // Route::get('/mekanik-upload/{id}/pengajuan', [MekanikController::class, 'fetchPengajuan'])->name('mekanik-upload.pengajuan');
    // Route::post('/mekanik-upload/store', [MekanikController::class, 'store'])->middleware('throttle:10,1')->name('mekanik-upload.store');
    // Route::post('/mekanik-upload/{id}/update', [MekanikController::class, 'update'])->middleware('throttle:10,1')->name('mekanik-upload.update');
});

Route::prefix('mekanik')->name('mekanik.')->middleware('auth')->group(function () {
    Route::get('/create', [MekanikController::class, 'create'])->name('create');
    Route::get('/{id}/pengajuan', [MekanikController::class, 'fetchPengajuan'])->name('pengajuan');
    Route::post('/store', [MekanikController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::post('/{id}/update', [MekanikController::class, 'update'])->middleware('throttle:10,1')->name('update');
});


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('absensi')->name('absensi.')->middleware('auth')->group(function () {
    Route::get('/sendNotification', [AbsensiController::class, 'sendNotificationByAdmin'])->name('sendNotificationByAdmin');
});

Route::middleware('auth')->group(function () {
    Route::get('/pengajuan/{id}/print-spk', [PrintController::class, 'printSpk'])->name('print.spk');
    Route::get('/pengajuan/{id}/preview', [PrintController::class, 'preview'])->name('preview');
    Route::get('/asuransi/{id}/print-asuransi', [PrintController::class, 'printAsuransi'])->name('print.asuransi');
    Route::get('/asuransi/{id}/preview', [PrintController::class, 'previewAsuransi'])->name('preview.asuransi');
    Route::get('/laporan-keuangan-service/export-pdf', [PrintController::class, 'keuanganPdf'])->name('laporan-keuangan-service.export-pdf');
    Route::get('/laporan-jualunit/{id}', [PrintController::class, 'jualunit'])->name('laporan-jualunit');
    Route::get('/laporan/absensi/{driver_id}', [PrintController::class, 'absensi'])->name('laporan-absensi');
    Route::get('/preview/absensi/{driver_id}', [PrintController::class, 'previewAbsensi'])->name('preview-laporan-absensi');
    Route::get('/export/absensi/{driver_id}/excel', [PrintController::class, 'exportAbsensiExcel'])->name('export-absensi-excel');
    Route::get('/preview/overtime/{driver_id}', [PrintController::class, 'previewOvertimePdf'])->name('preview-laporan-overtime');
    Route::get('/laporan/overtime/{driver_id}', [PrintController::class, 'previewOvertimePdf'])->name('laporan-overtime');
    Route::get('/export/overtime/{driver_id}/excel', [PrintController::class, 'exportOvertimeExcel'])->name('export-overtime-excel');
    Route::get('/form-tugas/{id}/preview', [PrintController::class, 'previewFormTugas'])->name('preview.form-tugas');
    Route::get('/form-tugas/{id}/print', [PrintController::class, 'printFormTugas'])->name('print.form-tugas');
    Route::get('manager/reimbursement/print-pdf', [ReimbursementPdfController::class, 'managerPrintReimbursement'])->name('manager.reimbursement.print-pdf');
    Route::get('/reimbursement/print-pdf', [ReimbursementPdfController::class, 'print'])->name('reimbursement.print-pdf');
    Route::get('/reimbursement/export-excel', [ReimbursementPdfController::class, 'exportExcel'])->name('reimbursement.export-excel');
    Route::get('print-form-driver', [PrintController::class, 'printFormDriver'])->name('filament.driver.print-form-driver');
    Route::get('download-driver-sample', function () {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\DriversTemplateExport, 'sample_driver_import.xlsx');
    })->name('filament.driver.download-sample');
    Route::get('/reimbursement/monitoring-reimbursement-print-pdf', [ReimbursementPdfController::class, 'MonitoringReimbursementPrint'])->name('reimbursement.monitoring-print-pdf');
    Route::get('/reimbursement/monitoring-reimbursement-export-excel', [ReimbursementPdfController::class, 'MonitoringReimbursementExportExcel'])->name('reimbursement.monitoring-export-excel');
    Route::get('/print-bastk/{id}', [PrintController::class, 'printBastk'])->name('print.bastk');

    // Route for printing Pra Pengajuan from Filament View Page
    Route::get('ajukan-pra-pengajuan/{id}', [PraPengajuanController::class, 'ajukanPraPengajuan'])->name('ajukan-pra-pengajuan');
    Route::get('ajukan-multiple-pra-pengajuan', [PraPengajuanController::class, 'ajukanMultiplePraPengajuan'])->name('ajukan-multiple-pra-pengajuan');
});

Route::get('driver/reimbursement/print-pdf', [ReimbursementPdfController::class, 'driverReimbursementPrint'])->name('driver.reimbursement.print-pdf');

require __DIR__ . '/auth.php';
