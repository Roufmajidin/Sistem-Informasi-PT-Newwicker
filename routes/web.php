<?php
use App\Http\Controllers\PengajuanController;

use App\Http\Controllers\AbsenController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\SmController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PameranContrller;
use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PoController;
use App\Http\Controllers\QcController;
use App\Http\Controllers\CadController;
use App\Http\Controllers\BomController;
use App\Http\Controllers\EmployeeLoanController;
use App\Http\Controllers\SpkController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ProduksiMnController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NewPengajuanController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\CogController;
use App\Http\Controllers\ITController;
use App\Http\Controllers\MonitoringInvoiceController;
use App\Http\Controllers\UpahController;
use App\Http\Controllers\SubkonController;
use Illuminate\Http\Request;
use Pusher\Pusher;
use App\Http\Controllers\SofianController;
use App\Http\Controllers\EdController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LobController;
use App\Services\MikrotikService;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\RndController;
use App\Http\Controllers\GoogleDriveAuthController;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\MomController;
use App\Http\Controllers\PengajuanHargaController;
use App\Http\Controllers\PengajuanHargaNotificationController;
use App\Http\Controllers\InventorSignatureController;
use App\Http\Controllers\SpkQrLabelController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\IncomingWarehouseController;
use App\Http\Controllers\ArController2026;
use App\Http\Controllers\TomoController;
use App\Http\Controllers\ProgressReportController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\UpahActiveController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\KreditorController;
use App\Http\Controllers\PpsController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\PassCardController;
use App\Http\Controllers\KpiQuestionnaireFormController;


Route::prefix('produksi/packing')->group(function () {
    Route::get('/', [PackingController::class, 'index'])->name('produksi.packing');
    Route::post('/unlock', [PackingController::class, 'unlock'])->middleware('throttle:5,1')->name('produksi.packing.unlock');
    Route::post('/lock', [PackingController::class, 'lock'])->name('produksi.packing.lock');
    Route::get('/masters', [PackingController::class, 'masters'])->middleware('throttle:60,1')->name('produksi.packing.masters');
    Route::post('/worker', [PackingController::class, 'worker'])->middleware('throttle:15,1')->name('produksi.packing.worker');
    Route::get('/history', [PackingController::class, 'history'])->middleware('throttle:60,1')->name('produksi.packing.history');
    Route::post('/store', [PackingController::class, 'store'])->middleware('throttle:15,1')->name('produksi.packing.store');
});


Route::middleware('auth')->prefix('upah/active')->name('upah.active.')->group(function () {
    Route::get('/', [UpahActiveController::class, 'index'])->name('index');
    Route::post('/', [UpahActiveController::class, 'store'])->name('store');
    Route::put('/category/{category}', [UpahActiveController::class, 'update'])->name('update');
    Route::delete('/category/{category}', [UpahActiveController::class, 'destroy'])->name('destroy');
    Route::post('/category/{category}/sub', [UpahActiveController::class, 'storeSub'])->name('sub.store');
    Route::put('/sub/{sub}', [UpahActiveController::class, 'updateSub'])->name('sub.update');
    Route::delete('/sub/{sub}', [UpahActiveController::class, 'destroySub'])->name('sub.destroy');
    Route::get('/workers', [UpahActiveController::class, 'workers'])->name('workers.index');
    Route::post('/workers', [UpahActiveController::class, 'storeWorker'])->name('workers.store');
    Route::put('/workers/{worker}', [UpahActiveController::class, 'updateWorker'])->name('workers.update');
    Route::delete('/workers/{worker}', [UpahActiveController::class, 'destroyWorker'])->name('workers.destroy');
});


Route::middleware('auth')->prefix('signature')->name('signature.')->group(function () {
    Route::get('/', [SignatureController::class, 'index'])->name('index');
    Route::post('/', [SignatureController::class, 'store'])->name('store');
    Route::put('/{signature}', [SignatureController::class, 'update'])->name('update');
    Route::get('/{signature}/image', [SignatureController::class, 'image'])->name('image');
});

//
Route::middleware('auth')->group(function () {
    Route::post('progress-report/{progress_report}/publish', [ProgressReportController::class, 'publish'])->name('progress-report.publish');
    Route::get('progress-report/{progress_report}/pdf', [ProgressReportController::class, 'pdf'])->name('progress-report.pdf');
    Route::resource('progress-report', ProgressReportController::class)->parameters(['progress-report' => 'progress_report']);
});

Route::get('/produksi/tomo', [TomoController::class, 'index'])
    ->name('produksi.tomo');

Route::get('/produksi/tomo/points', [TomoController::class, 'points'])
    ->middleware('throttle:60,1')
    ->name('produksi.tomo.points');

Route::get('/produksi/tomo/submissions', [TomoController::class, 'submissions'])
    ->middleware('throttle:60,1')
    ->name('produksi.tomo.submissions.index');

