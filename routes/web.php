<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DefectReportController;
use App\Http\Controllers\DriverVehicleController;
use App\Http\Controllers\FuelAssetController;
use App\Http\Controllers\FuelDashboardController;
use App\Http\Controllers\FuelRecordController;
use App\Http\Controllers\FuelReportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OcrController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\PrivateDocumentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\DepartmentUserManagementController;
use App\Http\Controllers\DepartmentHeadDefectController;
use App\Http\Controllers\DepartmentHeadDriverController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleDocumentController;
use App\Http\Controllers\WithdrawalSlipController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\UserAgreementController;

// Sensitive files were historically stored on the public disk. Keep the
// public storage route for vehicle images and QR codes, but never serve these
// legacy sensitive prefixes directly.
Route::get('/storage/{category}/{path}', fn () => abort(404))
    ->whereIn('category', ['documents', 'fuel-documents', 'fuel_docs', 'maintenance_docs', 'maintenance_reports'])
    ->where('path', '.*');

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/defects/{defect}/evidence-image', [DefectReportController::class, 'evidenceImage'])
        ->name('defects.evidence-image');
    Route::get('/private-documents/{document}', [PrivateDocumentController::class, 'show'])
        ->name('private-documents.show');
    Route::get('/private-documents/{document}/download', [PrivateDocumentController::class, 'download'])
        ->name('private-documents.download');
    Route::get('/private-fuel-documents/{fuelDocument}', [PrivateDocumentController::class, 'showFuel'])
        ->name('private-fuel-documents.show');
    Route::get('/private-fuel-documents/{fuelDocument}/download', [PrivateDocumentController::class, 'downloadFuel'])
        ->name('private-fuel-documents.download');

    Route::get('/privacy-and-terms', [UserAgreementController::class, 'show'])->name('agreements.show');
    Route::post('/privacy-and-terms/accept', [UserAgreementController::class, 'store'])->name('agreements.store');
    Route::post('/privacy-and-terms/decline', [UserAgreementController::class, 'decline'])->name('agreements.decline');

    Route::get('/settings', [ProfileSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [ProfileSettingsController::class, 'update'])->name('settings.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/version', [DashboardController::class, 'version'])->middleware('throttle:60,1')->name('dashboard.version');
    Route::get('/dashboard/document-updates/{type}/{vehicleId}', [DashboardController::class, 'updateDocument'])->name('dashboard.update-document');
    Route::get('/vehicle/{vehicle}', [VehicleController::class, 'show'])->middleware('throttle:60,1')->name('vehicle.profile');
    Route::get('/scanner', [VehicleController::class, 'scanner'])->name('scanner.index');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
    });

    // Admin manages Department Heads only (no drivers)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/department-users', [DepartmentUserManagementController::class, 'index'])->name('department-users.index');
        Route::post('/department-users', [DepartmentUserManagementController::class, 'store'])->name('department-users.store');
        Route::get('/department-users/{department_user}/edit', [DepartmentUserManagementController::class, 'edit'])->name('department-users.edit');
        Route::put('/department-users/{department_user}', [DepartmentUserManagementController::class, 'update'])->name('department-users.update');
        Route::delete('/department-users/{department_user}', [DepartmentUserManagementController::class, 'destroy'])->name('department-users.destroy');
        Route::patch('/department-users/{department_user}/toggle-active', [DepartmentUserManagementController::class, 'toggleActive'])->name('department-users.toggle-active');
        Route::post('/department-users/assign-vehicle', [DepartmentUserManagementController::class, 'assignVehicle'])->name('department-users.assign-vehicle');
        Route::delete('/department-users/remove-vehicle/{vehicle}', [DepartmentUserManagementController::class, 'removeVehicle'])->name('department-users.remove-vehicle');
    });

    Route::middleware('role:admin,staff1')->group(function (): void {
        Route::get('/vehicle/{vehicle}/qr-download', [VehicleController::class, 'downloadQr'])->middleware('throttle:30,1')->name('vehicle.qr.download');
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/qr/print-all', [VehicleController::class, 'printAllQrCodes'])->name('vehicles.qr.print-all');
        Route::get('/vehicles/file-no-suggestion', [VehicleController::class, 'fileNoSuggestion'])->name('vehicles.file-no-suggestion');
        Route::post('/vehicles/form-options', [VehicleController::class, 'storeFormOption'])->name('vehicles.form-options.store');
        Route::get('/vehicles/department-options', [VehicleController::class, 'departmentOptions'])->name('vehicles.department-options.index');
        Route::get('/vehicles/archived', [VehicleController::class, 'archived'])->name('vehicles.archived');
        Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::post('/vehicles/ocr/extract', [OcrController::class, 'extractRegistration'])->middleware('throttle:10,1')->name('vehicles.ocr.extract');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::post('/vehicles/{vehicle}/mark-unserviceable', [VehicleController::class, 'markUnserviceable'])->name('vehicles.mark-unserviceable');
        Route::post('/vehicles/{vehicle}/mark-serviceable', [VehicleController::class, 'markServiceable'])->name('vehicles.mark-serviceable');

        Route::prefix('vehicle-documents')->name('vehicle-documents.')->group(function (): void {
            Route::get('/', [VehicleDocumentController::class, 'index'])->name('index');
            Route::post('/registration', [VehicleDocumentController::class, 'storeRegistration'])->name('registration.store');
            Route::get('/registration/{registration}/edit', [VehicleDocumentController::class, 'editRegistration'])->name('registration.edit');
            Route::put('/registration/{registration}', [VehicleDocumentController::class, 'updateRegistration'])->name('registration.update');
            Route::delete('/registration/{registration}', [VehicleDocumentController::class, 'destroyRegistration'])->name('registration.destroy');
            Route::post('/insurance', [VehicleDocumentController::class, 'storeInsurance'])->name('insurance.store');
            Route::get('/insurance/{insurance}/edit', [VehicleDocumentController::class, 'editInsurance'])->name('insurance.edit');
            Route::put('/insurance/{insurance}', [VehicleDocumentController::class, 'updateInsurance'])->name('insurance.update');
            Route::delete('/insurance/{insurance}', [VehicleDocumentController::class, 'destroyInsurance'])->name('insurance.destroy');
        });
    });

    // Reminders / Notifications for the explicitly listed operational roles.
    Route::middleware('role:admin,staff1,staff2,fuel_staff,department_head,driver')->group(function (): void {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{notification}/details', [NotificationController::class, 'details'])->name('notifications.details');
        Route::get('/notifications/{notification}/update', [NotificationController::class, 'updateDocument'])->name('notifications.update-document');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::get('/notifications/dropdown', [NotificationController::class, 'dropdown'])->name('notifications.dropdown');
    });

    // Maintenance staff (staff2) + admin defect management
    Route::middleware('role:admin,staff2')->group(function (): void {
        Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('/maintenance/service-providers', [MaintenanceController::class, 'storeServiceProvider'])->name('maintenance.service-providers.store');
        Route::get('/maintenance/archive', [MaintenanceController::class, 'archive'])->name('maintenance.archive');
        Route::get('/maintenance/defect-requests', [DefectReportController::class, 'staffIndex'])->name('maintenance.defect-requests');
        Route::get('/maintenance/defect-requests/{defect}/edit', [DefectReportController::class, 'staffEdit'])->name('defects.staff-edit');
        Route::put('/maintenance/defect-requests/{defect}', [DefectReportController::class, 'staffUpdate'])->name('defects.staff-update');
        Route::patch('/maintenance/defect-requests/{defect}/decline', [DefectReportController::class, 'staffDecline'])->name('defects.staff-decline');
        Route::patch('/maintenance/defect-requests/{defect}/confirm-signed', [DefectReportController::class, 'confirmSigned'])->name('defects.confirm-signed');
        Route::get('/defects/{defect}/print-form', [DefectReportController::class, 'printForm'])->name('defects.print-form');
        Route::get('/maintenance/defect-requests/{defect}/show', [DefectReportController::class, 'show'])->name('defects.staff-show');
        Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
        Route::patch('/maintenance/{maintenance}/archive', [MaintenanceController::class, 'archiveRecord'])->name('maintenance.archiveRecord');
        Route::patch('/maintenance/{maintenance}/restore', [MaintenanceController::class, 'restore'])->name('maintenance.restore');
        Route::get('/maintenance/{maintenance}/edit', [MaintenanceController::class, 'edit'])->name('maintenance.edit');
        Route::put('/maintenance/{maintenance}', [MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::delete('/maintenance/{maintenance}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
        Route::get('/maintenance/{maintenance}/export', [MaintenanceController::class, 'export'])->name('maintenance.export');
        Route::get('/maintenance/{maintenance}/reports/{reportType}', [MaintenanceController::class, 'exportReport'])->name('maintenance.report');
        Route::post('/maintenance/{maintenance}/mark-paid', [MaintenanceController::class, 'markPaid'])->name('maintenance.mark-paid');
        Route::patch('/maintenance/{maintenance}/mark-repaired', [MaintenanceController::class, 'markRepaired'])->name('maintenance.mark-repaired');
        // Maintenance staff and Admin file and approve defects on behalf of a driver.
        Route::post('/maintenance/defect-requests/admin-store', [DefectReportController::class, 'adminStore'])->name('defects.admin-store');
        // Admin: update a defect (PUT, before the staff-update catch-all)
        Route::put('/maintenance/defect-requests/{defect}/admin-update', [DefectReportController::class, 'adminUpdate'])->name('defects.admin-update');
    });

    // Fuel Dashboard: Fuel Staff, Driver, Department Head ONLY (Excluded Admin)
    Route::middleware('role:fuel_staff,driver,department_head')->prefix('fuel')->name('fuel.')->group(function (): void {
        Route::get('/dashboard', [FuelDashboardController::class, 'index'])->name('dashboard');
    });

    // Fuel Records: Admin, Fuel Staff, Department Head ONLY (Excluded Driver)
    Route::middleware('role:admin,fuel_staff,department_head')->prefix('fuel')->name('fuel.')->group(function (): void {
        Route::get('/records/archived', [FuelRecordController::class, 'archived'])->name('records.archived');
        Route::get('/records', [FuelRecordController::class, 'index'])->name('records.index');
        Route::get('/records/create', [FuelRecordController::class, 'create'])->name('records.create');
        Route::post('/records', [FuelRecordController::class, 'store'])->name('records.store');
        Route::get('/records/{fuelRecord}/edit', [FuelRecordController::class, 'edit'])->name('records.edit');
        Route::put('/records/{fuelRecord}', [FuelRecordController::class, 'update'])->name('records.update');
        Route::delete('/records/{fuelRecord}', [FuelRecordController::class, 'destroy'])->name('records.destroy');
        Route::patch('/records/{fuelRecord}/archive', [FuelRecordController::class, 'archive'])->name('records.archive');
        Route::patch('/records/{fuelRecord}/restore', [FuelRecordController::class, 'restore'])->name('records.restore');
    });

    // Drivers may view and update existing slips, but only heads, fuel staff, and admins may create them.
    Route::middleware('role:admin,fuel_staff,driver,department_head')->prefix('fuel')->name('fuel.')->group(function (): void {
        Route::get('/withdrawal-slip', [WithdrawalSlipController::class, 'index'])->name('withdrawal-slip.index');
        Route::get('/withdrawal-slip/driver-vehicles/{driver}', [WithdrawalSlipController::class, 'driverVehicles'])->name('withdrawal-slip.driver-vehicles');
        Route::get('/withdrawal-slip/department-vehicles/{department}', [WithdrawalSlipController::class, 'departmentVehicles'])->name('withdrawal-slip.department-vehicles');
        Route::post('/withdrawal-slip', [WithdrawalSlipController::class, 'store'])
            ->middleware('role:admin,fuel_staff,department_head')->name('withdrawal-slip.store');
        Route::get('/withdrawal-slip/{withdrawalSlip}/print', [WithdrawalSlipController::class, 'print'])->name('withdrawal-slip.print');
        Route::get('/withdrawal-slip/{withdrawalSlip}/download', [WithdrawalSlipController::class, 'download'])->name('withdrawal-slip.download');
        Route::get('/withdrawal-slip/{withdrawalSlip}/mayor-request', [WithdrawalSlipController::class, 'mayorRequestDocument'])->name('withdrawal-slip.mayor-request');
        Route::get('/withdrawal-slip/{withdrawalSlip}/edit', [WithdrawalSlipController::class, 'edit'])->name('withdrawal-slip.edit');
        Route::put('/withdrawal-slip/{withdrawalSlip}', [WithdrawalSlipController::class, 'update'])->name('withdrawal-slip.update');
        Route::patch('/withdrawal-slip/{withdrawalSlip}/driver-section', [WithdrawalSlipController::class, 'updateDriverSection'])
            ->middleware('role:driver')->name('withdrawal-slip.driver-section');
        Route::patch('/withdrawal-slip/{withdrawalSlip}/dept-head-approve', [WithdrawalSlipController::class, 'deptHeadApprove'])->name('withdrawal-slip.dept-head-approve');
        Route::patch('/withdrawal-slip/{withdrawalSlip}/decline', [WithdrawalSlipController::class, 'decline'])->name('withdrawal-slip.decline');
        Route::delete('/withdrawal-slip/{withdrawalSlip}', [WithdrawalSlipController::class, 'destroy'])->name('withdrawal-slip.destroy');
    });

    // Approved slips are an admin/fuel-staff record, separate from the active request queue.
    Route::middleware('role:admin,fuel_staff')->prefix('fuel')->name('fuel.')->group(function (): void {
        Route::get('/withdrawal-slip/approved', [WithdrawalSlipController::class, 'approved'])->name('withdrawal-slip.approved');
        Route::get('/withdrawal-slip/{withdrawalSlip}/issue-fuel', [WithdrawalSlipController::class, 'issueFuel'])->name('withdrawal-slip.issue-fuel');
        Route::patch('/withdrawal-slip/{withdrawalSlip}/issue-fuel', [WithdrawalSlipController::class, 'saveFuelIssue'])->name('withdrawal-slip.save-fuel-issue');
        Route::get('/withdrawal-slip/{withdrawalSlip}/fuel-slip/print', [WithdrawalSlipController::class, 'printFuelSlip'])->name('withdrawal-slip.fuel-slip.print');
    });

    Route::middleware('role:admin,fuel_staff')->prefix('fuel')->name('fuel.')->group(function (): void {
        Route::get('/assets', [FuelAssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/archived', [FuelAssetController::class, 'archived'])->name('assets.archived');
        Route::post('/assets/assign', [FuelAssetController::class, 'assign'])->name('assets.assign');
        Route::delete('/assets/{vehicle}/unassign', [FuelAssetController::class, 'unassign'])->name('assets.unassign');
        Route::patch('/assets/{vehicle}/archive', [FuelAssetController::class, 'archive'])->name('assets.archive');
        Route::patch('/assets/{vehicle}/restore', [FuelAssetController::class, 'restore'])->name('assets.restore');
        Route::post('/assets/bulk-categorize', [FuelAssetController::class, 'bulkCategorize'])->name('assets.bulk-categorize');
        Route::post('/assets/categories', [FuelAssetController::class, 'storeCategory'])->name('assets.categories.store');
        Route::delete('/assets/categories/{fuelServiceCategory}', [FuelAssetController::class, 'destroyCategory'])->name('assets.categories.destroy');
        Route::get('/assets/create', [FuelAssetController::class, 'create'])->name('assets.create');
        Route::post('/assets', [FuelAssetController::class, 'store'])->name('assets.store');
        Route::get('/assets/{vehicle}/edit', [FuelAssetController::class, 'edit'])->name('assets.edit');
        Route::put('/assets/{vehicle}', [FuelAssetController::class, 'update'])->name('assets.update');

        Route::get('/reports', [FuelReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/preview', [FuelReportController::class, 'preview'])->middleware('throttle:60,1')->name('reports.preview');
        Route::get('/reports/excel', [FuelReportController::class, 'excel'])->middleware('throttle:10,1')->name('reports.excel');

        Route::get('/withdrawal-slip/{withdrawalSlip}/review', [WithdrawalSlipController::class, 'review'])->name('withdrawal-slip.review');
        Route::patch('/withdrawal-slip/{withdrawalSlip}/approve', [WithdrawalSlipController::class, 'approve'])->name('withdrawal-slip.approve');

        Route::patch('/records/{fuelRecord}/approve', [FuelRecordController::class, 'approve'])->name('records.approve');
        Route::patch('/records/{fuelRecord}/decline', [FuelRecordController::class, 'decline'])->name('records.decline');
    });

    Route::middleware('role:admin,staff1,staff2')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/preview/{type}', [ReportController::class, 'preview'])->middleware('throttle:60,1')->name('reports.preview');
        Route::get('/reports/general/pdf', [ReportController::class, 'generalizedPdf'])->middleware(['role:admin', 'throttle:10,1'])->name('reports.general.pdf');
        Route::get('/reports/{type}', [ReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');
    });

    // ── Driver: self-service vehicle assets ──────────────────────────────────
    Route::middleware('role:driver,department_head')->prefix('driver')->name('driver.')->group(function (): void {
        Route::get('/my-vehicles', [DriverVehicleController::class, 'index'])->name('my-vehicles');
        Route::get('/my-vehicles/{vehicle}', [DriverVehicleController::class, 'show'])->name('my-vehicles.show');

        // Defect reports
        Route::get('/defects', [DefectReportController::class, 'index'])->name('defects.index');
        Route::get('/defects/driver-vehicles/{driver}', [DefectReportController::class, 'driverVehicles'])->name('defects.driver-vehicles');
        Route::get('/defects/archived', [DefectReportController::class, 'archivedList'])->name('defects.archived');
        Route::patch('/defects/{defect}/archive', [DefectReportController::class, 'archive'])->name('defects.archive');
        Route::patch('/defects/{defect}/restore', [DefectReportController::class, 'restore'])->name('defects.restore');
        Route::post('/defects', [DefectReportController::class, 'store'])->name('defects.store');
        Route::get('/defects/{defect}', [DefectReportController::class, 'show'])->name('defects.show');
        Route::get('/defects/{defect}/edit', [DefectReportController::class, 'edit'])->name('defects.edit');
        Route::put('/defects/{defect}', [DefectReportController::class, 'update'])->name('defects.update');
        Route::delete('/defects/{defect}/reject', [DefectReportController::class, 'reject'])->name('defects.reject');
        Route::get('/defects/{defect}/print-form', [DefectReportController::class, 'printForm'])->name('defects.print-form');
    });

    // ── Department Head portal ─────────────────────────────────────────────
    Route::middleware('role:department_head')->prefix('department-head')->name('department-head.')->group(function (): void {
        Route::get('/defects', [DepartmentHeadDefectController::class, 'index'])->name('defects.index');
        Route::patch('/defects/{defect}/approve', [DepartmentHeadDefectController::class, 'approve'])->name('defects.approve');
        Route::delete('/defects/{defect}/decline', [DepartmentHeadDefectController::class, 'decline'])->name('defects.decline');
        Route::delete('/defects/{defect}/reject', [DepartmentHeadDefectController::class, 'reject'])->name('defects.reject');
        Route::get('/defects/{defect}/print-form', [DefectReportController::class, 'printForm'])->name('defects.print-form');
        Route::get('/defects/{defect}', [DefectReportController::class, 'show'])->name('defects.show');

        // Department Head manages their own department's drivers
        Route::get('/drivers', [DepartmentHeadDriverController::class, 'index'])->name('drivers.index');
        Route::post('/drivers', [DepartmentHeadDriverController::class, 'store'])->name('drivers.store');
        Route::get('/drivers/{driver}/vehicles', [DepartmentHeadDriverController::class, 'vehicles'])->name('drivers.vehicles');
        Route::post('/drivers/{driver}/vehicles', [DepartmentHeadDriverController::class, 'assignVehicle'])->name('drivers.vehicles.assign');
        Route::delete('/drivers/{driver}/vehicles/{vehicle}', [DepartmentHeadDriverController::class, 'unassignVehicle'])->name('drivers.vehicles.unassign');
        Route::get('/drivers/{driver}/edit', [DepartmentHeadDriverController::class, 'edit'])->name('drivers.edit');
        Route::put('/drivers/{driver}', [DepartmentHeadDriverController::class, 'update'])->name('drivers.update');
        Route::patch('/drivers/{driver}/toggle-active', [DepartmentHeadDriverController::class, 'toggleActive'])->name('drivers.toggle-active');
        Route::delete('/drivers/{driver}', [DepartmentHeadDriverController::class, 'destroy'])->name('drivers.destroy');
    });

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});
