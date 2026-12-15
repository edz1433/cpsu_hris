<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\NoCacheMiddleware;
use App\Http\Controllers\LoginAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\TirednessController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\DocumentFolderController;
use App\Http\Controllers\DriveAccountController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DtrController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\DpipopController;
use App\Http\Controllers\PdsController;
use App\Http\Controllers\FamilybgController;
use App\Http\Controllers\EducBgController;
use App\Http\Controllers\EligibilityController;
use App\Http\Controllers\WorkExperienceController;
use App\Http\Controllers\VoluntaryWorkController;
use App\Http\Controllers\LearningDevController;
use App\Http\Controllers\OtherInfoController;
use App\Http\Controllers\InfoQuestionController;
use App\Http\Controllers\PdsReferencesController;
use App\Http\Controllers\GovIdController;
use App\Http\Controllers\LeaveCreditController;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\SucpresLeaveExportController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OpcrController;
use App\Http\Controllers\DpcrController;
use App\Http\Controllers\IpcrController;
use App\Http\Controllers\SpmsPersonnelController;
use App\Http\Controllers\SpmsMfoPercentageController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\DeansController;
use App\Http\Controllers\JobHiringController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\EteEvaluationController;
use App\Http\Controllers\InterviewEvaluationController;
use App\Http\Controllers\ContractPeriodController;
use App\Http\Controllers\EmployeeContractController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\LeavePresidentAssignmentController;
use App\Http\Controllers\LeaveCardController;
use App\Http\Controllers\PushSubscriptionController;

//login
Route::middleware('maintenance.login')->group(function () {
    Route::get('/hr-admin',[LoginAuthController::class,'getLoginAdmin'])->name('getLoginAdmin');
    Route::get('/',[LoginAuthController::class,'getLogin'])->name('getLogin')->middleware([NoCacheMiddleware::class]);
    Route::post('/post-login',[LoginAuthController::class,'postLogin'])->name('postLogin')->middleware('throttle:login');
    // Route::get('/update-pass', [EmployeeController::class, 'updateEmployeePasswords']);

    Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.login');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);
    Route::get('/verify', [GoogleAuthController::class, 'verifyForm'])->name('verify');
    Route::post('/verify', [GoogleAuthController::class, 'verify'])->name('verify.code')->middleware('throttle:verify-code');
});

// Lightweight heartbeat used to remove already-authenticated employees when
// maintenance mode is switched on. The global web middleware performs logout.
Route::get('/maintenance-status', function () {
    return response()->noContent();
})->name('maintenance.status');
// Route::get('/convert-esign', [PdsController::class, 'convertEsign'])->name('convertEsign');