Route::post('/produksi/tomo/submissions', [TomoController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('produksi.tomo.submissions.store');
Route::get('/produksi/subandi', [TomoController::class, 'index'])
    ->name('produksi.subandi');

Route::get('/produksi/subandi/points', [TomoController::class, 'points'])
    ->middleware('throttle:60,1')
    ->name('produksi.subandi.points');

Route::get('/produksi/subandi/submissions', [TomoController::class, 'submissions'])
    ->middleware('throttle:60,1')
    ->name('produksi.subandi.submissions.index');

Route::post('/produksi/subandi/submissions', [TomoController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('produksi.subandi.submissions.store');

Route::middleware(['auth'])
    ->prefix('warehouse/incoming')
    ->name('warehouse.incoming.')
    ->group(function () {
        Route::get('/', [
            IncomingWarehouseController::class,
            'index'
        ])->name('index');

        Route::get('/data', [
            IncomingWarehouseController::class,
            'data'
        ])->name('data');
    });


Route::get('/scan-spk', [ScanController::class, 'index'])
    ->name('scan-spk.index');

Route::post('/scan-spk/lookup', [ScanController::class, 'lookup'])
    ->name('scan-spk.lookup')
    ->middleware('throttle:120,1');
// ==========================================================
// MAGIC APPROVAL LINK - PUBLIC ENTRY POINT
// ==========================================================
// ==========================================
// QC PUSHER NOTIFICATION TEST
// ==========================================

Route::post('/qc/test-notification', [
    QcController::class,
    'testQcNotification'
])
    ->middleware('auth')
    ->name('qc.test.notification');

// ==========================================
// PUSHER BROADCASTING AUTH - QC NOTIFICATION
// ==========================================

// Registrasi endpoint /broadcasting/auth
Broadcast::routes([
    'middleware' => ['web', 'auth'],
]);
// ar

Route::prefix('ars2026')->name('ars2026.')->group(function () {
    Route::get('/', [ArController2026::class, 'index'])->name('index');
    Route::get('/data', [ArController2026::class, 'data'])->name('data');
    Route::post('/months', [ArController2026::class, 'storeMonth'])->name('months.store');
    Route::post('/', [ArController2026::class, 'store'])->name('store');
    Route::put('/{ar}', [ArController2026::class, 'update'])->name('update');
    Route::delete('/{ar}', [ArController2026::class, 'destroy'])->name('destroy');
});


// Muat channel authorization
require_once base_path('routes/channels.php');
Route::middleware('auth')->prefix('mom')->name('mom.')->group(function () {

    //
    Route::get('/', [MomController::class, 'index'])->name('index');
    Route::get('/list', [MomController::class, 'listing'])->name('list');
    Route::post('/autosave', [MomController::class, 'autosave'])->name('autosave');
    Route::post('/store', [MomController::class, 'store'])->name('store');
    Route::get('/{mom}/edit', [MomController::class, 'edit'])->name('edit');
    Route::get('/{mom}', [MomController::class, 'show'])->name('show');
    Route::delete('/{mom}', [MomController::class, 'destroy'])
        ->name('destroy');
    Route::get('/{mom}/download', [MomController::class, 'download'])->name('download');

});
Route::middleware('auth')->get('/mom/ping', function () {
    return response()->json([
        'success' => true,
        'status' => 'online',
        'message' => 'Laravel connected',
    ]);
})->name('mom.ping');
Route::get(
    '/qc/notifications',
    [QcController::class, 'qcNotifications']
)->name('qc.notifications');
Route::get('/spk/edit/{id}', [SpkController::class, 'index'])->name('spk.edit');
Route::get('/spk/scan-number', [SpkController::class, 'scanNoSpk'])->name('spk.scan-number');

Route::get('/qc/getPoDetail/{kategoriId}/{detailPo}/{poId}', [QcController::class, 'getDataApi']);
Route::get('/spk/magic/{token}', [
    SpkController::class,
    'showSpkMagicApproval'
])
    ->name('spk.magic.show');

// Memproses approval melalui Magic Link
Route::post('/spk/magic/{token}/approve', [
    SpkController::class,
    'approveSpkMagic'
])
    ->middleware('throttle:5,1')
    ->name('spk.magic.approve');
Route::middleware('auth')->prefix('google-drive')->group(function () {
    Route::get('/connect', [
        GoogleDriveAuthController::class,
        'connect',
    ])->name('google-drive.connect');

    Route::get('/callback', [
        GoogleDriveAuthController::class,
        'callback',
    ])->name('google-drive.callback');
});
// Route::get(
//     '/qc/getPoDetail/{kategoriId}/{detailPo}/{poId}',
//     [QcController::class, 'getDataApi']
// )->middleware('auth:sanctum');
Route::get('/approval/bypass_config/{token}', [
    SpkController::class,
    'magicApproval'
])->name('approval.magic');

// ==========================================================
// AUTH PROTECTION - ALL INTERNAL ROUTES
// ==========================================================
Broadcast::channel('sm', function ($user) {
    return $user->accessModules()
        ->where('name', 'Sourcing Monitoring')
        ->exists()
        || str_starts_with(
            strtolower(trim($user->email)),
            'factory@'
        );
});
Route::middleware('auth')->group(function () {
    Route::middleware('auth')->prefix('sm')->name('sm.')->group(function () {
        Route::get('/rekap-excel', [SmController::class, 'downloadRekap'])->name('rekap.excel');

        Route::get('/', [SmController::class, 'index'])->name('index');
        Route::post('/', [SmController::class, 'store'])->name('store');
        Route::put('/{issue}', [SmController::class, 'update'])->name('update');
        Route::post('/{issue}/release', [SmController::class, 'release'])->name('release');
        Route::put('/{issue}/director', [SmController::class, 'directorUpdate'])->name('director');
        Route::delete('/{issue}', [SmController::class, 'destroy'])->name('destroy');

        Route::get('/{issue}/messages', [SmController::class, 'messages'])->name('messages');
        Route::post('/{issue}/messages', [SmController::class, 'sendMessage'])->name('messages.store');
        Route::get('/{issue}/attachments/{message}', [SmController::class, 'downloadAttachment'])->name('attachments.download');
        Route::patch('/{issue}/comments', [\App\Http\Controllers\SmController::class, 'updateComments'])
            ->name('comments.update');

        // Writer saja yang dapat menutup issue (otorisasi diperiksa di Controller).
        Route::post('/{issue}/close', [\App\Http\Controllers\SmController::class, 'closeIssue'])
            ->name('close');
    });


    // ========================================
// PENGAJUAN HARGA
// ========================================
    Route::middleware('auth')
        ->prefix('pengajuan-harga')
        ->name('pengajuan-harga.')
        ->group(function () {
            Route::get('/directur/rekap-excel', [PengajuanHargaController::class, 'downloadDirecturRekap'])
                ->name('directur.rekap');
            Route::post('/monitor-close', [PengajuanHargaController::class, 'closeMonitorPengajuan'])
                ->name('monitor.close');


            Route::get('/monitor-pengajuan', [PengajuanHargaController::class, 'monitorPengajuan'])
                ->name('monitor');

            Route::get('/directur', [PengajuanHargaController::class, 'directurPages'])->name('directur');
            Route::patch('/directur/{pekerjaan}', [PengajuanHargaController::class, 'updateDirectur'])->name('directur.update');
            Route::post('/category', [PengajuanHargaController::class, 'storeKategori'])->name('category.store');

            Route::patch('/kategori/{id}', [
                PengajuanHargaController::class,
                'updateKategori'
            ])->name('kategori.update');

            Route::get('/', [
                PengajuanHargaController::class,
                'index'
            ])->name('index');

            Route::get('/search-article', [
                PengajuanHargaController::class,
                'searchArticle'
            ])->name('search-article');

            Route::get('/search-material', [
                PengajuanHargaController::class,
                'searchMaterial'
            ])->name('search-material');

            Route::post('/', [
                PengajuanHargaController::class,
                'store'
            ])->name('store');

            Route::post('/{pengajuan}/submit', [
                PengajuanHargaController::class,
                'submit'
            ])->name('submit');

            Route::post('/{pengajuan}/approve', [
                PengajuanHargaController::class,
                'approve'
            ])->name('approve');

            // Pengajuan harga pekerjaan
            Route::post('/save', [
                PengajuanHargaController::class,
                'savePekerjaan'
            ])->name('save');

            Route::delete('/delete', [
                PengajuanHargaController::class,
                'deletePekerjaan'
            ])->name('delete');
        });
    Route::patch('/pengajuan-harga/pekerjaan/{pekerjaan}/close', [\App\Http\Controllers\PengajuanHargaController::class, 'closePekerjaan'])->name('pengajuan-harga.pekerjaan.close');
    Route::patch('/pengajuan-harga/pekerjaan/{pekerjaan}/ppic-history', [\App\Http\Controllers\PengajuanHargaController::class, 'modifyPpicHistory'])->name('pengajuan-harga.ppic-history');

    Route::middleware('auth')->prefix('pengajuan-harga/notifications')->name('pengajuan-harga.notifications.')->group(function () {
        Route::get('/', [PengajuanHargaNotificationController::class, 'index'])->name('index');
        Route::get('/{id}/open', [PengajuanHargaNotificationController::class, 'open'])->whereNumber('id')->name('open');
    });



    // ==========================================================
// MAGIC APPROVAL SPK - AUTH
// ==========================================================

    // Mengambil daftar approver SPK
    Route::get('/spk/{spk}/magic-approvers', [
        SpkController::class,
        'getSpkMagicApprovers'
    ])
        ->whereNumber('spk')
        ->name('spk.magic.approvers');

    // Generate Magic Link SPK
    Route::post('/spk/{spk}/magic-link', [
        SpkController::class,
        'generateSpkMagicLink'
    ])
        ->whereNumber('spk')
        ->middleware('throttle:10,1')
        ->name('spk.magic.generate');
    // mikrotik
    Route::get('/network', [NetworkController::class, 'index'])
        ->name('network.index');
    Route::get('/network/wifi-users', [NetworkController::class, 'wifiUsers'])
        ->name('network.wifi-users');
    Route::get('/network/realtime', [NetworkController::class, 'realtime'])
        ->name('network.realtime');
    Route::get('/network/debug-wifi', [NetworkController::class, 'debugWifi'])
        ->name('network.debug-wifi');
    Route::get('/test-mikrotik', function (MikrotikService $mikrotik) {
        return response()->json([
            'success' => true,
            'interfaces' => $mikrotik->getInterfaces(),
        ]);
    });


    // RND - Sample Pictures
    Route::prefix('rnd')
        ->name('rnd.')
        ->controller(RndController::class)
        ->group(function () {

            // ==========================================
            // HALAMAN UTAMA
            // ==========================================
            Route::get(
                '/sample-pictures/articles',
                'samplePicturesArticles'
            )->name('sample-pictures.articles');
            Route::get('/sample-pictures', 'samplePictures')
                ->name('sample-pictures');

            // ==========================================
            // QUEUE UPLOAD - TARUH SEBELUM {po}
            // ==========================================
    
            // Mengecek apakah slot buffer upload tersedia
            Route::get(
                '/sample-pictures/upload-slot',
                'uploadSlotStatus'
            )->name('sample-pictures.upload-slot');

            // Mengecek status upload berdasarkan Task ID
            Route::get(
                '/sample-pictures/upload-tasks/{taskId}',
                'uploadTaskStatus'
            )->name('sample-pictures.upload-task-status');

            // ==========================================
            // DAFTAR ARTIKEL BERDASARKAN PO
            // ==========================================
            Route::get(
                '/sample-pictures/{po}/items',
                'samplePicturesItems'
            )->name('sample-pictures.items');

            // ==========================================
            // ARCHIVE - ROOT FOLDER ARTIKEL
            // ==========================================
            Route::get(
                '/sample-pictures/{po}/items/{detailPo}/archive',
                'openArticleArchive'
            )->name('sample-pictures.archive');

            // ==========================================
            // ARCHIVE - BROWSE FOLDER
            // ==========================================
            Route::get(
                '/sample-pictures/{po}/items/{detailPo}/archive/folders/{folder}',
                'browseArchiveFolder'
            )->name('sample-pictures.archive.browse');

            // ==========================================
            // ARCHIVE - CREATE FOLDER
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/folders',
                'createArchiveFolder'
            )->name('sample-pictures.archive.folder.create');

            // ==========================================
            // ARCHIVE - RENAME ITEM
            // ==========================================
            Route::patch(
                '/sample-pictures/{po}/items/{detailPo}/archive/items/{folder}',
                'renameArchiveItem'
            )->name('sample-pictures.archive.item.rename');

            // ==========================================
            // ARCHIVE - DELETE ITEM
            // ==========================================
            Route::delete(
                '/sample-pictures/{po}/items/{detailPo}/archive/items/{folder}',
                'deleteArchiveItem'
            )->name('sample-pictures.archive.item.delete');

            // ==========================================
            // ARCHIVE - UPLOAD FOTO
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/upload',
                'uploadArticlePhotos'
            )->name('sample-pictures.archive.upload');

            // ==========================================
            // ARCHIVE - DOWNLOAD ZIP
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/download-zip',
                'downloadArchiveZip'
            )->name('sample-pictures.archive.download-zip');

            // ==========================================
            // ARCHIVE - MOVE ITEM
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/items/{folder}/move',
                'moveArchiveItem'
            )->name('sample-pictures.archive.item.move');

            // ==========================================
            // ARCHIVE - COPY ITEM
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/items/{folder}/copy',
                'copyArchiveItem'
            )->name('sample-pictures.archive.item.copy');

            // ==========================================
            // ARCHIVE - BROWSER ZIP
            // ==========================================
            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/zip-manifest',
                'browserZipManifest'
            )->name('sample-pictures.archive.zip-manifest');

            Route::post(
                '/sample-pictures/{po}/items/{detailPo}/archive/zip-file',
                'browserZipFile'
            )->name('sample-pictures.archive.zip-file');

            // ==========================================
            // HALAMAN DETAIL PO
            // TARUH PALING BAWAH
            // ==========================================
            Route::get(
                '/sample-pictures/{po}',
                'samplePicturesDetail'
            )->name('sample-pictures.detail');

        });

    // finance
    Route::get(
        '/payment-request-saved/{id}/export-excel-2up',
        [SpkController::class, 'exportte']
    )->name('payment-request-saved.export.excel.2up');

    Route::get('/finance', [FinanceController::class, 'index'])
        ->name('finance.index');
    Route::get(
        '/finance/pengajuan-finance/{id}',
        [FinanceController::class, 'detailPengajuan']
    )->name('finance.pengajuan.detail');
    Route::put(
        '/finance/pengajuan-finance/detail/{detail}',
        [FinanceController::class, 'updateDetailPengajuan']
    )->name('finance.pengajuan.detail.update');
    Route::post(
        '/payment-request-saved/{id}/add-to-finance',
        [SpkController::class, 'addToFinance']
    )->name('payment-request-saved.add-to-finance');
    // end fin
    Route::get('/finance/{id}', [FinanceController::class, 'show'])
        ->name('finance.show');
    // vendor
    Route::prefix('vendor_list')->name('vendor.')->group(function () {

        Route::get('/', [
            VendorController::class,
            'index'
        ])->name('index');

        Route::post('/store', [
            VendorController::class,
            'store'
        ])->name('store');

        Route::put('/update/{id}', [
            VendorController::class,
            'update'
        ])->name('update');

        Route::delete('/delete/{id}', [
            VendorController::class,
            'destroy'
        ])->name('destroy');

        Route::post('/mass-store', [
            VendorController::class,
            'massStore'
        ])->name('massStore');
    });
    //pengajuan

    // routes/web.php - route purchasing
    Route::get('/pengajuan_purchasing', [PurchasingController::class, 'index'])
        ->name('pengajuan_purchasing');

    Route::get('/pengajuan_purchasing/search', [PurchasingController::class, 'searchBarang'])
        ->name('pengajuan_purchasing.search');

    Route::get('/pengajuan_purchasing/barang/{id}', [PurchasingController::class, 'detailBarang'])
        ->name('pengajuan_purchasing.barang');

    Route::post('/pengajuan_purchasing/save', [PurchasingController::class, 'saveDraft'])
        ->name('pengajuan_purchasing.save');

    Route::get('/pengajuan_purchasing/edit/{id}', [PurchasingController::class, 'edit'])
        ->name('pengajuan_purchasing.edit');
    Route::post(
        '/pengajuan_purchasing/{id}/attachments',
        [PurchasingController::class, 'uploadAttachments']
    )->name('pengajuan_purchasing.attachments');

    Route::delete(
        '/pengajuan_purchasing/{id}/attachments/{fileId}',
        [PurchasingController::class, 'deleteAttachment']
    )->name('pengajuan_purchasing.attachments.delete');

    Route::post(
        '/pengajuan_purchasing/{id}/publish',
        [PurchasingController::class, 'publish']
    )->name('pengajuan_purchasing.publish');
    Route::post(
        '/pengajuan_purchasing/{id}/approve-step',
        [PurchasingController::class, 'approveStep']
    )->name('pengajuan_purchasing.approve_step');

    Route::get(
        '/laporan/warehouse-purchasing/pending-count',
        [LaporanController::class, 'warehousePurchasingPendingCount']
    )->name('warehouse.purchasing.pending.count');
    Route::post(
        '/pengajuan_purchasing/detail/{id}/add-to-warehouse',
        [PurchasingController::class, 'addToWarehouse']
    )->name('pengajuan_purchasing.add_to_warehouse');
    Route::get(
        '/pengajuan_purchasing/{id}/export',
        [PurchasingController::class, 'exportpurchasing']
    )->name('pengajuan_purchasing.export');
    // ==========================================================
// SOFIAN
// ==========================================================

    // ==========================================================
// EXPORT
// ==========================================================
    Route::get(
        '/loberon',
        [LobController::class, 'index']
    )->name('loberon.index');

    Route::post(
        '/loberon',
        [LobController::class, 'store']
    )->name('loberon.store');

    Route::patch(
        '/loberon/{id}',
        [LobController::class, 'update']
    )->name('loberon.update');

    Route::delete(
        '/loberon/{id}',
        [LobController::class, 'destroy']
    )->name('loberon.destroy');
    Route::put(
        '/export/loberon/update',
        [EdController::class, 'updateLoberon']
    )->name('export.loberon.update');
    Route::get(
        '/export/{id}/si',
        [EdController::class, 'si']
    )->name('export.si');


    Route::put(
        '/export/{id}/si/update',
        [EdController::class, 'updateSiField']
    )->name('export.si.update');


    Route::put(
        '/export/{id}/si/update-hs-code',
        [EdController::class, 'updateSiHsCode']
    )->name('export.si.update.hs');
    Route::get(
        '/export/{id}/si/excel',
        [EdController::class, 'downloadSiExcel']
    )->name('export.si.excel');


    Route::get(
        '/export/{id}/si/pdf',
        [EdController::class, 'downloadSiPdf']
    )->name('export.si.pdf');

    // Download Packing List
    Route::get(
        '/export/{id}/IPLEX',
        [SofianController::class, 'downloadPackingList']
    )->name('export.packing-list');

    // Download Invoice List
    Route::get(
        '/export/{id}/INVEX',
        [SofianController::class, 'downloadInvoiceList']
    )->name('export.inv-list');

    // Custom Invoice
    Route::get(
        '/export/{id}/custom-invoice',
        [SofianController::class, 'customInvoice']
    )->name('export.custom-invoice');

    // Custom Commercial Invoice
    Route::get(
        '/export/{id}/custom-commercial',
        [SofianController::class, 'downloadCustomCommercial']
    )->name('export.custom-commercial');

    // Export Stock
    Route::get(
        '/export/stock',
        [EdController::class, 'stock']
    )->name('export.stock');

    // Export Documents
    Route::get(
        '/export/doc_exports',
        [EdController::class, 'docExports']
    )->name('export.docExports');

    // Custom Invoice Data
    Route::get(
        '/export/{id}/custom-invoice/data',
        [EdController::class, 'customInvoiceData']
    )->name('export.custom-invoice.data');

    // Update Custom Invoice Description
    Route::patch(
        '/export/{id}/custom-invoice/description',
        [SofianController::class, 'updateCustomDescription']
    )->name('export.custom-invoice.description');


    // ==========================================================
// AR BUYER
// ==========================================================

    // Halaman AR Buyer
    Route::get(
        '/ar_buyer',
        [SofianController::class, 'arBuyer']
    )->name('ar.buyer');

    // Update field AR
// {id} = ExportAr ID
    Route::put(
        '/ar_buyer/{id}',
        [SofianController::class, 'updateArField']
    )->name('ar.buyer.update');

    // Update field IPL dari AR
// {id} = ExportIpl ID
    Route::put(
        '/ar_buyer/ipl/{id}',
        [SofianController::class, 'updateArIplField']
    )->name('ar.buyer.ipl.update');

    // ==========================================================
// ADD PAYMENT
// {arId} = ExportAr ID
// ==========================================================
// INI ROUTE BARU
    Route::put(
        '/ar_buyer/{arId}/payment',
        [SofianController::class, 'addArPayment']
    )->name('ar.buyer.payment.add');

    // ==========================================================
// UPDATE EXISTING PAYMENT
// {id} = ExportArPayment ID
// ROUTE LAMA TETAP DIPERTAHANKAN
// ==========================================================
    Route::put(
        '/ar_buyer/payment/{id}',
        [SofianController::class, 'updateArPaymentField']
    )->name('ar.buyer.payment.update');


    // ==========================================================
// EXPORT IPL
// ==========================================================

    // Halaman utama Export
    Route::get(
        '/export/index',
        [EdController::class, 'index']
    )->name('export.index');

    // Search PO
    Route::get(
        '/export/search-po',
        [EdController::class, 'searchPo']
    )->name('export.search-po');

    // Update IPL
    Route::put(
        '/export/{id}',
        [EdController::class, 'updateIpl']
    )->name('export.updateIpl');

    // Edit IPL
    Route::get(
        '/export/{id}/edit',
        [EdController::class, 'edit']
    )->name('export.ipl.edit');

    // PO Items
    Route::get(
        '/export/po-items/{id}',
        [EdController::class, 'poItems']
    );

    // Save IPL
    Route::post(
        '/export/save-ipl',
        [EdController::class, 'saveIpl']
    )->name('export.saveIpl');

    // IPL
    Route::get(
        '/export/ipl',
        [EdController::class, 'ipl']
    )->name('export.ipl');

    // download cipl
    Route::get(
        '/export/{id}/loberon/cipl',
        [EdController::class, 'downloadCipl']
    )->name('export.loberon.downloadCipl');

    // ==========================================================
// EXPORT DOCUMENT
// ==========================================================

    // History
    Route::get(
        '/export/history',
        [EdController::class, 'history']
    )->name('export.document.index');

    // Edit Document
    Route::get(
        '/export/document/{id}/edit',
        [EdController::class, 'editDoc']
    )->name('export.document.edit');

    // Update Document
    Route::put(
        '/export/document/{id}',
        [EdController::class, 'update']
    )->name('export.document.update');

    // Check Detail PO
    Route::get(
        '/export/check-detail/{detail_po_id}',
        [EdController::class, 'check']
    )->name('export.check');

    // Document List
    Route::get(
        '/export/document/list',
        [EdController::class, 'documentList']
    )->name('export.document.list');

    // Document Detail
    Route::get(
        '/export/document/{id}',
        [EdController::class, 'documentDetail']
    )->name('export.document.detail');

    // Save Document
    Route::post(
        '/export/document',
        [EdController::class, 'storeDocument']
    )->name('export.document.store');

    // Delete Export Item
    Route::delete(
        '/export/item/{id}',
        [EdController::class, 'deleteItem']
    )->name('export.item.delete');


    // ==========================================================
// RELEASE IPL
// ==========================================================

    Route::post(
        '/export/{id}/release',
        [EdController::class, 'releaseIpl']
    )->name('export.release');


    // ==========================================================