Route::group(['middleware' => ['login_auth', NoCacheMiddleware::class]], function() {
    //Performance
    Route::post('/data-privacy-notice', [MasterController::class, 'dataPrivacyNotice'])->name('dataPrivacyNotice');
    //Performance
    Route::get('/system-performance', [PerformanceController::class, 'systemPerformance'])->name('systemPerformance');
    // Dashboard
    Route::get('/dashboard', [MasterController::class, 'dashboard'])->name('dashboard');
    Route::get('/data-privacy', [MasterController::class, 'dataPrivacy'])->name('dataPrivacy');

    // Drive 
    Route::prefix('spms')->group(function() {
        Route::get('/', [MasterController::class, 'drive'])->name('drive')->middleware('page.access:spms');
        Route::get('/{id}', [DocumentFolderController::class, 'subFolder'])->name('sub-folder')->middleware('page.access:spms');
        Route::post('/create', [DocumentFolderController::class, 'createFolder'])->name('create-folder');
        Route::post('/update', [DocumentFolderController::class, 'updateFolder'])->name('update-folder');
        Route::post('/create-sub/{id}', [DocumentFolderController::class, 'createSubFolder'])->name('create-subfolder');
        Route::post('/delete/{id}', [DocumentFolderController::class, 'deleteFolder'])->name('delete-folder');
        
        // Upload File
        Route::post('/upload/{id}', [DocumentController::class, 'storeFile'])->name('document-store');
        Route::post('/update-file', [DocumentController::class, 'updateFile'])->name('document-update');
        Route::post('/delete-file/{id}', [DocumentController::class, 'deleteFile'])->name('delete-file');
         
        //performance rating
        Route::get('/opcr/{cat}/{empid?}/{prnumber}', [DocumentController::class, 'perRatingOpcr'])->name('perRatingOpcr');
        Route::get('/dpcr/{cat}/{empid?}/{prnumber}', [DocumentController::class, 'perRatingDpcr'])->name('perRatingDpcr');
        Route::get('/ipcr/{cat}/{empid?}/{prnumber}', [DocumentController::class, 'perRatingIpcr'])->name('perRatingIpcr');

        Route::post('/update-order', [DocumentController::class, 'updateOrder'])->name('updateOrder');

        //Opcr
        Route::post('/create-opcr', [OpcrController::class, 'createOpcr'])->name('create-opcr');
        Route::post('/update-opcr-mfo', [OpcrController::class, 'updateOpcrMfo'])->name('update-opcr-mfo');
        Route::post('/create-opcr-mfo-data', [OpcrController::class, 'createOpcrMfoData'])->name('create-opcr-mfo-data');
        Route::post('/opcr-data', [OpcrController::class, 'opcrData'])->name('opcrData');
        Route::get('/opcrmfo-edit-ata/{id}', [OpcrController::class, 'opcrmfoEditData'])->name('opcrmfoEditData');
        Route::post('/opcrmfo-delete-data/{id}', [OpcrController::class, 'opcrmfoDeleteData'])->name('opcrmfoDeleteData');
        Route::get('/opcr-pdf/{prnumber}/{userid}/{category}', [OpcrController::class, 'opcrPdf'])->name('opcrPdf');
        Route::post('/assign-opcr', [OpcrController::class, 'assignOpcr'])->name('assignOpcr');
        Route::post('/update-rating/{prnumber}', [OpcrController::class, 'updateRatingStatus'])->name('updateRatingStatus');
        Route::get('/pdf/opcr/{prnumber}/{category}/{userid}', [OpcrController::class, 'generateOpcrPdf'])->name('generateOpcrPdf');
        
        Route::post('/update-opcr-stat', [DocumentFolderController::class, 'updateStat'])->name('updateStat');
    
        //Dpcr
        Route::post('/update-dpcr-mfo', [DpcrController::class, 'updateDpcrMfo'])->name('update-dpcr-mfo');
        Route::post('/create-dpcr-mfo-data', [DpcrController::class, 'createDpcrMfoData'])->name('create-dpcr-mfo-data');
        Route::post('/dpcr-data', [DpcrController::class, 'dpcrData'])->name('dpcrData');
        Route::get('/dpcrmfo-edit-data/{id}', [DpcrController::class, 'dpcrmfoEditData'])->name('dpcrmfoEditData');
        Route::post('/dpcrmfo-delete-data/{id}', [DpcrController::class, 'dpcrmfoDeleteData'])->name('dpcrmfoDeleteData');
        Route::get('/dpcr-pdf/{prnumber}/{userid}/{category}', [DpcrController::class, 'dpcrPdf'])->name('dpcrPdf');
        Route::post('/assign-dpcr', [DpcrController::class, 'assignDpcr'])->name('assignDpcr');  
        Route::get('/pdf/dpcr/{prnumber}/{empid}/{category}', [DpcrController::class, 'generateDpcrPdf'])->name('generateDpcrPdf');

        //Ipcr
        Route::post('/update-ipcr-mfo', [IpcrController::class, 'updateIpcrMfo'])->name('update-ipcr-mfo');
        Route::post('/create-ipcr-mfo-data', [IpcrController::class, 'createIpcrMfoData'])->name('create-ipcr-mfo-data');
        Route::post('/ipcr-data', [IpcrController::class, 'ipcrData'])->name('ipcrData');
        Route::get('/ipcrmfo-edit-data/{id}', [IpcrController::class, 'ipcrmfoEditData'])->name('ipcrmfoEditData');
        Route::post('/ipcrmfo-delete-data/{id}', [IpcrController::class, 'ipcrmfoDeleteData'])->name('ipcrmfoDeleteData');
        Route::get('/ipcr-pdf/{prnumber}/{userid}/{category}', [IpcrController::class, 'ipcrPdf'])->name('ipcrPdf');
        Route::get('/pdf/ipcr/{prnumber}/{empid}/{category}', [IpcrController::class, 'generateIpcrPdf'])->name('generateIpcrPdf');

        Route::post('/update-comment-status', [DpcrController::class, 'markAsRead'])->name('markAsRead');
        //Evidence
        Route::post('/upload-evidence', [EvidenceController::class, 'uploadEvidence'])->name('uploadEvidence');

        //Asignatories
        Route::post('/update-asignatories', [DocumentController::class, 'updateAsignatories'])->name('updateAsignatories');
    });

    Route::prefix('spms-set')->middleware('page.access:spms')->group(function() {
        //PR PMT
        Route::get('/{cat}', [SpmsPersonnelController::class, 'spmsPersonnlist'])->name('spmsPersonnlist');
        Route::post('/create', [SpmsPersonnelController::class, 'spmsPersonnCreate'])->name('spmsPersonnCreate');
        Route::get('/{cat}/{id}', [SpmsPersonnelController::class, 'spmsPersonnEdit'])->name('spmsPersonnEdit');
        Route::post('/update', [SpmsPersonnelController::class, 'spmsPersonnUpdate'])->name('spmsPersonnUpdate');
        Route::post('/delete', [SpmsPersonnelController::class, 'spmsPersonnDelete'])->name('spmsPersonnDelete');
    });

    //DEANS
    Route::prefix('deans')->middleware('page.access:spms')->group(function() {
        Route::get('/', [DeansController::class, 'deanlist'])->name('deanlist');
        Route::post('/create', [DeansController::class, 'deanCreate'])->name('deanCreate');
        Route::get('/edit/{id}', [DeansController::class, 'deanEdit'])->name('deanEdit');
        Route::post('/update', [DeansController::class, 'deanUpdate'])->name('deanUpdate');
        Route::post('/delete', [DeansController::class, 'deanDelete'])->name('deanDelete');
    });

    //PR SETTINGS
    Route::prefix('spms-mfo-settings')->middleware('page.access:spms')->group(function() {
        Route::get('/', [SpmsMfoPercentageController::class, 'mfoSettings'])->name('mfoSettings');
        Route::post('/mfo-setting-create', [SpmsMfoPercentageController::class, 'mfoSettingsCreate'])->name('mfoSettingsCreate');
        Route::get('/mfo-setting-edit/{id}', [SpmsMfoPercentageController::class, 'mfoSettingsEdit'])->name('mfoSettingsEdit');
        Route::post('/mfo-setting-update', [SpmsMfoPercentageController::class, 'mfoSettingsUpdate'])->name('mfoSettingsUpdate');
    });

    // DTR
    Route::prefix('dtr')->middleware('page.access:dtr')->group(function() {
        Route::get('/', [DtrController::class, 'dtrRead'])->name('dtr-read');
        Route::post('/', [DtrController::class, 'dtrSearch'])->name('dtrSearch');
        Route::get('/dtr-logs', [DtrController::class, 'dtrLogs'])->name('dtrLogs');
        Route::post('/dtr-logs', [DtrController::class, 'dtrLogs'])->name('dtrLogspost');
        Route::get('/dtr-log-pdf/{employeeId}/{dateFrom}/{dateTo}/{overtime?}', [DtrController::class, 'logDtrView'])->name('logDtrView');
        Route::get('/pdf', [DtrController::class, 'dtrPdf'])->name('dtr-pdf');
    });
    //DPIPOP
    
    Route::prefix('pr-form')->group(function() {
        Route::post('/get-formdata', [DpipopController::class, 'getFormData'])->name('getFormData');
    });

    // User
    Route::prefix('user')->group(function() {
        Route::get('/', [UserController::class, 'ulist'])->name('ulist');
        Route::post('/create', [UserController::class, 'uCreate'])->name('uCreate');
        Route::get('/edit/{id}', [UserController::class, 'uEdit'])->name('uEdit');
        Route::post('/update', [UserController::class, 'uUpdate'])->name('uUpdate');
        Route::post('/delete', [UserController::class, 'uDelete'])->name('uDelete');

        Route::get('/myaccount', [UserController::class, 'myAccount'])->name('myAccount');
    });

    // My Account
    Route::prefix('/myaccount')->group(function(){
        // Route::get('/', [MyAccountController::class, 'myAccount']) ->name('myAccount');
        // Route::post('/update-account', [MyAccountController::class, 'updateAccount']) ->name('updateAccount');
    }); 

    Route::prefix('career')->group(function () {
        Route::get('/', [JobHiringController::class, 'jlist'])->name('jlist');
        Route::post('/create', [JobHiringController::class, 'jCreate'])->name('jCreate');
        Route::get('/edit/{id}', [JobHiringController::class, 'jEdit'])->name('jEdit');
        Route::post('/update', [JobHiringController::class, 'jUpdate'])->name('jUpdate');
        Route::post('/delete', [JobHiringController::class, 'jDelete'])->name('jDelete');

        // optional extra route if applicants can apply directly
        Route::get('/applications', [MasterController::class, 'appList'])->name('appList');
        Route::get('/applications/report', [MasterController::class, 'applicationReport'])->name('applicationReport');
        Route::post('/applications/share', [ApplicationController::class, 'shareApplications'])->name('shareApplications');
        Route::post('/applications/share-toggle', [ApplicationController::class, 'toggleSharedApplications'])->name('toggleSharedApplications');
        Route::post('/applications/create', [ApplicationController::class, 'appCreate'])->name('appCreate');
        Route::post('/application/setCtrlNo', [ApplicationController::class, 'setCtrlNo'])->name('setCtrlNo');
        Route::get('/application/update-status', function () {
            return redirect()->route('viewAllApplication')
                ->with('error', 'Please update applicant status using the action buttons.');
        });
        Route::post('/application/update-status', [ApplicationController::class, 'updateStatus'])->name('updateStatus');

        //Jobs
        Route::get('/view-applications', [ApplicationController::class, 'viewAllApplication'])->name('viewAllApplication');
        Route::get('/view-application/{appid}', [ApplicationController::class, 'viewApplication'])->name('viewApplication');
        Route::post('/mark-forwarded/{appid}', [ApplicationController::class, 'markForwarded'])->name('markForwarded');

        //application-manual
        Route::post('/application-store', [ApplicationController::class, 'applicationStore'])->name('applicationStore');
        Route::post('/application-update', [ApplicationController::class, 'applicationUpdate'])->name('applicationUpdate');

        //ETE-Evaluation
        
    });

    Route::prefix('ete')->group(function () {
        Route::get('/ete-evaluations',[EteEvaluationController::class, 'eteEvaluationList'])->name('eteEvaluationList');
        Route::post('/ete-evaluations/store',[EteEvaluationController::class, 'eteEvaluationStore'])->name('eteEvaluationStore');
        Route::post('/ete-evaluations/{id}/delete',[EteEvaluationController::class, 'eteEvaluationDelete'])->name('eteEvaluationDelete');
        Route::get('/ete-evaluations/{id}',[EteEvaluationController::class, 'eteEvaluationShow'])->name('eteEvaluationShow');
        Route::get('/ete-evaluations/{id}/selected-consolidated',[EteEvaluationController::class, 'selectedApplicantConsolidated'])->name('eteSelectedApplicantConsolidated');
        Route::get('/ete-evaluations/{id}/applicant/{applicationId}/pdf',[EteEvaluationController::class, 'applicantEvaluationPdf'])->name('eteApplicantEvaluationPdf');
        Route::get('/ete-evaluations/{id}/rate',[EteEvaluationController::class, 'adminRating'])->name('eteAdminRating');
        Route::post('/ete-evaluations/rating/update-ajax',[EteEvaluationController::class, 'eteRatingUpdateAjax'])->name('eteRatingUpdateAjax');
        Route::post('/ete-evaluations/{id}/rating/copy',[EteEvaluationController::class, 'copyPreviousRating'])->name('eteCopyPreviousRating');
        Route::get('/ete-evaluations/{id}/consolidated',[EteEvaluationController::class, 'consolidatedScreen'])->name('eteConsolidatedScreen');
        Route::get('/ete-evaluations/{id}/consolidated-data',[EteEvaluationController::class, 'consolidatedData'])->name('eteConsolidatedData');
    });

    Route::prefix('interview')->group(function () {
        Route::get('/my-assignments', [InterviewEvaluationController::class, 'assignments'])->name('interviewAssignments');
        Route::get('/my-assignments/status', [InterviewEvaluationController::class, 'assignmentStatus'])->name('interviewAssignmentsStatus');
        Route::get('/evaluations/{id}/rate/{applicationId}/status', [InterviewEvaluationController::class, 'ratingStatus'])->name('interviewRatingStatus');
        Route::get('/position-locks', [InterviewEvaluationController::class, 'positionLockStates'])->name('interviewPositionLockStates');
        Route::get('/evaluations', [InterviewEvaluationController::class, 'index'])->name('interviewEvaluationList');
        Route::post('/evaluations/store', [InterviewEvaluationController::class, 'store'])->name('interviewEvaluationStore');
        Route::get('/evaluations/{id}/consolidated', [InterviewEvaluationController::class, 'consolidatedScreen'])->name('interviewConsolidatedScreen');
        Route::get('/evaluations/{id}/consolidated-data', [InterviewEvaluationController::class, 'consolidatedData'])->name('interviewConsolidatedData');
        Route::get('/evaluations/{id}/summary-rating', [InterviewEvaluationController::class, 'summaryRatingPdf'])->name('interviewSummaryRatingPdf');
        Route::get('/evaluations/{id}/panel-progress', [InterviewEvaluationController::class, 'panelProgress'])->name('interviewPanelProgress');
        Route::post('/evaluations/{id}/position/{applicationId}/lock', [InterviewEvaluationController::class, 'togglePositionLock'])->name('interviewPositionLock');
        Route::get('/evaluations/{id}/lock-status', [InterviewEvaluationController::class, 'lockStatus'])->name('interviewLockStatus');
        Route::get('/evaluations/{id}', [InterviewEvaluationController::class, 'show'])->name('interviewEvaluationShow');
        Route::post('/evaluations/{id}/candidate/{applicationId}/cast', [InterviewEvaluationController::class, 'cast'])->name('interviewCandidateCast');
        Route::post('/evaluations/{id}/candidate/{applicationId}/uncast', [InterviewEvaluationController::class, 'uncast'])->name('interviewCandidateUncast');
        Route::get('/evaluations/{id}/candidate/{applicationId}/assessment-report', [InterviewEvaluationController::class, 'assessmentReport'])->name('interviewCandidateAssessmentReport');
        Route::post('/evaluations/{id}/candidate/{applicationId}/panel', [InterviewEvaluationController::class, 'addApplicantPanel'])->name('interviewCandidatePanelAdd');
        Route::post('/evaluations/{id}/candidate/{applicationId}/panel/{employeeId}/remove', [InterviewEvaluationController::class, 'removeApplicantPanel'])->name('interviewCandidatePanelRemove');
        Route::post('/evaluations/{id}/panel/{employeeId}/chairman', [InterviewEvaluationController::class, 'setPanelChairman'])->name('interviewPanelSetChairman');
        Route::get('/evaluations/{id}/rate/{applicationId?}', [InterviewEvaluationController::class, 'rate'])->name('interviewRatingForm');
        Route::post('/evaluations/{id}/rate/{applicationId}', [InterviewEvaluationController::class, 'saveRating'])->name('interviewRatingSave');
        Route::post('/evaluations/{id}/rate/{applicationId}/copy', [InterviewEvaluationController::class, 'copyPreviousRating'])->name('interviewRatingCopy');
        Route::post('/evaluations/{id}/delete', [InterviewEvaluationController::class, 'destroy'])->name('interviewEvaluationDelete');
    });

    // Employee
    Route::prefix('employees')->group(function() {
        Route::get('/', [EmployeeController::class, 'emp_list'])->name('emp_list')->middleware('page.access:employees');
        Route::get('/add', [EmployeeController::class, 'empAdd'])->name('empAdd')->middleware('page.access:employees');
        Route::get('/generate', [EmployeeController::class, 'genEmp'])->name('genEmp')->middleware('page.access:employees');

        Route::post('/create', [EmployeeController::class, 'empCreate'])->name('empCreate')->middleware('page.access:employees');
        // Employees edit their own profile here; own.records keeps them to their own record.
        Route::post('/update-profile/{id}', [EmployeeController::class, 'updateProfilePicture'])->name('updateProfilePicture')->middleware(['page.access:employees', 'own.records']);
        Route::post('/update', [EmployeeController::class, 'empUpdate'])->name('empUpdate')->middleware('page.access:employees');
        Route::post('/employee-update', [EmployeeController::class, 'employeeUpdate'])->name('employeeUpdate')->middleware('own.records'); // per-field access is checked in employeeUpdate
        Route::post('/toggle-acct-stat', [EmployeeController::class, 'toggleAcctStat'])->name('toggleAcctStat')->middleware('page.access:employees');
        Route::post('/official-time/{empid}', [EmployeeController::class, 'OfficialTimeRead'])->name('OfficialTimeRead')->middleware('page.access:employees');
        Route::post('/official-time-create', [EmployeeController::class, 'OfficialTimeCreate'])->name('OfficialTimeCreate')->middleware('page.access:employees');
        Route::get('/emp-qr', [EmployeeController::class, 'empQr'])->name('empQr')->middleware('page.access:employees');

        Route::post('/delete/{id}', [EmployeeController::class, 'empDelete'])->name('empDelete')->middleware('page.access:employees');
    });
    
    Route::prefix('tardiness')->middleware('page.access:dtr')->group(function(){
        Route::get('/data', [TirednessController::class, 'readTiredness'])->name('readTiredness');
        Route::post('/data', [TirednessController::class, 'readTiredness'])->name('tirednessSearch');
        Route::get('/pdf/{employeeId}/{month}', [TirednessController::class, 'pdfTirednes'])->name('pdfTirednes');
    });

    Route::prefix('pending')->group(function(){
        Route::get('/president-options', [LeavePresidentAssignmentController::class, 'options'])->name('pending.president-options');
        Route::post('/leave/{leaveApplication}/president', [LeavePresidentAssignmentController::class, 'update'])->name('pending.leave-president.update');
        // Consolidated SUCPRES download; declared before the /{type}/{cat?} catch-all.
        Route::get('/sucpres-export/ids', [SucpresLeaveExportController::class, 'ids'])->name('pending.sucpres-export.ids');
        Route::post('/sucpres-export/prepare', [SucpresLeaveExportController::class, 'prepare'])->name('pending.sucpres-export.prepare');
        Route::post('/sucpres-export/merge', [SucpresLeaveExportController::class, 'merge'])->name('pending.sucpres-export.merge');
        Route::get('/sucpres-export/download/{token}', [SucpresLeaveExportController::class, 'download'])->name('pending.sucpres-export.download');
        Route::get('/{type}/{cat?}', [PendingController::class, 'readPending'])->name('readPending');
        Route::post('/undo/{id?}', [PendingController::class, 'leaveUndo'])->name('pendingLeaveUndo');
    });
    
    //pds
    Route::prefix('pds')->middleware(['page.access:employees', 'own.records'])->group(function() {
        Route::get('/', [PdsController::class, 'empPDS'])->name('empPDS');  
        Route::get('/generate/{id?}', [PdsController::class, 'generatepds'])->name('generatepds');
        Route::get('/attachment/{id?}', [PdsController::class, 'genpdsAtthachment'])->name('genpdsAtthachment');
        
        //personal Info
        Route::get('personal-info/{id}', [EmployeeController::class, 'PDS'])->name('PDS');   

        //family background
        Route::get('/family-bg/{id?}', [FamilybgController::class, 'familybg'])->name('familybg');
        Route::post('/update-child', [FamilyBgController::class, 'updateChild'])->name('update-child');
        Route::post('/familybg-update', [FamilyBgController::class, 'familyBgUpdate'])->name('familyBgUpdate');
        Route::post('/familybg-update-array', [FamilyBgController::class, 'familyBgUpdateArray'])->name('familyBgUpdateArray');
        
        //Educational Background
        Route::get('/educ-bg/{id?}', [EducBgController::class, 'educbg'])->name('educbg');
        Route::post('/update-educ-child', [EducBgController::class, 'updateEducChild'])->name('updateEducChild');
        Route::post('/educbg-update', [EducBgController::class, 'educBgUpdate'])->name('educBgUpdate');
        Route::post('/educbg-update-array', [EducBgController::class, 'educBgUpdateArray'])->name('educBgUpdateArray');

        Route::post('/graduate-studies-update', [EducBgController::class, 'graduateStudiesUpdate'])->name('graduateStudiesUpdate');
        Route::post('/educbg-update-graduate-array', [EducBgController::class, 'educBgUpdateGraduateArray'])->name('educBgUpdateGraduateArray');

        //Eligibility
        Route::get('/eligibility/{id?}', [EligibilityController::class, 'eligibility'])->name('eligibility');
        Route::post('/eligibility-create', [EligibilityController::class, 'eligibilityCreate'])->name('eligibilityCreate');
        Route::get('/eligibility-edit/{id?}/{eid}', [EligibilityController::class, 'eligibilityEdit'])->name('eligibilityEdit');
        Route::post('/eligibility-update/{id}', [EligibilityController::class, 'eligibilityUpdate'])->name('eligibilityUpdate');
        Route::post('/eligibility-delete/{id}', [EligibilityController::class, 'eliDelete'])->name('eliDelete');
        Route::post('/eligibility-approve/{id}', [EligibilityController::class, 'eliApprove'])->name('eliApprove');
        Route::post('/eligibility-cancel', [EligibilityController::class, 'eliCancel'])->name('eliCancel');

        //Work-experience
        Route::get('/work-experience/{id?}', [WorkExperienceController::class, 'workexperience'])->name('work-experience');
        Route::post('/work-experience-create', [WorkExperienceController::class, 'workexperienceCreate'])->name('workexperienceCreate');
        Route::get('/work-experience-edit/{id?}/{eid}', [WorkExperienceController::class, 'workexperienceEdit'])->name('workexperienceEdit');
        Route::post('/work-experience-update/{id}', [WorkExperienceController::class, 'workexperienceUpdate'])->name('workexperienceUpdate');
        Route::post('/work-experience-delete/{id}', [WorkExperienceController::class, 'workDelete'])->name('workDelete');
        Route::post('/work-experience-approve/{id}', [WorkExperienceController::class, 'expApprove'])->name('expApprove');
        Route::post('/work-experience-cancel', [WorkExperienceController::class, 'workexperienceCancel'])->name('workexperienceCancel');

        //Voluntary-works
        Route::get('/voluntary-work/{id?}', [VoluntaryWorkController::class, 'voluntaryworks'])->name('voluntary-work');
        Route::post('/voluntary-work-create', [VoluntaryWorkController::class, 'voluntaryworksCreate'])->name('voluntaryworksCreate');
        Route::get('/voluntary-work-edit/{id?}/{eid}', [VoluntaryWorkController::class, 'voluntaryworksEdit'])->name('voluntaryworksEdit');
        Route::post('/voluntary-work-update/{id}', [VoluntaryWorkController::class, 'voluntaryworksUpdate'])->name('voluntaryworksUpdate');
        Route::post('/voluntary-work-delete/{id}', [VoluntaryWorkController::class, 'voluntaryworkDelete'])->name('voluntaryworkDelete');
        Route::post('/voluntary-work-approve/{id}', [VoluntaryWorkController::class, 'voluntaryworksApprove'])->name('voluntaryworksApprove');
        Route::post('/voluntary-work-cancel', [VoluntaryWorkController::class, 'voluntaryworksCancel'])->name('voluntaryworksCancel');

        //Learning-development
        Route::get('/learning-dev/{id?}', [LearningDevController::class, 'learningdev'])->name('learning-dev');
        Route::post('/learning-dev-create', [LearningDevController::class, 'learningdevCreate'])->name('learningdevCreate');
        Route::get('/learning-dev-edit/{id?}/{eid}', [LearningDevController::class, 'learningdevEdit'])->name('learningdevEdit');
        Route::post('/learning-dev-update/{id}', [LearningDevController::class, 'learningdevUpdate'])->name('learningdevUpdate');
        Route::post('/learning-dev-delete/{id}', [LearningDevController::class, 'learningdevDelete'])->name('learningdevDelete');
        Route::post('/learning-dev-approve/{id}', [LearningDevController::class, 'learningdevApprove'])->name('learningdevApprove');
        Route::post('/learning-dev-cancel', [LearningDevController::class, 'learningdevCancel'])->name('learningdevCancel');

        //Other Information
        Route::get('/other-info/{id?}', [OtherInfoController::class, 'otherInfo'])->name('otherInfo');
        Route::post('/update-child-oi', [OtherInfoController::class, 'updateChild'])->name('update-child-oi');
        Route::post('/otherinfo-update', [OtherInfoController::class, 'otherInfoUpdate'])->name('otherInfoUpdate');
        Route::post('/otherInfo-update-array', [OtherInfoController::class, 'otherInfoUpdateArray'])->name('otherInfoUpdateArray');

        //Other Information Question
        Route::get('/info-question/{id?}', [InfoQuestionController::class, 'infoQuestion'])->name('infoQuestion');
        Route::post('/update-info-question', [InfoQuestionController::class, 'update'])->name('update.info.question');
        
        //References
        Route::get('/references/{id?}', [PdsReferencesController::class, 'references'])->name('references');
        Route::post('/update-references', [PdsReferencesController::class, 'update'])->name('update.references');

        //Government ID
        Route::get('/government-id/{id?}', [GovIdController::class, 'govids'])->name('govids'); 
        Route::post('/update-govids', [GovIdController::class, 'update'])->name('update.govids');
        
        //Signature
        Route::get('/signature/{id?}', [PdsController::class, 'signature'])->name('signature');
        Route::post('/upload-signature/{id?}', [PdsController::class, 'uploadSignature'])->name('uploadSignature');
    });
    
    // Announcements (Administrators; HR Administrators when granted in User Management)
    Route::prefix('announcements')->middleware('page.access:announcements')->group(function() {
        Route::get('/', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::patch('/{announcement}/visibility', [AnnouncementController::class, 'toggle'])->name('announcements.toggle');
        Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // Office
    Route::prefix('office')->middleware('page.access:offices')->group(function() {
        Route::get('/', [OfficeController::class, 'officeList'])->name('officeList');
        Route::post('/create', [OfficeController::class, 'officeCreate'])->name('officeCreate');
        Route::get('/edit/{id}', [OfficeController::class, 'officeEdit'])->name('officeEdit');
        Route::post('/update', [OfficeController::class, 'officeUpdate'])->name('officeUpdate');
        Route::post('/delete/{id}', [OfficeController::class, 'officeDelete'])->name('officeDelete');
    });

    //Address
    Route::prefix('/address')->group(function() {
        Route::get('/provinces/{regionId}', [AddressController::class, 'getProvinces'])->name('getProvinces');
        Route::get('/cities/{provinceId}', [AddressController::class, 'getCities'])->name('getCities');
        Route::get('/barangays/{cityId}', [AddressController::class, 'getBarangays'])->name('getBarangays');
    }); 

    // Calendar
    Route::prefix('events')->middleware('page.access:events')->group(function() {
        Route::get('/list', [CalendarController::class, 'eventRead'])->name('eventRead');
        Route::get('/show', [CalendarController::class, 'eventShow'])->name('eventShow');
        // Route::post('/create', [CalendarController::class, 'eventCreate'])->name('eventCreate');
        Route::get('/edit/{id}', [CalendarController::class, 'eventEdit'])->name('eventEdit');
        Route::post('/update', [CalendarController::class, 'eventUpdate'])->name('eventUpdate');
        Route::post('/delete/{id}', [CalendarController::class, 'eventDelete'])->name('eventDelete');
    });
    
    //Leave-Credits
    Route::prefix('leaves')->middleware('page.access:leave')->group(function() {
        Route::get('/{id?}', [LeaveCreditController::class, 'leavesRead'])->name('leavesRead');
        Route::post('/leaves-create', [LeaveCreditController::class, 'leavesCreate'])->name('leavesCreate');
        Route::post('/leaves-deduct', [LeaveCreditController::class, 'leavescreditDeduct'])->name('leavescreditDeduct');
        Route::post('/leaves-deduct-update', [LeaveCreditController::class, 'leavescreditDeductUpdate'])->name('leavescreditDeductUpdate');
        Route::post('/leaves-edit/{id}', [LeaveCreditController::class, 'leavesEdit'])->name('leavesEdit');
        Route::post('/leaves-update', [LeaveCreditController::class, 'leavesUpdate'])->name('leavesUpdate');
        Route::post('/delete/{id}/{empid}', [LeaveCreditController::class, 'leavesDelete'])->name('leavesDelete');  
    });

    //Notification
    Route::prefix('notification')->group(function() {
        // Route::get('/load/{page}', [NotificationController::class, 'loadMore'])->name('notificationload');
        Route::get('/load', [NotificationController::class, 'loadMore'])->name('notificationload');
        Route::get('/update-notif/{menid}/{lappid}/{menu}', [NotificationController::class, 'updateNotif'])->name('updateNotif');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
        Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe')->middleware('throttle:30,1');
        Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe')->middleware('throttle:30,1');
        Route::post('/push/test', [PushSubscriptionController::class, 'test'])->name('push.test')->middleware('throttle:5,1');
    });

    // leave
    Route::prefix('leave')->middleware('page.access:leave')->group(function() {
        Route::get('/', [LeaveCreditController::class, 'leavesReadEmp'])->name('leavesReadEmp');
        Route::post('/create', [LeaveApplicationController::class, 'LeaveAppCreate'])->name('LeaveAppCreate');
Route::post('/cto/create', [\App\Http\Controllers\CtoApplicationController::class, 'create'])->name('ctoCreate');
Route::post('/cto/{leaveApplication}/decide', [\App\Http\Controllers\CtoApplicationController::class, 'decide'])->name('ctoDecide');
        
        Route::get('/status/{id?}', [LeaveApplicationController::class, 'leaveStatus'])->name('leaveStatus');
        Route::post('/leave-wpay', [LeaveApplicationController::class, 'leaveWpay'])->name('leaveWpay');
        Route::post('/approve', [LeaveApplicationController::class, 'leaveApprove'])->name('leaveApprove');
        Route::post('/approve-pres', [LeaveApplicationController::class, 'leaveApprovePres'])->name('leaveApprovePres');
        Route::post('/dis-approve', [LeaveApplicationController::class, 'leaveDisapprove'])->name('leaveDisapprove');
        Route::post('/cancel-approved', [LeaveApplicationController::class, 'leaveCancelApproved'])->name('leaveCancelApproved');
        Route::get('/preview-leave/{id}', [LeaveApplicationController::class, 'previewLeave'])->name('previewLeave');   
        Route::post('/leave-live/{id?}', [LeaveApplicationController::class, 'leaveLive'])->name('leaveLive');
        Route::get('/history/{id?}', [LeaveApplicationController::class, 'historyRead'])->name('historyRead');
        Route::get('/card-pdf', [LeaveCardController::class, 'leaveCardPdf'])->name('leaveCardPdf');
        Route::get('/card/{id?}', [LeaveCardController::class, 'leaveCard'])->name('leaveCard');
        Route::post('/return/{id?}', [LeaveApplicationController::class, 'leaveReturn'])->name('leaveReturn');

        Route::post('/undo/{id?}', [LeaveApplicationController::class, 'leaveUndo'])->name('leaveUndo');
        
        Route::post('/cacelLeave/{id}', [LeaveApplicationController::class, 'cancelLeave'])->name('cancelLeave');
        
        Route::post('/get-pdf-path', [LeaveApplicationController::class, 'getPdfPath'])->name('getPdfPath');
        
        Route::post('/leaves-report', [LeaveApplicationController::class, 'leaveReport'])->name('leaveReport');
    });
    
    // events
    Route::prefix('event')->middleware('page.access:events')->group(function() {
        Route::get('/', [EventController::class, 'eventIndex'])->name('eventIndex');
        Route::post('/create', [EventController::class, 'eventCreate'])->name('eventCreate');
        Route::get('/event-json', [EventController::class, 'eventShow'])->name('eventJson');
        Route::post('/update', [EventController::class, 'eventUpdate'])->name('eventUpdateSave');
        Route::post('/delete/{id}', [EventController::class, 'eventDestroy'])->name('eventDestroy');
        Route::get('/reports', [EventController::class, 'showReport'])->name('showReport');
        Route::post('/reports', [EventController::class, 'searchReport'])->name('searchReport');
        Route::get('/reports-generate/{eventid}/{campusid}/{statusid}', [EventController::class, 'reportGenrate'])->name('reportGenrate');
    });

    Route::get('/settings', [MasterController::class, 'systemSetting'])->name('settings')->middleware('page.access:settings');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/options', [AuditLogController::class, 'options'])->name('audit-logs.options');
    Route::patch('/settings', [MasterController::class, 'updateSettings'])->name('settings.update')->middleware('page.access:settings');
    Route::patch('/settings/maintenance', [MasterController::class, 'updateMaintenance'])->name('settings.maintenance.update')->middleware('page.access:settings');
    Route::post('/logout', [MasterController::class, 'logout'])->name('logout');

    // Contract of Services
    Route::prefix('contracts')->name('contracts.')->middleware('page.access:contracts')->group(function() {
        Route::get('/', [ContractPeriodController::class, 'index'])->name('index');
        Route::post('/', [ContractPeriodController::class, 'store'])->name('store');
        Route::get('/{period}', [ContractPeriodController::class, 'show'])->name('show')->whereNumber('period');
        Route::post('/{period}/update', [ContractPeriodController::class, 'update'])->name('update')->whereNumber('period');
        Route::post('/{period}/close', [ContractPeriodController::class, 'close'])->name('close')->whereNumber('period');
        Route::post('/{period}/employees', [EmployeeContractController::class, 'store'])->name('employees.store')->whereNumber('period');
        Route::get('/{period}/download-all', [EmployeeContractController::class, 'downloadAll'])->name('downloadAll')->whereNumber('period');
        Route::post('/{period}/download-selected', [EmployeeContractController::class, 'downloadSelected'])->name('downloadSelected')->whereNumber('period');
        Route::post('/contract/{contract}/update', [EmployeeContractController::class, 'update'])->name('contract.update')->whereNumber('contract');
        Route::post('/contract/{contract}/sign', [EmployeeContractController::class, 'sign'])->name('contract.sign')->whereNumber('contract');
        Route::post('/contract/{contract}/cancel', [EmployeeContractController::class, 'cancel'])->name('contract.cancel')->whereNumber('contract');
        Route::post('/contract/{contract}/remove', [EmployeeContractController::class, 'destroy'])->name('contract.remove')->whereNumber('contract');
        Route::get('/contract/{contract}/download', [EmployeeContractController::class, 'download'])->name('contract.download')->whereNumber('contract');
    });
});

// CPSU ONE one-click sign-in (docs/CPSU-ONE-SSO-PREREQUISITE.md, Part B)
require __DIR__.'/cpsu-one.php';