// PO LIST
// ==========================================================

    // List PO
    Route::get(
        '/export/po-list',
        [EdController::class, 'poList']
    )->name('export.po.list');

    // Detail PO
    Route::get(
        '/export/po-detail/{id}',
        [EdController::class, 'poDetail']
    )->name('export.po.detail');
    Route::get('/test/insert-ar-legacy', [SofianController::class, 'insertDummyArLegacy'])
        ->name('test.insert.ar.legacy');
    // AR LAMA — NEW
    Route::post('/ar_buyer/legacy/mass', [SofianController::class, 'addArLegacyMass'])
        ->name('ar_buyer.legacy.mass');
    Route::put(
        '/ar_buyer/legacy/{id}',
        [SofianController::class, 'updateArLegacyField']
    )->name('ar.buyer.legacy.update');

    // end
    // pusher
    Route::post('/pusher/auth', function (Request $request) {

        $user = auth()->user();

        abort_unless($user, 401);

        $pusher = new Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            [
                'cluster' => config(
                    'broadcasting.connections.pusher.options.cluster'
                ),
                'useTLS' => true,
            ]
        );

        return response(
            $pusher->presence_auth(
                $request->channel_name,
                $request->socket_id,
                (string) $user->id,
                [
                    'name' =>
                        $user->name ??
                        'User',
                ]
            )
        );

    })->middleware('auth')
        ->name('pusher.auth');

    Route::post('/profile/change-password', [KaryawanController::class, 'changePassword'])->name('profile.change-password');

    Route::get('/cad', [CadController::class, 'all'])->name('cad.all');
    Route::get('/laporan', [LaporanController::class, 'index'])
        ->name('laporan.index');
    Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])
        ->name('laporan.export');
    Route::get('/laporan/warehouse-history', [LaporanController::class, 'warehouseHistory'])
        ->name('laporan.warehouse-history');
    Route::get('/laporan/export-opname', [LaporanController::class, 'exportOpname'])
        ->name('laporan.export-opname');

    // export warehouse history
    Route::get(
        '/laporan/warehouse-history/export',
        [LaporanController::class, 'exportWarehouseHistory']
    )->name('warehouse.history.export');


    Route::get('/warehouse/overview', [LaporanController::class, 'overview'])
        ->name('warehouse.overview');
    Route::get(
        '/laporan/detail/{id}',
        [LaporanController::class, 'detailBarang']
    )->name('laporan.detail');
    // editble
    Route::post(
        '/history/update-spk/{id}',
        [LaporanController::class, 'updateHistorySpk']
    )->name('history.updateSpk');
    Route::post(
        '/history/update-field/{id}',
        [LaporanController::class, 'updateHistoryField']
    )->name('history.updateField');
    Route::get(
        '/laporan/detail/{id}/pdf',
        [LaporanController::class, 'pdf']
    )->name('laporan.detail.pdf');
    Route::post('/laporan/update', [LaporanController::class, 'update'])
        ->name('laporan.update');
    // Route::get('/laporan/{stok}/detail', [LaporanController::class, 'detail'])
//     ->name('laporan.detail');
    Route::get('/laporan/{id}/detail', [LaporanController::class, 'detail']);
    Route::post('/laporan/transaksi/store', [LaporanController::class, 'storeTransaksi'])
        ->name('laporan.transaksi.store');
    Route::get('/stok/search', [LaporanController::class, 'searchBarang']);
    Route::get('/spk/search-spk', [LaporanController::class, 'searchSpk']);
    Route::get('/spk/stok/{id}', [LaporanController::class, 'detailSpk']);
    // timeline
    Route::get('/timeline/data', [PoController::class, 'getTimeline'])->name('timeline.data');
    Route::post('/inventory/comment', [InventoryController::class, 'storeComment'])
        ->name('inventory.comment.store');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/inventory-inline-update', [InventoryController::class, 'update'])->name('inventory.inline.update');
    Route::post('/inventory/{id}/upload-foto', [InventoryController::class, 'uploadFoto'])->name('inventory.uploadFoto');
    Route::get('/inventory/karyawan/search', [InventoryController::class, 'searchKaryawan'])->name('karyawan.search');
    Route::post('/storeAbsen', [KaryawanController::class, 'storeAbsen'])->name('absen.storeAbsen');
    Route::get('/riwayat-absen', [KaryawanController::class, 'riwayat'])->name('absen.riwayat');
    // bom
// BOM
    Route::get(
        '/bom',
        [BomController::class, 'index']
    )->name('bom.index');

    Route::get('/ajaxBom', [BomController::class, 'ajaxMaterialPrice'])->name('ajax');
    Route::post('/bom-material-price/store', [BomController::class, 'bulkStore']);


    Route::get(
        '/bom/edit/{id}',
        [BomController::class, 'edit']
    )->name('bom.edit');

    Route::post(
        '/bom/update/{id}',
        [BomController::class, 'updateBom']
    )->name('bom.update');

    Route::delete(
        '/bom/delete/{id}',
        [BomController::class, 'destroyBom']
    )->name('bom.destroy');


    // MATERIAL PRICE
    Route::post(
        '/material-price/store',
        [BomController::class, 'bulkStore']
    )->name('material-price.bulk-store');

    Route::delete(
        '/material-price/delete/{id}',
        [BomController::class, 'destroy']
    )->name('material-price.destroy');

    Route::post(
        '/material-price/update/{id}',
        [BomController::class, 'update']
    )->name('material-price.update');


    // MATERIAL FINISHING
    Route::prefix('material-finishing')->group(function () {

        Route::post(
            '/bulk-store',
            [BomController::class, 'bulkStoreFinishing']
        )->name('material-finishing.bulk-store');

        Route::post(
            '/update/{id}',
            [BomController::class, 'updateFinishing']
        )->name('material-finishing.update');

        Route::delete(
            '/delete/{id}',
            [BomController::class, 'destroyFinishing']
        )->name('material-finishing.destroy');

    });
    // bom CRUD
    Route::get('/bom/list', [BomController::class, 'list'])
        ->name('bom.list');

    Route::get('/bom/show/{id}', [BomController::class, 'show'])
        ->name('bom.show');

    Route::get('/bom/edit/{id}', [BomController::class, 'show'])
        ->name('bom.edit');
    Route::post(
        '/bom/update/{id}',
        [BomController::class, 'updateBom']
    )->name('bom.update');

    Route::post('/bom/store', [BomController::class, 'store'])
        ->name('bom.store');

    Route::post('/bom/update/{id}', [BomController::class, 'updateBom'])
        ->name('bom.update');





    Route::get('/qc/mapping', [QcController::class, 'mapping']);
    Route::get(
        '/qc/laporan',
        [QcController::class, 'laporan']
    )
        ->name('qc.laporan');
    Route::get('/qc/api/po', [QcController::class, 'getPo'])
        ->middleware('auth');

    Route::get(
        '/sqc/monitor/{id}',
        [QcController::class, 'monitorDetail']
    )
        ->name('qc.monitor.detail');

    // qc

    Route::get('/qc/laporan-qc', [QcController::class, 'laporanQc'])
        ->name('qc.laporans');

    Route::get('/inspection/filter', [QcController::class, 'filterInspection'])
        ->name('inspection.filter');

    Route::get('/qc', [QcController::class, 'index']);
    Route::get('/qc/{id}', [QcController::class, 'show'])->name('qc.show');
    Route::get('/item/{id}', [QcController::class, 'itemDetail'])->name('qc.item.detail');
    Route::get('/qc/cek/{id}', [QcController::class, 'cek']);
    Route::get('/qc/getData/{kategoriId}/{detailPo}/{poId}', [QcController::class, 'getData']);
    // Route::get('/qc/getPoDetail/{kategoriId}/{detailPo}/{poId}', [QcController::class, 'getDataApi']);
    Route::get('/insert/{kategoriName}', [QcController::class, 'insertDummy']);
    Route::get('/qc/search', [QcController::class, 'ajaxPo'])->name('qc.ajax.poo');
    Route::post('/qc/store', [QcController::class, 'save'])->name('qc.save');
    Route::get('/qc/po-list', [QcController::class, 'poList'])->name('qc.po.list');
    Route::get('/qc/ajax/po-list', [QcController::class, 'ajaxPoList'])
        ->name('qc.ajax.po');

    // marketing neww

    Route::get('/marketing-pfi', [PoController::class, 'marketing']);
    Route::get('/marketing/ajax/po-list', [QcController::class, 'ajaxPoList'])
        ->name('marketing.ajax.po');
    Route::post('/marketing/excel/paste', [PoController::class, 'convert'])->name('marketing.excel.paste');
    Route::delete('/marketing/po-delete/{id}', [PoController::class, 'deletePo']);
    Route::post('/marketing/excel/upload', [PoController::class, 'uploadExcel'])
        ->name('marketing.excel.upload');
    Route::post('/marketing/excel/save', [PoController::class, 'saveExcelData'])
        ->name('marketing.excel.save');
    Route::post('/excel/paste', [QcController::class, 'convert'])
        ->name('excel.paste');
    Route::get('/marketing-release-order', [QcController::class, 'releaseOrder']);
    Route::get('/marketing/po-detail/{id}', [PoController::class, 'getPoDetail']);
    Route::post(
        '/marketing/po-item-update-bulk',
        [PoController::class, 'updateItemBulk']
    );
    Route::get(
        '/marketing/release-order/search',
        [PoController::class, 'searchReleaseOrder']
    )->name('marketing.release-order.search');

    // add

    Route::post(
        '/marketing/po-detail/add-item',
        [PoController::class, 'addDetailItem']
    );

    Route::post(
        '/marketing/po-detail/upload-image',
        [PoController::class, 'uploadDetailImage']
    );
    // setting
    Route::get('/setting', [SettingController::class, 'index']);
    Route::delete('/setting/kategori/{id}', [SettingController::class, 'destroyKategori'])
        ->name('kategori.destroy');

    Route::delete('/setting/checkpoint/{id}', [SettingController::class, 'destroyCheckpoint'])
        ->name('checkpoint.destroy');

    Route::post('/setting/kategori', [SettingController::class, 'storeKategori']);
    Route::post('/setting/checkpoint', [SettingController::class, 'storeCheckpoint']);
    Route::post('/setting/checkpoint/mass', [SettingController::class, 'storeCheckpointMass'])
        ->name('checkpoint.store.mass');
    // Magic Approval Link generator (must be logged in)
    Route::post('/spk/request-r/magic-link', [
        SpkController::class,
        'generateMagicApprovalLink'
    ])->name('approval.magic.generate');


});

// ==============================
// 🔐 AUTHENTICATION
// ==============================
Route::get('/login', [AuthController::class, 'showLoginForm'])
    ->middleware('guest')
    ->name('login');
Route::post('/login', [AuthController::class, 'loginWeb'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logoutWeb'])->name('logout')->middleware('auth');

// ==========================================================
// RESUME AUTH PROTECTION FOR INTERNAL ROUTES
// ==========================================================
Route::get('/download-api', [PameranContrller::class, 'downloadPameranJson'])->name('downloadPameranJson');

Route::middleware('auth')->group(function () {



    Route::get('/', function () {
        return view('pages.dashboard.dashboard');
    })->middleware('auth');

    // ==============================
// 📈 MARKETING
// ==============================


    // ==============================
// 👥 KARYAWAN
// ==============================
    Route::get('/karyawan', [KaryawanController::class, 'index'])->name('karyawan.index');
    Route::get('/karyawan-absen', [KaryawanController::class, 'absenkaryawan'])->name('karyawan.absen');
    Route::get('/izin-karyawan', [KaryawanController::class, 'izinKaryawan'])->name('karyawan.izin');
    Route::get('/karyawan-scan', [KaryawanController::class, 'scan'])->name('karyawan.scan');
    Route::get('/karyawan-lembur', [KaryawanController::class, 'lembur'])->name('karyawan.lembur');
    Route::post('/lembur/store', [KaryawanController::class, 'storeLembur'])
        ->name('lembur.store');
    // absen vvia web

    // Route::get('/absen-sekarang', [KaryawanController::class, 'scan'])->name('karyawan.scan');

    Route::post('/karyawan/store', [KaryawanController::class, 'store'])->name('karyawan.store');
    Route::post('/karyawan/import', [KaryawanController::class, 'import'])->name('karyawan.import');
    Route::post('/karyawan/check-existing-names', [KaryawanController::class, 'checkExistingNames'])->name('karyawan.check_existing_names');
    Route::post('/karyawan/bulk-save', [KaryawanController::class, 'bulkSave'])->name('karyawan.bulk_save');
    Route::post('/karyawan/update-photo', [KaryawanController::class, 'updatePhoto'])->name('karyawan.updatePhoto');
    Route::post('/karyawan/update-inline', [InventoryController::class, 'updateInline'])->name('karyawan.updateInline');

    // ==============================
// ⏰ ABSENSI
// ==============================
    Route::post('/absen/update', [KaryawanController::class, 'updateAbsen'])->name('absen.update');
    Route::get('/absen/filter', [KaryawanController::class, 'filter'])->name('absen.filter');
    Route::get('/absen/new', [KaryawanController::class, 'new'])->name('absen.new');
    Route::get('/absen/bulanan', [KaryawanController::class, 'bulanan'])->name('absen.bulanan');
    Route::get('/absen/export', [AbsenController::class, 'export'])->name('absen.export');
    Route::post('/validate-izin/{id}', [AbsenController::class, 'validateIzin'])->name('absen.validate');

    // ==============================
// 📄 PDF CONVERT
// ==============================
    Route::get('/pdf-to-excel', [PdfController::class, 'showForm'])->name('pdf.form');
    Route::post('/pdf-to-excel', [PdfController::class, 'convert'])->name('pdf.convert');

    // ==============================
// 🎪 PAMERAN
// ==============================
    Route::get('/pameran', [PameranContrller::class, 'index'])->name('pameran.index');
    Route::post('/product-pameran/import', [PameranContrller::class, 'import'])->name('product_pameran.import');
    Route::get('/pameran/filter', [PameranContrller::class, 'getByExhibition'])->name('pameran.filter');
    Route::get('/all-event-config', [PameranContrller::class, 'allEentConfig'])->name('eventconfig');
    Route::get('/pameran-api', [PameranContrller::class, 'getPameranData'])->name('getPameranData');

    Route::get('/pameran/categories', [PameranContrller::class, 'getCategories'])->name('getCategories');

    Route::post('/exhibition/store', [PameranContrller::class, 'storeE'])->name('exhibition.store');
    Route::post('/pameran/upload', [PameranContrller::class, 'upload'])->name('pameran.upload');

    // new
    Route::get('/cart-buyer', [BuyerController::class, 'viewClass'])->name('pameran.cartView');
    Route::get('/fetchcart-buyer', [BuyerController::class, 'index'])->name('pameran.cart');
    Route::get(
        '/cart-buyer/export-excel',
        [BuyerController::class, 'exportBuyerListExcel']
    )->name('pameran.buyer.exportExcel');
    Route::get('/cart-export/{id}', [BuyerController::class, 'cartExport'])->name('cart.exportt');

    Route::post('/pameran/upload-image', [PameranContrller::class, 'uploadImage'])
        ->name('pameran.uploadImage');
    Route::get('/pameran/download/{exhibition}/{article}', [PameranContrller::class, 'downloadImage'])->name('pameran.downloadImage');

    // pengajuan
    Route::middleware(['auth'])->group(function () {
        Route::get('/kreditor', [KreditorController::class, 'index'])->name('kreditor.index');
        Route::post("/kreditor/mutasi/{id}/realize", [KreditorController::class, "realize"])->name("kreditor.realize");
        Route::post("/kreditor/mutasi/{id}/hold", [KreditorController::class, "hold"])->name("kreditor.hold");
        Route::post("/kreditor/kontrabon", [KreditorController::class, "kontrabon"])->name("kreditor.kontrabon");
        Route::post('/kreditor/{id}/payment', [KreditorController::class, 'payment'])->name('kreditor.payment');
        Route::post('/kreditor/director/{id}/dates', [KreditorController::class, 'dates']);
        Route::delete(
            '/kreditor/mutasi/{id}',
            [KreditorController::class, 'deletePayment']
        )->name('kreditor.payment.delete');
        Route::get('/pengajuan/finance-attachment-image/{fileId}', [PengajuanController::class, 'financeAttachmentImage']);
        Route::post('/pengajuan/{id}/finance-append', [PengajuanController::class, 'appendFinanceDetails']);
        Route::post('/pengajuan/approver-edit/{id}', [\App\Http\Controllers\PengajuanController::class, 'approverEdit']);
        Route::get(
            '/pengajuan/vendor-drafts',
            [\App\Http\Controllers\PengajuanController::class, 'vendorDrafts']
        );
        Route::get('/pengajuan/vendor-attachment-viewer/{id}', [PengajuanController::class, 'vendorAttachmentViewer']);

        Route::post(
            '/pengajuan/vendor-hold/{id}',
            [\App\Http\Controllers\PengajuanController::class, 'vendorHold']
        );
        Route::get('/pengajuan', [PengajuanController::class, 'index']);
        Route::post('/pengajuan/store', [PengajuanController::class, 'store']);
        Route::get('/pengajuan/pr-party-search', [PengajuanController::class, 'prPartySearch'])->middleware('throttle:60,1');
        Route::post('/pengajuan/pr-party-create', [PengajuanController::class, 'prPartyCreate'])->middleware('throttle:10,1');
        Route::get('/pengajuan/view-detail/{detailId}', [PengajuanController::class, 'viewDetailImage']);
        Route::post('/pengajuan/upload-detail-image', [PengajuanController::class, 'uploadDetailImage']);
        Route::post('/pengajuan/store-all-divisi', [PengajuanController::class, 'storeAllDivisi']);
        Route::post(
            '/pengajuan/add-image/{id}',
            [PengajuanController::class, 'addImage']
        )->name('pengajuan.add-image');

        Route::get('/pengajuan/list', [PengajuanController::class, 'list']);
        Route::get('/pengajuan/detail/{id}', [PengajuanController::class, 'detail']);
        Route::get('/pengajuan/messages/{id}', [PengajuanController::class, 'getMessages']);
        Route::post('/pengajuan/send-message', [PengajuanController::class, 'sendMessage']);
        Route::get('/pengajuan/export/{id}', [PengajuanController::class, 'exportExcel']);
        Route::delete('/pengajuan/{id}', [PengajuanController::class, 'destroy']);
        Route::get('/dev/reset-pengajuan', [PengajuanController::class, 'reset']);
        Route::post('/pengajuan/approve/{id}', [PengajuanController::class, 'approveStep']);
        Route::post('/pengajuan/approve-all/{id}', [PengajuanController::class, 'approveAll']);
        Route::get('/dashboard/pending-approval', [PengajuanController::class, 'pendingMyApproval']);
        Route::delete('/pengajuan/{id}/finance-detail/{detailId}', [PengajuanController::class, 'destroyFinanceDetail']);
        Route::get('/pengajuan/vendor-list', [PengajuanController::class, 'vendorList']);
        Route::post('/pengajuan/vendor-queue/{id}', [PengajuanController::class, 'vendorQueue']);
        Route::post('/pengajuan/vendor-pay/{id}', [PengajuanController::class, 'vendorPay']);
        Route::get('/pengajuan/director-image/{id}/{fileId}', [PengajuanController::class, 'directorImage']);
        Route::get('/pengajuan/director-print/{id}', [PengajuanController::class, 'directorPrint']);
    });
    // cad

    Route::get('/cad/{id}', [CadController::class, 'index'])->name('cad.index');
    Route::post('/cad/upload', [CadController::class, 'upload']);
    Route::post('/bom/import', [BomController::class, 'import']);

    Route::get('/chatroom/get-room/{id}', [CadController::class, 'getRoom']);
    Route::get('/chatroom/messages/{id}', [CadController::class, 'messages']);
    Route::post('/chatroom/send', [CadController::class, 'send']);

    // ==============================
// 🏷️ LABELING
// ==============================
    Route::get('/labeling', [LabelController::class, 'index'])->name('labeling.index');
    Route::post('/labeling/store', [LabelController::class, 'store'])->name('labeling.store');
    Route::delete('/labeling/{id}', [LabelController::class, 'destroy'])->name('labeling.destroy');
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/request', [AgendaController::class, 'request_agenda'])->name('agenda.req');
    Route::post('/agenda-store', [AgendaController::class, 'store'])->name('agenda.store');
    Route::post('/agenda/remark', [AgendaController::class, 'updateRemark'])
        ->name('agenda.remark');
    Route::get('/inventory/{id}', [InventoryController::class, 'detail'])
        ->name('inventory.detail');


    Route::get('/employee-loan', [EmployeeLoanController::class, 'index'])->name('empl.index');
    Route::post('/employee-loans/{id}/approve', [EmployeeLoanController::class, 'approve'])->name('employee-loans.approve');
    Route::delete(
        '/employee-loans/{id}',
        [EmployeeLoanController::class, 'destroy']
    )->name('employee-loans.destroy');

    Route::get('/qc/export/{kategori}/{po_id}', [QcController::class, 'exportPdf']);

    // neww routing
    Route::get('/supplier', [SupplierController::class, 'index']);
    Route::get('/supplier/{id}/spk-preview', [
        SupplierController::class,
        'previewSupplierSpk'
    ])->middleware('auth')->name('supplier.spk-preview');
    Route::post('/supplier/store', [SupplierController::class, 'storeSupplier']);
    Route::post('/supplier/update/{id}', [SupplierController::class, 'updateSupplier']);
    Route::post('/jenis/store', [SupplierController::class, 'storeJenis']);
    Route::post('/jenis/update/{id}', [SupplierController::class, 'updateJenis']);
    Route::get('/supplier/search', [SupplierController::class, 'search']);
    Route::get('/supplier/vendor-search', [SupplierController::class, 'searchVendor']);
    Route::post('/supplier/{id}/link-vendor', [SupplierController::class, 'linkVendor']);
    Route::post('/supplier/{id}/unlink-vendor', [SupplierController::class, 'unlinkVendor']);


    Route::get('/qc/export-all/{po_id}', [SpkController::class, 'exportAll']);

    // SPK

    Route::get('/qc/export-all/{po_id}', [SpkController::class, 'exportAll']);

    Route::get('/spk/request-r', [SpkController::class, 'draftr'])->name('spk.draft');
    Route::post('/payment-request/save-draft-group', [SpkController::class, 'saveDraftGroup'])->name('payment-request.save-draft-group');
    Route::get('/payment-request-saved/{id}/detail', [SpkController::class, 'detailDraft'])->name('payment-request.detail-draft');
    Route::post(
        '/payment-request/save-draft',
        [SpkController::class, 'saveDraftRequest']
    )->name('payment-request.save-draft');
    Route::get('/produksi/get-data', [SpkController::class, 'getData']);
    Route::get('/get-detail-barang', [SpkController::class, 'getDetailBarang']);
    Route::post('/produksi/save', [SpkController::class, 'saveData']);
    Route::post('/save-process', [SpkController::class, 'saveProcess']);
    Route::get('/get-timeline', [SpkController::class, 'getTimeline']);
    Route::get('/timeline/data', [PoController::class, 'getTimeline'])->name('timeline.data');
    Route::get('/spk/{id}', [SpkController::class, 'index'])->name('spk.index');
    Route::post('/spk/create/{po}', [SpkController::class, 'save'])->name('spk.create');
    Route::post('/spk/update/{spk}', [SpkController::class, 'save'])->name('spk.update');
    Route::post('/spk/create/{po}', [SpkController::class, 'save'])->name('spk.create');
    Route::post('/spk/purchase', [SpkController::class, 'purchase'])->name('spk.purchase');


    // sign
    Route::get('/produksi/inventor/signature', [InventorSignatureController::class, 'index'])->name('produksi.inventor.signature');
    Route::post('/produksi/inventor/signature/{id}/approve', [InventorSignatureController::class, 'sign'])->name('produksi.inventor.signature.approve');
    Route::post('/produksi/inventor/signature/{id}/reject', [InventorSignatureController::class, 'reject'])->middleware('auth')->name('produksi.inventor.signature.reject');
    Route::post(
        '/produksi/inventor/signature/{id}/comment',
        [InventorSignatureController::class, 'comment']
    )
        ->name('produksi.inventor.signature.comment');
    Route::post(
        '/spk/change-status/{spk}',
        [SpkController::class, 'changeStatus']
    )->name('spk.change-status');
    Route::get('/spk/timeline/{spk}', [SpkController::class, 'timeline']);
    Route::post('/payment-request/store', [SpkController::class, 'paymentstore']);
    Route::get('/test-calendar', [SpkController::class, 'calendar'])->name('spk.calendar');
    Route::get('/add-calendar', [SpkController::class, 'addCalendar'])->name('spk.addcalendar');

    Route::get('/detail-po/search', [SpkController::class, 'search'])
        ->name('detailpo.search');
    Route::get('/spk/views/{id}', [SpkController::class, 'index'])->name('spk.view');
    Route::get('/spkk/timeline', [SpkController::class, 'tima'])->name('spk.time');
    Route::get('/all-spk', [SpkController::class, 'allspk'])->name('spk.all');
    Route::get('/semua-spk', [SpkController::class, 'spk'])->name('spk.semua');

    // ==========================================
// PENGAJUAN TOMO
// ==========================================

    Route::get('/pengajuan-finishing', [SpkController::class, 'pengajuanTomo'])->name('png.finishing');

    // Halaman utama
    Route::get(
        '/pengajuan-tomo',
        [SpkController::class, 'pengajuanTomo']
    )->name('png.tomo');

    // Data pengajuan
    Route::get(
        '/pengajuan-tomo/data',
        [SpkController::class, 'pengajuanTomoData']
    )->name('png.tomo.data');

    // Update status pengajuan
    Route::patch(
        '/pengajuan-tomo/status/{id}',
        [SpkController::class, 'pengajuanTomoStatus']
    )->name('png.tomo.status');

    // ==========================================
// MASTER POINTS FINISHING
// Controller: TomoController
// ==========================================

    // Ambil daftar master points
    Route::get(
        '/pengajuan-tomo/points',
        [TomoController::class, 'masterPoints']
    )->name('png.tomo.points');

    // Simpan master point baru
    Route::post(
        '/pengajuan-tomo/points',
        [TomoController::class, 'pointStore']
    )->name('png.tomo.points.store');

    // Update master point
    Route::put(
        '/pengajuan-tomo/points/{id}',
        [TomoController::class, 'pointUpdate']
    )->name('png.tomo.points.update');

    Route::get(
        '/pengajuan-subandi',
        [SpkController::class, 'pengajuanTomo']
    )->name('png.subandi');

    // Data pengajuan
    Route::get(
        '/pengajuan-subandi/data',
        [SpkController::class, 'pengajuanTomoData']
    )->name('png.subandi.data');

    // Update status pengajuan
    Route::patch(
        '/pengajuan-subandi/status/{id}',
        [SpkController::class, 'pengajuanTomoStatus']
    )->name('png.subandi.status');

    // ==========================================
// MASTER POINTS FINISHING
// Controller: TomoController
// ==========================================

    // Ambil daftar master points
    Route::get(
        '/pengajuan-subandi/points',
        [TomoController::class, 'masterPoints']
    )->name('png.subandi.points');

    // Simpan master point baru
    Route::post(
        '/pengajuan-subandi/points',
        [TomoController::class, 'pointStore']
    )->name('png.subandi.points.store');

    // Update master point
    Route::put(
        '/pengajuan-subandi/points/{id}',
        [TomoController::class, 'pointUpdate']
    )->name('png.subandi.points.update');

    Route::post('/spk/update/{spk}', [SpkController::class, 'save'])->name('spk.update');
    Route::post('/spk/create/{po}', [SpkController::class, 'save'])->name('spk.create');

    Route::post('/spk/simpan-edit/{id}', [SpkController::class, 'saveEdit'])
        ->name('spk.simpan-edit');
    // produksi
    Route::get('/get-qc', [SpkController::class, 'getQc']);
    Route::get('/produksi', [ProduksiController::class, 'index'])->name('produksi.index');
    Route::get('/spk/export/{id}', [SpkController::class, 'export'])->name('spk.export');

    // produksi
    Route::delete('/karyawan/{id}/delete', [KaryawanController::class, 'destroy'])
        ->name('karyawan.destroy');

    Route::get('/produksi/mn', [ProduksiMnController::class, 'index'])->name('produksi.mn');
    Route::get('/produksi/monitoring-finishing', [ProduksiMnController::class, 'monitoringFinishing']);
    Route::post(
        '/pengajuan/approval-note/{id}',
        [PengajuanController::class, 'saveApprovalNote']
    );
    Route::get(
        '/qc-report/{inspectSchedule}',
        [ProduksiMnController::class, 'qcReport']
    )->name('qc.report');
    Route::get(
        '/inventor/spk/{id}',
        [ProduksiMnController::class, 'inventorDetail']
    );
    Route::get(
        '/spk/{id}/qr-jpeg-zip',
        [\App\Http\Controllers\SpkQrLabelController::class, 'downloadJpegZip']
    )->name('inventor.qr.jpeg-zip');
    Route::get('/produksi/inventor/qr/{id}/preview', [SpkQrLabelController::class, 'preview'])
        ->whereNumber('id')->name('inventor.qr.preview');
    Route::get('/produksi/inventor/qr/{id}/download', [SpkQrLabelController::class, 'download'])
        ->whereNumber('id')->name('inventor.qr.download');
    Route::post('/produksi/inventor/qr/{id}/start', [SpkQrLabelController::class, 'start'])->name('inventor.qr.start');
    Route::get('/produksi/inventor/qr/progress/{token}', [SpkQrLabelController::class, 'progress'])->name('inventor.qr.progress');
    Route::get('/produksi/inventor/qr/file/{token}', [SpkQrLabelController::class, 'file'])->name('inventor.qr.file');
    Route::get(
        '/produksi/inventor/qr/{id}/print',
        [\App\Http\Controllers\SpkQrLabelController::class, 'browserPrint']
    )
        ->whereNumber('id')
        ->name('inventor.qr.browser-print');
    Route::post(
        '/inventor/store',
        [ProduksiMnController::class, 'inventorStore']
    )->name('inventor.store');
    Route::delete('/inventor/delete/{id}', [ProduksiMnController::class, 'delete']);
    Route::delete(
        '/spk/delete/{id}',
        [SpkController::class, 'delete']
    );
    // ==============================
// ⚙️ CEK ENV
// ==============================
    Route::get('/cek-env', function () {
        return [
            'APP_ENV' => env('APP_ENV'),
            'LAT' => env('OFFICE_LAT'),
            'LON' => env('OFFICE_LON'),
            'RADIUS' => env('OFFICE_RADIUS'),
        ];
    });



    // ajukan spk sigantrure
    Route::get(
        '/spk/{spk}/signature',
        [SpkController::class, 'signature']
    )->name('spk.signature');

    Route::post(
        '/spk/{id}/submit-signature',
        [SpkController::class, 'submitSignature']
    )->name('spk.submit-signature');
    Route::post(
        '/spk/signature/{id}',
        [SpkController::class, 'signSignature']
    )->name('spk.signature.sign');
    // approve pengajuan spk payment
    Route::post(
        '/payment-request-approval/{id}/approve',
        [SpkController::class, 'approve']
    )->name('payment-request.approve');
    Route::post(
        '/payment-request/finance-adjustment',
        [
            SpkController::class,
            'financeAdjustment'
        ]
    );
    Route::post(
        '/inventor/update-harga-vivi',
        [ProduksiMnController::class, 'updateHargaVivi']
    );

    // new pengajuan
    Route::get('/v2/pengajuan', [NewPengajuanController::class, 'index'])->name('png.index');

    Route::get('/cad/history/{article}', [CadController::class, 'history'])
        ->name('cad.history');


    Route::get('/pfi/notifications', [SpkController::class, 'notifications']);
    Route::get('/bom/{id}/export-excel', [BomController::class, 'exportExcel'])->name('bom.export.excel');

    // siti
    Route::get('/mutasi', [ProduksiController::class, 'mutasi'])->name('mutasi.index');
    Route::get('/mutasi/{id}', [ProduksiController::class, 'mutasidetail'])
        ->name('mutasi.detail');
    Route::get('/mutasi/timeline/detail', [ProduksiController::class, 'mutasiTimelineDetail'])
        ->name('mutasi.mutasiTimelineDetail');
    Route::post(
        '/mutasi/timeline/save',
        [ProduksiController::class, 'saveTimeline']
    )
        ->name('mutasi.timeline.save');
    Route::delete('/mutasi/timeline/{id}', [ProduksiController::class, 'destroyMutasiTimeline'])
        ->whereNumber('id')
        ->name('mutasi.timeline.destroy');

    Route::post('/bom/{bom}/toggle-release', [BomController::class, 'toggleRelease'])
        ->name('bom.toggleRelease');

    Route::post(
        '/history/update-po/{id}',
        [LaporanController::class, 'updatePo']
    );

    Route::post('/bom/copy', [BomController::class, 'copyBom'])
        ->name('bom.copy');
    Route::delete('/bom/{id}', [BomController::class, 'destroyBom'])
        ->name('bom.destroyed');


    Route::get('/bom/create-partial', [BomController::class, 'createPartial']);
    Route::get('/bom/harga-partial', [BomController::class, 'hargaPartial']);
    Route::get('/bom/finishing-partial', [BomController::class, 'finishingPartial']);
    Route::get('/bom/released-partial', [BomController::class, 'releasedPartial']);
    Route::post('/marketing/po/update-field', [PoController::class, 'updatePoField'])
        ->name('marketing.po.update.field');


    // siti
    Route::get('/produksi/in_out_barang_jadi', [ProduksiMnController::class, 'barangJadi'])->name('barang.jadi');
    Route::get('/laporan/barang-jadi/export', [ProduksiMnController::class, 'exportBarangJadi'])
        ->name('barang.jadi.export');

    Route::get(
        '/produksi/in_out_barang_jadi/rekap',
        [ProduksiMnController::class, 'barangJadiRekap']
    )->name('barang.jadi.rekap');
    // new routing
    Route::get('/produksi/inventor', [ProduksiMnController::class, 'inventor']);

    Route::get('/produksi/inventor/data', [ProduksiMnController::class, 'inventorData'])
        ->name('inventor.data');

    Route::get('/produksi/inventor/arsip', [ProduksiMnController::class, 'inventorArsip'])
        ->name('inventor.arsip');

    Route::get('/produksi/inventor/arsip/data', [ProduksiMnController::class, 'inventorArsipData'])
        ->name('inventor.arsip.data');

    // cog

    /*
    |--------------------------------------------------------------------------
    | BOM PRODUKSI
    |--------------------------------------------------------------------------
    */
    Route::get('/bom-produksi/edit/{id}', [CogController::class, 'show'])->name('bom_p.c_edit');

    Route::prefix('bom-produksi')->name('cog.')->group(function () {
        Route::get('/bom/{id}/export-excel', [CogController::class, 'exportExcel'])->name('bom-prod.export.excel');

        Route::get('/', [CogController::class, 'index'])->name('index');

        Route::post('/store', [CogController::class, 'store'])->name('store');

        Route::get('/list', [CogController::class, 'list'])->name('list');

        Route::get('/show/{id}', [CogController::class, 'show'])->name('show');


        Route::post('/update/{id}', [CogController::class, 'updateBom'])->name('update');

        Route::delete('/delete/{id}', [CogController::class, 'destroyBom'])->name('destroy');

        //
        Route::post('/bom/{bom}/toggle-release', [CogController::class, 'toggleRelease'])
            ->name('bom.toggleRelease');
        Route::post(
            '/history/update-po/{id}',
            [LaporanController::class, 'updatePo']
        );

        Route::get('/bom/search', [CogController::class, 'search'])
            ->name('bom.search');

        Route::post('/bom/copy', [CogController::class, 'copyBom'])
            ->name('bom.copy');
        Route::delete('/bom/{id}', [CogController::class, 'destroyBom'])
            ->name('bom.destroys');

        Route::get('/bom/create-partial', [CogController::class, 'createPartial']);
        Route::get('/bom/harga-partial', [CogController::class, 'hargaPartial']);
        Route::get('/bom/finishing-partial', [CogController::class, 'finishingPartial']);
        Route::get('/bom/released-partial', [CogController::class, 'releasedPartial']);



    });


    /*
    |--------------------------------------------------------------------------
    | MATERIAL PRICE
    |--------------------------------------------------------------------------
    */
    Route::prefix('cog-material-price')->name('cog.material-price.')->group(function () {
        Route::get('/ajax', [CogController::class, 'ajaxMaterialPrice'])->name('ajax');

        Route::post('/store', [CogController::class, 'bulkStore'])
            ->name('bulk-store');

        Route::post('/update/{id}', [CogController::class, 'update'])
            ->name('update');

        Route::delete('/delete/{id}', [CogController::class, 'destroy'])
            ->name('destroy');
    });


    /*
    |--------------------------------------------------------------------------
    | MATERIAL FINISHING
    |--------------------------------------------------------------------------
    */
    Route::prefix('cog-material-finishing')->name('cog.material-finishing.')->group(function () {

        Route::post('/bulk-store', [CogController::class, 'bulkStoreFinishing'])
            ->name('bulk-store');

        Route::post('/update/{id}', [CogController::class, 'updateFinishing'])
            ->name('update');

        Route::delete('/delete/{id}', [CogController::class, 'destroyFinishing'])
            ->name('destroy');
    });

    Route::get('/it-dashboard', [ITController::class, 'index'])
        ->name('it.index');
    Route::get('/it-dashboard/data', [ITController::class, 'data'])
        ->name('it.data');
    Route::get('/it-access-control', [ItController::class, 'accessControl'])
        ->name('it.access-control');

    Route::post('/it-access-control/update', [ItController::class, 'updateAccess'])
        ->name('it.access-update');
    Route::post('/it-access-module/store', [ItController::class, 'storeModule'])
        ->name('it.module.store');

    Route::put('/it-access-module/{id}', [ItController::class, 'updateModule'])
        ->name('it.module.update');

    Route::delete('/it-access-module/{id}', [ItController::class, 'destroyModule'])
        ->name('it.module.destroy');



    Route::middleware(['auth'])->group(function () {
        Route::get('/monitoring-invoice', [MonitoringInvoiceController::class, 'index'])->name('monitoring-invoice.index');
        Route::post('/monitoring-invoice', [MonitoringInvoiceController::class, 'store'])->name('monitoring-invoice.store');
        Route::put('/monitoring-invoice/{id}', [MonitoringInvoiceController::class, 'update'])->name('monitoring-invoice.update');
        Route::delete('/monitoring-invoice/{id}', [MonitoringInvoiceController::class, 'destroy'])->name('monitoring-invoice.destroy');
    });
    Route::post(
        '/monitoring-finishing/invoice-lama/store',
        [MonitoringInvoiceController::class, 'storeInvoiceLama']
    )->name('monitoring-finishing.invoice-lama.store');

    // UPAH
    Route::prefix('upah')
        ->name('upah.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | MASTER UPAH BORONGAN
            |--------------------------------------------------------------------------
            */

            Route::get('/', [
                UpahController::class,
                'index'
            ])->name('index');

            Route::delete('/transaksi/{id}', [
                UpahController::class,
                'destroyT'
            ])->name('upah.transaksi.destroyss');

            Route::post('/', [
                UpahController::class,
                'store'
            ])->name('store');

            Route::get('/ajax/articles', [
                UpahController::class,
                'searchArticle'
            ])->name('ajax.articles');

            Route::get('/transaksi/search-po', [
                UpahController::class,
                'searchPoByArticle'
            ])->name('transaksi.search.po');

            Route::get('/{upah}/data', [
                UpahController::class,
                'editData'
            ])->name('data');

            Route::put('/{upah}', [
                UpahController::class,
                'update'
            ])->name('update');

            Route::delete('/{upah}', [
                UpahController::class,
                'destroy'
            ])->name('destroy');


            /*
            |--------------------------------------------------------------------------
            | MASTER UPAH BORONGAN - MASS
            |--------------------------------------------------------------------------
            */

            Route::post('/mass', [
                UpahController::class,
                'storeMass'
            ])->name('mass.store');


            /*
            |--------------------------------------------------------------------------
            | TRANSAKSI UPAH
            |--------------------------------------------------------------------------
            */

            Route::get('/transaksi', [
                UpahController::class,
                'upah'
            ])->name('transaksi');


            /*
            |--------------------------------------------------------------------------
            | SEARCH ARTICLE TRANSAKSI
            |--------------------------------------------------------------------------
            */

            Route::get('/transaksi/search-article', [
                UpahController::class,
                'searchUpahArticle'
            ])->name('transaksi.search.article');


            /*
            |--------------------------------------------------------------------------
            | SEARCH PEKERJAAN
            |--------------------------------------------------------------------------
            */

            Route::get('/transaksi/search-pekerjaan', [
                UpahController::class,
                'searchPekerjaan'
            ])->name('transaksi.search.pekerjaan');


            /*
            |--------------------------------------------------------------------------
            | STORE TRANSAKSI NORMAL
            |--------------------------------------------------------------------------
            */

            Route::post('/transaksi', [
                UpahController::class,
                'storeUpah'
            ])->name('transaksi.store');

            Route::get('/transaksi/check-qty', [
                UpahController::class,
                'checkQtyUpah'
            ])->name('transaksi.check.qty');
            /*
            |--------------------------------------------------------------------------
            | UPDATE TRANSAKSI NORMAL
            |--------------------------------------------------------------------------
            */

            Route::put('/transaksi/{id}', [
                UpahController::class,
                'updateUpah'
            ])->name('transaksi.update');


            /*
            |--------------------------------------------------------------------------
            | STORE TRANSAKSI MASS
            |--------------------------------------------------------------------------
            */

            Route::post('/transaksi/mass', [
                UpahController::class,
                'storeMassUpah'
            ])->name('transaksi.mass.store');


            Route::get('/export', [
                UpahController::class,
                'export'
            ])->name('upah.transaksi.export');
        });





    // subkon
    Route::prefix('subkon')
        ->name('subkon.')
        ->group(function () {

            Route::get('/', [
                SubkonController::class,
                'index'
            ])->name('index');

            // AJAX
            Route::get('/ajax/articles', [
                SubkonController::class,
                'searchArticle'
            ])->name('ajax.articles');

            Route::get('/ajax/suppliers', [
                SubkonController::class,
                'searchSupplier'
            ])->name('ajax.suppliers');

            Route::get('/ajax/kategori', [
                SubkonController::class,
                'searchKategori'
            ])->name('ajax.kategori');

            // Store dari modal
            Route::post('/', [
                SubkonController::class,
                'store'
            ])->name('store');

            Route::get('/{subkon}/data', [
                SubkonController::class,
                'editData'
            ])->name('edit');

            Route::put('/{subkon}', [
                SubkonController::class,
                'update'
            ])->name('update');

            Route::delete('/{subkon}', [
                SubkonController::class,
                'destroy'
            ])->name('destroy');

            Route::get('/{subkon}/timeline', [
                SubkonController::class,
                'timeline'
            ])->name('timeline');
        });

    // finance export
    Route::get(
        '/payment-request-saved/{id}/export',
        [SpkController::class, 'exportPengajuanSpk']
    )->name('payment-request-saved.export');
    Route::get(
        '/payment-request/export-all',
        [SpkController::class, 'exportAllPaymentRequest']
    )->name('payment-request.export-all');

    Route::get('monitoring-barang-masuk', [ProduksiMnController::class, 'test'])->name('produksi.test');
    Route::get(
        '/produksi/mn/data',
        [ProduksiMnController::class, 'data']
    )->name('produksi.mn.data');




    Route::delete(
        '/laporan/transaksi/{id}',
        [LaporanController::class, 'deleteTransaksi']
    )->name('laporan.transaksi.delete');
    Route::post('/laporan/opname', [LaporanController::class, 'storeOpname'])
        ->name('laporan.opname');

    Route::post(
        '/spk/bahan-baku/keterangan',
        [SpkController::class, 'updateBahanBakuKeterangan']
    )->name('spk.bahan-baku.keterangan');

});

// ============================================
// PENGAJUAN VOICE NOTIFICATION
// ============================================
Route::middleware('auth')
    ->prefix('approval-notifications')
    ->group(function () {

        Route::get('/', [
            \App\Http\Controllers\PengajuanNotificationController::class,
            'index'
        ]);

        Route::post('/{id}/read', [
            \App\Http\Controllers\PengajuanNotificationController::class,
            'read'
        ])->whereNumber('id');

    });
// Replace only the existing PPS route group. All routes use PpsController.
Route::middleware('auth')->prefix('pre-production-samples')->name('pre-production-samples.')->group(function () {
    Route::get('/', [\App\Http\Controllers\PpsController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\PpsController::class, 'store'])->name('store');
    Route::get('/lookup/orders', [\App\Http\Controllers\PpsController::class, 'orders'])->name('lookup.orders');
    Route::get('/lookup/items', [\App\Http\Controllers\PpsController::class, 'items'])->name('lookup.items');
    Route::get('/{pps}', [\App\Http\Controllers\PpsController::class, 'show'])->whereNumber('pps')->name('show');
    Route::put('/{pps}', [\App\Http\Controllers\PpsController::class, 'update'])->whereNumber('pps')->name('update');
    Route::get('/{pps}/excel', [\App\Http\Controllers\PpsController::class, 'excel'])->whereNumber('pps')->name('excel');
    Route::get('/{pps}/attachments/{attachment}', [\App\Http\Controllers\PpsController::class, 'attachment'])->whereNumber('pps')->whereNumber('attachment')->name('attachment');
});

Route::get('/cad-article-search', [\App\Http\Controllers\CadController::class, 'searchArticles'])->middleware('auth');
Route::post('/cad-article-update', [\App\Http\Controllers\CadController::class, 'updateArticle'])->middleware('auth');
\Illuminate\Support\Facades\Route::middleware('auth')->get('/hutang', [\App\Http\Controllers\KreditorController::class, 'hutang'])->name('hutang.index');
Route::match(['get','post'], '/kreditor/mutasi/{id}/manual-link', [KreditorController::class, 'manualFinanceLink'])->name('kreditor.manual-link');

Route::get('/cek-php', function () {
    return response()->json([
        'php_version' => PHP_VERSION,
        'php_sapi' => PHP_SAPI,
        'php_ini' => php_ini_loaded_file(),
        'php_ini_scanned' => php_ini_scanned_files(),
        'max_file_uploads' => ini_get('max_file_uploads'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'memory_limit' => ini_get('memory_limit'),
    ]);
})->middleware('auth');
Route::post('/pengajuan/{id}/hidden', [PengajuanController::class, 'setHidden'])->middleware('auth');
Route::get('/pengajuan/spk-drafts', [PengajuanController::class, 'spkFinanceDrafts']);
Route::get('/pengajuan/spk-drafts/{id}', [PengajuanController::class, 'spkFinanceDetail'])->whereNumber('id');
Route::get(
    '/pengajuan/finance-drafts',
    [PengajuanController::class, 'financeDraftList']
);

Route::get(
    '/pengajuan/finance-drafts/{id}',
    [PengajuanController::class, 'financeDraftShow']
)->whereNumber('id');

Route::post(
    '/pengajuan/finance-drafts/save',
    [PengajuanController::class, 'financeDraftSave']
);

Route::middleware(['auth'])
    ->prefix('kpi')
    ->name('kpi.')
    ->group(function () {
        Route::get('/getWorkReady/{source}', [KpiController::class, 'getWorkReady'])
            ->whereIn('source', ['cad', 'bom', 'pps', 'spk', 'sm'])
            ->name('getWorkReady');

        Route::get('/admin', [KpiController::class, 'indexAdmin'])
            ->name('index_admin');

        Route::post('/store', [KpiController::class, 'store'])
            ->name('store');

        Route::post('/mass/preview', [KpiController::class, 'previewMass'])
            ->name('mass.preview');

        Route::post('/mass/store', [KpiController::class, 'storeMass'])
            ->name('mass.store');

        Route::get('/detail/{kpi}', [KpiController::class, 'show'])
            ->name('show');

        Route::put('/update/{kpi}', [KpiController::class, 'update'])
            ->name('update');

        Route::patch('/toggle/{kpi}', [KpiController::class, 'toggle'])
            ->name('toggle');

        Route::put('/item/{item}', [KpiController::class, 'updateItem'])
            ->name('item.update');

        Route::patch('/item/{item}/toggle', [KpiController::class, 'toggleItem'])
            ->name('item.toggle');

        // AJAX ERP DATA
        Route::get('/getMom', [KpiController::class, 'getMom'])->name('getMom');
        Route::get('/getPengajuanHarga', [KpiController::class, 'getPengajuanHarga'])->name('getPengajuanHarga');
        Route::post('/userid/{userId}/draft', [KpiController::class, 'saveDraft'])->name('saveDraft');


        // KPI ASSESSMENT USER
        Route::get('/userid/{userId}', [KpiController::class, 'detail'])
            ->name('detail');

    });
Route::middleware('auth')->group(function () {
    Route::get('/pass-card', [PassCardController::class, 'index'])->name('pass-card.index');
    Route::post('/pass-card', [PassCardController::class, 'save'])->name('pass-card.save');
});
Route::middleware('auth')->group(function () {
    Route::get('/pass-card/orders', [\App\Http\Controllers\PpsController::class, 'orders'])->name('pass-card.orders');
    Route::get('/pass-card/items', [\App\Http\Controllers\PpsController::class, 'items'])->name('pass-card.items');
});
Route::middleware('auth')->group(function () {

    Route::delete(
        '/pass-card/{id}',
        [PassCardController::class, 'destroy']
    )
        ->whereNumber('id')
        ->name('pass-card.destroy');

    Route::delete(
        '/pre-production-samples/{pps}',
        [PpsController::class, 'destroy']
    )
        ->whereNumber('pps')
        ->name('pre-production-samples.destroy');

});
Route::middleware('auth')
    ->prefix('kreditor')
    ->name('kreditor.')
    ->group(function () {

        Route::get('/ledger',
            [KreditorController::class, 'ledger']
        )->name('ledger');

        Route::post('/register',
            [KreditorController::class, 'register']
        )->name('register');

        Route::patch('/ledger/{id}',
            [KreditorController::class, 'updateLedger']
        )->name('ledger.update');

    });
  Route::middleware(['auth'])
    ->prefix('kpi/admin/questionnaires')
    ->name('kpi.questionnaires.')
    ->group(function () {
        Route::get('/', [KpiController::class, 'questionnaireIndex'])->name('index');
        Route::post('/', [KpiController::class, 'questionnaireStore'])->name('store');
        Route::put('/{questionnaire}', [KpiController::class, 'questionnaireUpdate'])
            ->whereNumber('questionnaire')->name('update');
        Route::patch('/{questionnaire}/status', [KpiController::class, 'questionnaireStatus'])
            ->whereNumber('questionnaire')->name('status');
    });


Route::middleware('auth')->group(function () {
    Route::get('/quesioner_kpi', [KpiQuestionnaireFormController::class, 'index'])
        ->name('quesioner_kpi.index');
    Route::post('/quesioner_kpi', [KpiQuestionnaireFormController::class, 'store'])
        ->middleware('throttle:20,1')->name('quesioner_kpi.store');
});
