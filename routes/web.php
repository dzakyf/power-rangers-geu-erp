<?php

use App\Http\Controllers\ExpenditureController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Partner\ListsController as PartnerListsController;

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\HelperController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Credential\CredentialRoleController;
use App\Http\Controllers\Credential\CredentialUserController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OperationalController;
use App\Http\Controllers\CNS\VesselScheduleController;
use App\Http\Controllers\CNS\ShipmentInstructionController;
use App\Http\Controllers\CNS\FinalShipmentInstructionController;
use App\Http\Controllers\CNS\MasterCompanyController;
use App\Http\Controllers\CNS\MasterSupplierController;
use App\Http\Controllers\CNS\MasterConsigneeController;
use App\Http\Controllers\CNS\StuffingController as CNSStuffingController;
use App\Http\Controllers\CNS\StuffingMonitoringController as CNSStuffingMonitoringController;
use App\Http\Controllers\CNS\PackingListController as CNSPackingListController;
use App\Http\Controllers\CNS\CommercialInvoiceController as CNSCommercialInvoiceController;
use App\Http\Controllers\CNS\WeightBridgeTicketController as CNSWeightBridgeTicketController;
use App\Http\Controllers\CNS\CertificateOfOriginController as CNSCertificateOfOriginController;
use App\Http\Controllers\CNS\DeliveryNoteController as CNSDeliveryNoteController;
use App\Http\Controllers\CNS\SustainabilityDeclarationController as CNSSustainabilityDeclarationController;
use App\Http\Controllers\CNS\SalesOrderController as CNSSalesOrderController;
use App\Http\Controllers\CNS\PurchaseRequestController as CNSPurchaseRequestController;
use App\Http\Controllers\CNS\PurchaseOrderController as CNSPurchaseOrderController;
use App\Http\Controllers\CNS\QualityController;
use App\Http\Controllers\CNS\BuyerContractController;
use App\Http\Controllers\CNS\NonUcoSupplierController;
use App\Http\Controllers\CNS\AnnexVIIController as CNSAnnexVIIController;
use App\Http\Controllers\CNS\ISCCTraceabilityController;
use App\Http\Controllers\CNS\ExportVolumeDashboardController;
use App\Http\Controllers\CNS\DrainAdjustmentController;
use App\Http\Controllers\CNS\InboundAdjustmentController;
use App\Http\Controllers\CNS\CustomerKycController;
use App\Http\Controllers\CNS\CnsRoleController;
use App\Http\Controllers\CNS\CnsUserController;
use App\Http\Controllers\CNS\OfferingLetterController;
use App\Http\Controllers\CNS\FinalShippingInstructionController;
use App\Http\Controllers\CNS\ShippingInstructionController;
use App\Http\Controllers\CNS\UpcomingInboundController;
use App\Http\Controllers\CNS\KemasanInventoryController;
use App\Http\Controllers\CNS\TankDrainingController;
use App\Http\Controllers\CNS\MasterKemasanController;
use App\Http\Controllers\CNS\MasterTankController;
use App\Http\Controllers\CNS\FlexibagInventoryController as CNSFlexibagInventoryController;
use App\Http\Controllers\CNS\GoodsReceiptController;
use App\Http\Controllers\CNS\NonUcoInventoryController;
use App\Http\Controllers\CNS\ExportChecklistController as CNSExportChecklistController;
use App\Http\Controllers\CNS\ShipmentCostAllocationController as CNSShipmentCostAllocationController;
use App\Http\Controllers\CNS\ProductAllocationController;
use App\Http\Controllers\CNS\SalesForecastController;
use App\Http\Controllers\CNS\MasterQcParameterController;
use App\Http\Controllers\CNS\OpsPlanningController;
use App\Http\Controllers\CNS\IsccAuditCalendarController;
use App\Http\Controllers\CNS\IsccDocumentChecklistController;
use App\Http\Controllers\CNS\SupplierSustainabilityRegistryController;
use App\Http\Controllers\CNS\GeolocationSupplierMappingController;
use App\Http\Controllers\CNS\SupplierDeclarationTrackingController;
use App\Http\Controllers\CNS\SustainabilityRiskAssessmentController;
use App\Http\Controllers\CNS\EvidenceFileStorageController;
use App\Http\Controllers\CNS\MassBalanceController;
use App\Http\Controllers\Finance\ExportInvoicingController;
use App\Http\Controllers\HCGA\MasterApprovalController as HCGAMasterApprovalController;
use App\Http\Controllers\HCGA\MasterWorkCalendarController as HCGAMasterWorkCalendarController;
use App\Http\Controllers\HCGA\EmploymentFormController as HCGAEmploymentFormController;
use App\Http\Controllers\HCGA\TrainingController as HCGATrainingController;
use App\Http\Controllers\HCGA\TnaController as HCGATnaController;
use App\Http\Controllers\HCGA\TrainingProgramController as HCGATrainingProgramController;
use App\Http\Controllers\HCGA\TrainingTrainerController as HCGATrainingTrainerController;
use App\Http\Controllers\HCGA\TrainingEvaluationController as HCGATrainingEvaluationController;
use App\Http\Controllers\HCGA\TrainingSummaryController as HCGATrainingSummaryController;
use App\Http\Controllers\HCGA\TrainingCoachingController as HCGATrainingCoachingController;
use App\Http\Controllers\HCGA\RequisitionController as HCGARequisitionController;
use App\Http\Controllers\HCGA\RecruitmentController as HCGARecruitmentController;
use App\Http\Controllers\HCGA\RecruitmentStageController as HCGARecruitmentStageController;
use App\Http\Controllers\HCGA\PsikotestController as HCGAPsikotestController;
use App\Http\Controllers\HCGA\TechnicalTestController as HCGATechnicalTestController;
use App\Http\Controllers\HCGA\McuController as HCGAMcuController;
use App\Http\Controllers\HCGA\OfferingController as HCGAOfferingController;
use App\Http\Controllers\HCGA\InterviewController as HCGAInterviewController;
use App\Http\Controllers\HCGA\CandidateAnalysisController as HCGACandidateAnalysisController;
use App\Http\Controllers\HCGA\RecruitmentNewSubmitController as HCGARecruitmentNewSubmitController;
use App\Http\Controllers\HCGA\RecruitmentManagementController as HCGARecruitmentManagementController;
use App\Http\Controllers\HCGA\RecruitmentCandidateBatchController as HCGARecruitmentCandidateBatchController;
use App\Http\Controllers\HCGA\MasterKodeposController as HCGAMasterKodeposController;
use App\Http\Controllers\HCGA\OnboardingController as HrgaOnboardingController;
use App\Http\Controllers\HCGA\ProcurementController as HCGAProcurementController;
use App\Http\Controllers\HCGA\ProcurementApprovalController as HCGAProcurementApprovalController;
use App\Http\Controllers\HCGA\AssetFixingController as HCGAAssetFixingController;
use App\Http\Controllers\HCGA\AssetFixingApprovalController as HCGAAssetFixingApprovalController;
use App\Http\Controllers\HCGA\ApprovalInboxController as HCGAApprovalInboxController;
use App\Http\Controllers\HCGA\ApprovalPolicyController as HCGAApprovalPolicyController;
use App\Http\Controllers\HCGA\ApprovalPositionController as HCGAApprovalPositionController;
use App\Http\Controllers\HCGA\ApprovalDelegationController as HCGAApprovalDelegationController;
use App\Http\Controllers\HCGA\SppdController as HCGASppdController;
use App\Http\Controllers\HCGA\SppdApprovalController as HCGASppdApprovalController;
use App\Http\Controllers\HCGA\MasterSppdRegulationController as HCGAMasterSppdRegulationController;
use App\Http\Controllers\HCGA\StatusChangeController as HCGAStatusChangeController;
use App\Http\Controllers\HCGA\SettlementController as HCGASettlementController;
use App\Http\Controllers\HCGA\SettlementApprovalController as HCGASettlementApprovalController;
use App\Http\Controllers\HCGA\ReimbursementController as HCGAReimbursementController;
use App\Http\Controllers\HCGA\ReimbursementApprovalController as HCGAReimbursementApprovalController;
use App\Http\Controller\Accounting\MasterOfficeController;
use App\Http\Controllers\HCGA\VehicleMaintenanceController as HCGAVehicleMaintenanceController;
use App\Http\Controllers\HCGA\VehicleMaintenanceApprovalController as HCGAVehicleMaintenanceApprovalController;
use App\Http\Controllers\HCGA\PermitLicenseController as HCGAPermitLicenseController;
use App\Http\Controllers\HCGA\EmailSettingsController as HCGAEmailSettingsController;
use App\Http\Controllers\HCGA\AnnouncementCmsController as HCGAAnnouncementCmsController;
use App\Http\Controllers\HCGA\AnnouncementMobileController as HCGAAnnouncementMobileController;
use App\Http\Controllers\HCGA\StorageManagementController as HCGAStorageManagementController;
use App\Http\Controllers\HCGA\CompanyGuidelineCmsController as HCGACompanyGuidelineCmsController;
use App\Http\Controllers\HCGA\MobilePortalController as HCGAMobilePortalController;
use App\Http\Controllers\HCGA\MobilePayslipController as HCGAMobilePayslipController;
use App\Http\Controllers\HCGA\CompanyGuidelineMobileController as HCGACompanyGuidelineMobileController;
use App\Http\Controllers\HCGA\Performance\PerformanceKpiController as HCGAPerformanceKpiController;
use App\Http\Controllers\HCGA\Performance\PerformancePeriodController as HCGAPerformancePeriodController;
use App\Http\Controllers\HCGA\Performance\PerformanceReviewController as HCGAPerformanceReviewController;
use App\Http\Controllers\HCGA\Performance\PerformanceCompetencyController as HCGAPerformanceCompetencyController;
use App\Http\Controllers\HCGA\Performance\PerformancePipController as HCGAPerformancePipController;

use App\Http\Controllers\HCGA\GA\TicketController as HCGAGaTicketController;
use App\Http\Controllers\HCGA\GA\ItTicketController as HCGAGaItTicketController;
use App\Http\Controllers\HCGA\GA\ItMaintenanceController as HCGAGaItMaintenanceController;
use App\Http\Controllers\HCGA\GA\ItTicketCategoryController as HCGAGaItTicketCategoryController;
use App\Http\Controllers\HCGA\GA\WorkOrderController as HCGAGaWorkOrderController;
use App\Http\Controllers\HCGA\GA\TicketMasterController as HCGAGaTicketMasterController;
use App\Http\Controllers\HCGA\GA\QrPointController as HCGAGaQrPointController;
use App\Http\Controllers\HCGA\GA\InventoryController as HCGAGaInventoryController;
use App\Http\Controllers\HCGA\GA\RoomBookingController as HCGAGaRoomBookingController;
use App\Http\Controllers\HCGA\GA\SecurityController as HCGAGaSecurityController;
use App\Http\Controllers\HCGA\GA\CleaningController as HCGAGaCleaningController;
use App\Http\Controllers\HCGA\AssetMovingController as HCGAAssetMovingController;
use App\Http\Controllers\HCGA\AssetMovingApprovalController as HCGAAssetMovingApprovalController;
use App\Http\Controllers\HCGA\AssetIncomingController as HCGAAssetIncomingController;
use App\Http\Controllers\HCGA\AssetIncomingApprovalController as HCGAAssetIncomingApprovalController;
use App\Http\Controllers\HCGA\AssetListController as HCGAAssetListController;
use App\Http\Controllers\HCGA\AssetHandoverController as HCGAAssetHandoverController;
use App\Http\Controllers\HCGA\AssetHandoverApprovalController as HCGAAssetHandoverApprovalController;
use App\Http\Controllers\HCGA\AssetHandoverReturnedController as HCGAAssetHandoverReturnedController;
use App\Http\Controllers\HCGA\AssetHandoverReturnedApprovalController as HCGAAssetHandoverReturnedApprovalController;
use App\Http\Controllers\HCGA\AssetDispossalController as HCGAAssetDispossalController;
use App\Http\Controllers\HCGA\AssetDispossalApprovalController as HCGAAssetDispossalApprovalController;
use App\Http\Controllers\HCGA\VehicleOperationsController as HCGAVehicleOperationsController;
use App\Http\Controllers\HCGA\VehicleManagementController as HCGAVehicleManagementController;
use App\Http\Controllers\HCGA\AssetMaintenanceScheduleController as HCGAAssetMaintenanceScheduleController;
use App\Http\Controllers\HCGA\AssetTicketingController as HCGAAssetTicketingController;
use App\Http\Controllers\HCGA\CarRentController as HCGACarRentController;
use App\Http\Controllers\HCGA\OrganizationChartController as HCGAOrganizationChartController;

use App\Http\Controllers\Finance\CostManagementController;
use App\Http\Controllers\Finance\FinanceApprovalController;
use App\Http\Controllers\Partner\SalesController as PartnerSalesController;
use App\Http\Controllers\Partner\UCOController as UCOLogisticController;
use App\Http\Controllers\Partner\TrainingController as PartnerTrainingController;
use App\Http\Controllers\Partner\ChatListController as PartnerChatListController;
use App\Http\Controllers\Partner\MasterSOPController as PartnerMasterSOPController;
use App\Http\Controllers\Partner\MasterMaterialController as PartnerMasterMaterialController;
use App\Http\Controllers\Partner\MasterSatisficationController as PartnerMasterSatisficationController;
use App\Http\Controllers\Partner\MasterAuditController as PartnerMasterAuditController;
use App\Http\Controllers\Partner\MasterTrainingController as PartnerMasterTrainingController;
use App\Http\Controllers\Partner\TicketController as PartnerTicketController;
use App\Http\Controllers\Partner\AnnouncementController as PartnerAnnouncementController;
use App\Http\Controllers\Partner\BusinessFacilityController as PartnerBusinessFacilityController;
use App\Http\Controllers\Partner\FacilityController as PartnerFacilityController;
use App\Http\Controllers\Partner\AssetManagementController as PartnerAssetManagementController;
use App\Http\Controllers\Partner\LeadsController;
use App\Http\Controllers\Partner\MasterDataController;
use App\Http\Controllers\Partner\OrderEquipmentController as PartnerOrderEquipmentController;
use App\Http\Controllers\Partner\WarehouseController as PartnerWarehouseController;
use App\Http\Controllers\Partner\WarehouseOpenController as PartnerWarehouseOpenController;
use App\Http\Controllers\Partner\PartnerRegistrationController;
use App\Http\Controllers\Partner\WarehouseMonitoringController as PartnerWarehouseMonitoringController;
use App\Http\Controllers\Partner\MasterStockPriceController as PartnerMasterStockPriceController;
use App\Http\Controllers\Partner\WarehouseStockRequestController as PartnerWarehouseStockRequestController;
use App\Http\Controllers\Partner\WarehouseJournalController as PartnerWarehouseJournalController;
use App\Http\Controllers\Partner\WarehouseStockOpnameController as PartnerWarehouseStockOpnameController;
use App\Http\Controllers\Partner\WarehouseJournalSummaryController as PartnerWarehouseJournalSummaryController;
use App\Http\Controllers\Partner\WarehouseAuditController as PartnerWarehouseAuditController;
use App\Http\Controllers\Partner\ProfitSharingController as PartnerProfitSharingController;
use App\Http\Controllers\Partner\ValuationController as PartnerValuationController;
use App\Http\Controllers\Partner\WarehouseCorrectiveController as PartnerWarehouseCorrectiveController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ProjectionProfitController;
use App\Http\Controllers\RenewalController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\UploaderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProcurementController; //tambahan ricko
use App\Http\Controllers\SupplierController; //tambahan ricko

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('partner-early-registration', function () {
    return view('partner.leads');
});

Route::get('open-recruitment-employee', function () {
    $requisitions = \Illuminate\Support\Facades\DB::table('requisition')
        ->where('Status', 'APPROVED')
        ->orderBy('ID', 'DESC')
        ->get();
    return view('humanresources.recruitment.recruitment-new-open', [
        'requisitions' => $requisitions,
        'publicLocation' => 'GEU-HO',
    ]);
});
Route::post('open-recruitment-submit', [HCGARecruitmentNewSubmitController::class, 'storePublic'])->middleware('throttle:10,1');
Route::get('api/master-kodepos/search', [HCGAMasterKodeposController::class, 'search']);
Route::get('api/master-kodepos/provinces', [HCGAMasterKodeposController::class, 'provinces']);
Route::get('api/master-kodepos/cities', [HCGAMasterKodeposController::class, 'cities']);
Route::get('api/master-kodepos/districts', [HCGAMasterKodeposController::class, 'districts']);
Route::get('api/master-kodepos/subdistricts', [HCGAMasterKodeposController::class, 'subDistricts']);
Route::get('api/master-kodepos/by-zipcode', [HCGAMasterKodeposController::class, 'byZipcode']);
Route::get('partner-registration', function () {
    // Validate the blast token up-front so leads with an expired/used link
    // see a clear notice instead of a form they cannot submit. The linked
    // opportunity is also passed in so the form prefills the data captured
    // earlier by the sales team.
    $token = request()->query('token');
    $lead = null;
    if ($token) {
        $lead = \Illuminate\Support\Facades\DB::table('opportunity')
            ->where('registration_token', $token)
            ->where(function ($q) {
                $q->whereNull('token_expires_at')
                    ->orWhere('token_expires_at', '>=', now());
            })
            ->first();
        if (!$lead) {
            return view('partner.registration-expired');
        }
    }
    return view('partner.registration-public', ['lead' => $lead]);
});
Route::post('partner-registration-submit', [PartnerRegistrationController::class, 'submit']);

Route::get('partner-prints-invoice', [App\Http\Controllers\Finance\PartnerController::class, 'printInvoice']);
Route::post('province', [App\Http\Controllers\HelperController::class, 'provinceSearch']);
Route::post('city/{province}', [App\Http\Controllers\HelperController::class, 'citySearch']);
Route::post('district', [HelperController::class, 'districtSearch']);
Route::get('subdistrict', [HelperController::class, 'subdistrictSearch']);

// Public address master data endpoints
Route::get('master-province', [MasterDataController::class, 'provinceSearch']);
Route::get('master-city', [MasterDataController::class, 'citySearch']);
Route::get('master-district', [MasterDataController::class, 'districtSearch']);
Route::get('master-subdistrict', [MasterDataController::class, 'subdistrictSearch']);
Route::get('master-postal-code', [MasterDataController::class, 'postalCodeSearch']);
// Route::get('postal-code', [HelperController::class, 'postalCodeSearch']);


Auth::routes();

Route::group(['middleware' => 'usersession'], function () {
    Route::get('/', function () {
        // Uses User Session Middleware
    });
});

$chatPref = "partner-chat";
Route::post("$chatPref-fetch-new", [PartnerChatListController::class, 'fetchNewMessages']);

// Mobile Portal Public Auth Routes (Hardened)
Route::prefix('mobile')->middleware(['mobile.security'])->group(function () {
    Route::get('/login', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'showLogin'])->name('mobile.login');
    Route::post('/login', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'login'])
        ->middleware('throttle:5,1,mobile_web_login')
        ->name('mobile.login.submit');
});

Route::get('hrd-training-certificate-verify/{token}', [HCGATrainingSummaryController::class, 'verifyCertificate'])
    ->name('hrd.training.certificate.verify');

// Public Asset QR PDF endpoints (HMAC-signed, read-only inline PDF)
Route::get('public-asset-qr/location/{location}', [HCGAAssetListController::class, 'publicLocationQrPdf'])
    ->where('location', '.*')
    ->middleware('throttle:60,1');
Route::get('public-asset-qr/item/{assetNo}', [HCGAAssetListController::class, 'publicAssetQrPdf'])
    ->where('assetNo', '.*')
    ->middleware('throttle:60,1');

Route::group(['middleware' => 'log.access'], function () {
    Route::get('/dashboard-history-proforma', function () {
        return view('dashboard.history-proforma');
    });
    Route::get('/xml-dashboard-history-proforma', function () {
        return view('dashboard.xml.history-proforma');
    });

    Route::get('/dashboard-report-proforma', function () {
        return view('dashboard.report-proforma');
    });
    Route::get('/xml-dashboard-report-proforma', function () {
        return view('dashboard.xml.report-proforma');
    });

    Route::get('/dashboard-sales-po', function () {
        return view('dashboard.sales-po');
    });
    Route::get('/xml-dashboard-sales-po', function () {
        return view('dashboard.xml.sales-po');
    });

    Route::get('/privilege-information', function () {
        return view('privilege-information');
    });
    Route::get('/change-password', function () {
        return view('change-password');
    });
    Route::post('/change-password-submit', function () {
        return view('change-password-submit');
    });
    //Route::get('/', 'AdminController@index');
    Route::get('/', [AdminController::class, 'index']);
    Route::get('/dashboard1', [AdminController::class, 'index']);
    Route::post('/logpost', function () {
        return view('/user/logproc');
    });
    Route::get('/home-dashboard', function () {
        return view('home-dashboard');
    });
    Route::get('/home-sales', function () {
        return view('home-sales');
    });
    Route::get('/home-credential', function () {
        return view('home-credential');
    });
    Route::get('/home-mymenu', function () {
        return view('home-mymenu');
    });

    Route::get('/home-finance', function () {
        return view('home-finance');
    });
    Route::get('/home-accounting', function () {
        return view('home-accounting');
    });
    Route::get('/home-procurement', function () {
        return view('home-procurement');
    });
    Route::get('/home-asset', function () {
        return view('home-asset');
    });
    Route::get('/home-hrd', function () {
        return view('home-hrd');
    });
    Route::get('/home-project', function () {
        return view('home-project');
    });
    Route::get('/home-cns', function () {
        return view('home-cns');
    });
    Route::get('/mailingcheck', function () {
        return view('scheduler.mailer');
    });
    Route::get('/recurring', function () {
        return view('scheduler.recurring');
    });
    Route::get('/approvalpr', function () {
        return view('scheduler.approvepr');
    });

    Route::get('/approvepr', function () {
        return view('scheduler.approvepr');
    });
    Route::get('/approvalpo', function () {
        return view('scheduler.approvepo');
    });
    Route::get('/approveproforma', function () {
        return view('scheduler.approveproforma');
    });
    Route::get('/approvalreimbursement', function () {
        return view('scheduler.approvalreimbursement');
    });
    Route::get('/approvalreimbursement_approve', function () {
        return view('scheduler.approvalreimbursement_approve');
    });
    Route::get('/approvalreimbursement_reject', function () {
        return view('scheduler.approvalreimbursement_reject');
    });
    Route::get('/approvalreimbursement2', function () {
        return view('scheduler.approvalreimbursement2');
    });
    Route::get('/approvalreimbursement2_approve', function () {
        return view('scheduler.approvalreimbursement2_approve');
    });
    Route::get('/approvalreimbursement2_reject', function () {
        return view('scheduler.approvalreimbursement2_reject');
    });
    Route::get('/approvalreimbursement3', function () {
        return view('scheduler.approvalreimbursement3');
    });
    Route::get('/approvalreimbursement3_approve', function () {
        return view('scheduler.approvalreimbursement3_approve');
    });
    Route::get('/approvalreimbursement3_reject', function () {
        return view('scheduler.approvalreimbursement3_reject');
    });
    Route::get('/approvalreimbursement4', function () {
        return view('scheduler.approvalreimbursement4');
    });
    Route::get('/approvalreimbursement4_approve', function () {
        return view('scheduler.approvalreimbursement4_approve');
    });
    Route::get('/approvalreimbursement4_reject', function () {
        return view('scheduler.approvalreimbursement4_reject');
    });


    Route::get('/approvalbankadvance', function () {
        return view('scheduler.approvalbankadvance');
    });
    Route::get('/approvalbankadvance_approve', function () {
        return view('scheduler.approvalbankadvance_approve');
    });
    Route::get('/approvalbankadvance_reject', function () {
        return view('scheduler.approvalbankadvance_reject');
    });
    Route::get('/approvalbankadvance2', function () {
        return view('scheduler.approvalbankadvance2');
    });
    Route::get('/approvalbankadvance2_approve', function () {
        return view('scheduler.approvalbankadvance2_approve');
    });
    Route::get('/approvalbankadvance2_reject', function () {
        return view('scheduler.approvalbankadvance2_reject');
    });
    Route::get('/approvalbankadvance3', function () {
        return view('scheduler.approvalbankadvance3');
    });
    Route::get('/approvalbankadvance3_approve', function () {
        return view('scheduler.approvalbankadvance3_approve');
    });
    Route::get('/approvalbankadvance3_reject', function () {
        return view('scheduler.approvalbankadvance3_reject');
    });
    Route::get('/approvalbankadvance4', function () {
        return view('scheduler.approvalbankadvance4');
    });
    Route::get('/approvalbankadvance4_approve', function () {
        return view('scheduler.approvalbankadvance4_approve');
    });
    Route::get('/approvalbankadvance4_reject', function () {
        return view('scheduler.approvalbankadvance4_reject');
    });

    Route::get('/approvalapvendor', function () {
        return view('scheduler.approvalapvendor');
    });
    Route::get('/approvalapvendor_approve', function () {
        return view('scheduler.approvalapvendor_approve');
    });
    Route::get('/approvalapvendor_reject', function () {
        return view('scheduler.approvalapvendor_reject');
    });

    Route::get('/approvalapvendor2', function () {
        return view('scheduler.approvalapvendor2');
    });
    Route::get('/approvalapvendor2_approve', function () {
        return view('scheduler.approvalapvendor2_approve');
    });
    Route::get('/approvalapvendor2_reject', function () {
        return view('scheduler.approvalapvendor2_reject');
    });

    Route::get('/approvalapvendor3', function () {
        return view('scheduler.approvalapvendor3');
    });
    Route::get('/approvalapvendor3_approve', function () {
        return view('scheduler.approvalapvendor3_approve');
    });
    Route::get('/approvalapvendor3_reject', function () {
        return view('scheduler.approvalapvendor3_reject');
    });
    Route::get('/approvalpo_approve', function () {
        return view('scheduler.approvepo_approve');
    });

    Route::get('/approvalpo_reject', function () {
        return view('scheduler.approvepo_reject');
    });
    Route::get('/approveproformafinal', function () {
        return view('scheduler.approveproformafinal');
    });
    Route::get('/approvalreceiveinvoice', function () {
        return view('scheduler.approvalreceiveinvoice');
    });
    Route::get('/approveproformafinal_approve', function () {
        return view('scheduler.approveproformafinal_approve');
    });
    Route::get('/approveproforma_approve', function () {
        return view('scheduler.approveproforma_approve');
    });
    Route::get('/approveproforma_reject', function () {
        return view('scheduler.approveproforma_reject');
    });
    Route::get('/approvalpr_approve', function () {
        return view('scheduler.approvepr_approve');
    });
    Route::get('/approvalpr_reject', function () {
        return view('scheduler.approvepr_reject');
    });

    Route::get('/asset-lists-sub-category', function () {
        return view('assets.lists-sub-category');
    });
    Route::get('/asset-lists-sub-sub-category', function () {
        return view('assets.lists-sub-sub-category');
    });

    Route::get('/asset-lists-new', function () {
        return view('assets.lists-new');
    });

    Route::post('/asset-lists-new-submit', function () {
        return view('assets.lists-new-submit');
    });

    Route::get('/asset-lists', function () {
        return view('assets.lists');
    });
    Route::get('/xml-asset-lists', function () {
        return view('assets.xml.lists');
    });

    Route::get("/credential-role-old", function () {
        return view('credential.role-old');
    });

    Route::get("/credential-role-detail", function () {
        return view('credential.role-detail');
    });
    Route::get("/xml-credential-role-old", function () {
        return view('credential.xml.role');
    });

    Route::post("/credential-role-detail-submit", function () {
        return view('credential.role-detail-submit');
    });
    Route::get("/credential-role", [CredentialRoleController::class, "index"]);
    Route::get("/master-credential-role-list", [CredentialRoleController::class, "roleListData"])->name("master.credential.role.list");
    Route::get("/master-credential-role-permission", [CredentialRoleController::class, "rolePermissionsData"])->name("master.credential.role.permission");
    Route::post("/master-credential-role-permission-save", [CredentialRoleController::class, "savePermissions"])->name("master.credential.role.permission.save");
    Route::post("/master-credential-role-create", [CredentialRoleController::class, "createRole"]);
    Route::post("/master-credential-role-update/{id}", [CredentialRoleController::class, "updateRole"]);
    Route::post("/master-credential-role-delete/{id}", [CredentialRoleController::class, "deleteRole"]);
    Route::post("/master-credential-role-grant-all/{id}", [CredentialRoleController::class, "grantAllPermissions"]);
    Route::post("/master-credential-role-revoke-all/{id}", [CredentialRoleController::class, "revokeAllPermissions"]);
    Route::post("/master-credential-role-menu-create", [CredentialRoleController::class, "createMenuItem"]);
    Route::post("/master-credential-role-menu-update", [CredentialRoleController::class, "updateMenuItem"]);
    Route::post("/master-credential-role-menu-delete", [CredentialRoleController::class, "deleteMenuItem"]);
    Route::get("/master-credential-role-menu-tree", [CredentialRoleController::class, "menuTree"])->name("master.credential.role.menu.tree");
    Route::post("/master-credential-role-menu-create-cascade", [CredentialRoleController::class, "createMenuItemCascade"])->name("master.credential.role.menu.create.cascade");

    Route::get("/credential-user-management", [CredentialUserController::class, "index"]);
    Route::get("/credential-create-user", [CredentialUserController::class, "createUser"]);
    Route::get("/master-credential-user-list", [CredentialUserController::class, "userListData"]);
    Route::get("/master-credential-candidate-without-account", [CredentialUserController::class, "candidatesWithoutAccount"]);
    Route::post("/credential-create-candidate-account", [CredentialUserController::class, "createCandidateAccount"]);
    Route::post("/credential-create-user-submit", [CredentialUserController::class, "createUserSubmit"]);

    Route::get("/candidate/dashboard", [CandidateController::class, "dashboard"]);
    Route::get("/candidate/profile", [CandidateController::class, "profile"]);
    Route::post("/candidate/profile-update", [CandidateController::class, "profileUpdate"]);
    Route::get("/candidate/documents", [CandidateController::class, "documents"]);
    Route::post("/candidate/document-upload", [CandidateController::class, "documentUpload"]);
    Route::get("/candidate/assessment", [CandidateController::class, "assessment"]);
    Route::get("/candidate/progress", [CandidateController::class, "progress"]);
    Route::post("/candidate/progress-confirm", [CandidateController::class, "confirmSchedule"]);
    Route::post("/candidate/availability-update", [CandidateController::class, "updateAvailability"]);
    Route::get("/candidate/offering-download", [CandidateController::class, "downloadOfferingLetter"]);
    Route::post("/candidate/offering-upload", [CandidateController::class, "uploadSignedOffering"]);
    Route::get("/candidate/password", [CandidateController::class, "passwordForm"]);
    Route::post("/candidate/password-update", [CandidateController::class, "passwordUpdate"]);
    Route::post("/master-credential-user-update", [CredentialUserController::class, "updateUser"]);
    Route::post("/master-credential-user-delete", [CredentialUserController::class, "deleteUser"]);

    // Privilege & Role Access Mappings
    Route::get("/credential-privilege-mapping", [\App\Http\Controllers\Credential\PrivilegeMappingController::class, "index"]);
    Route::get("/credential-privilege-mapping-data", [\App\Http\Controllers\Credential\PrivilegeMappingController::class, "data"]);
    Route::post("/credential-privilege-mapping-store", [\App\Http\Controllers\Credential\PrivilegeMappingController::class, "store"]);
    Route::post("/credential-privilege-mapping-delete", [\App\Http\Controllers\Credential\PrivilegeMappingController::class, "destroy"]);

    Route::get('/accounting-project-posted', function () {

        return view('accounting.project-posted');
    });

    Route::get('/xml-accounting-project-posted', function () {
        return view('accounting.xml.project-posted');
    });
    Route::get('/accounting-project-posted-detail', function () {
        return view('accounting.project-posted-detail');
    });
    Route::get('/accounting-master-location', function () {
        return view('accounting.master-location');
    });
    Route::get('/xml-accounting-master-location', function () {
        return view('accounting.xml.master-location');
    });
    Route::post('/master-location-submit', [MasterOfficeController::class, 'submit']);
    Route::get('/accounting-naster-vendor', function () {
        return view('accounting.master-vendor');
    });
    Route::post('/accounting-master-vendor-update', function () {
        return view('accounting.master-vendor-update');
    });
    Route::get('/xml-accounting-master-vendor', function () {
        return view('accounting.xml.master-vendor');
    });

    Route::get('/accounting-master-benefit', function () {
        return view('accounting.master-benefit');
    });
    Route::get('/xml-accounting-master-benefit', function () {
        return view('accounting.xml.master-benefit');
    });
    Route::post('/accounting-master-benefit-update', function () {
        return view('accounting.master-benefit-update');
    });
    Route::get('/xml-finance-coa', function () {
        return view('finance.xml.combo-coa');
    });
    Route::get('/accounting-master-bank', function () {
        return view('accounting.master-bank');
    });
    Route::post('/master-bank-update', function () {
        return view('accounting.master-bank-update');
    });
    Route::get('/accounting-master-customer', function () {
        return view('accounting.customer');
    });
    Route::get('/xml-accounting-master-customer', function () {
        return view('accounting.xml.customer');
    });
    Route::post('/accounting-master-customer-update', function () {
        return view('accounting.master-customer-update');
    });
    Route::get('/accounting-master-coa', function () {
        return view('accounting.master-coa');
    });
    Route::get('/xml-accounting-master-coa', function () {
        return view('accounting.xml.master-coa');
    });
    Route::get('/xml-accounting-master-bank', function () {
        return view('accounting.xml.master-bank');
    });
    Route::get('/accounting-journal-transaction', function () {
        return view('accounting.journal-transaction');
    });
    Route::get('/accounting-journal-transaction-process', function () {
        return view('accounting.journal-transaction-process');
    });
    Route::post('/journal-transaction-update', function () {
        return view('accounting.journal-transaction-update');
    });
    Route::get('/xml-accounting-journal-transaction', function () {
        return view('accounting.xml.journal-transaction');
    });
    Route::get('/xml-accounting-journal-transaction-posted', function () {
        return view('accounting.xml.journal-transaction-posted');
    });
    Route::get('/accounting-journal-transaction-upload', function () {
        return view('accounting.journal-transaction-upload');
    });
    Route::get('/accounting-journal-transaction-detail', function () {
        return view('accounting.journal-transaction-detail');
    });
    Route::get('/accounting-journal-transaction-detail-posted', function () {
        return view('accounting.journal-transaction-detail-posted');
    });
    Route::get('/xml-accounting-journal-transaction-detail', function () {
        return view('accounting.xml.journal-transaction-detail');
    });
    Route::get('/xml-accounting-journal-transaction-detail-tb', function () {
        return view('accounting.xml.journal-transaction-detail-tb');
    });
    Route::get('/xml-accounting-journal-transaction-detail-log', function () {
        return view('accounting.xml.journal-transaction-detail-log');
    });
    Route::post('/accounting-journal-transaction-detail-submit', function () {
        return view('accounting.journal-transaction-detail-submit');
    });
    Route::get('/accounting-journal-transaction-detail-final-submit', function () {
        return view('accounting.journal-transaction-detail-final-submit');
    });
    Route::get('/accounting-journal-transaction-detail-final-submit', function () {
        return view('accounting.journal-transaction-detail-final-submit');
    });
    Route::get('/accounting-journal-posted', function () {
        return view('accounting.journal-transaction-posted');
    });
    Route::get('/accounting-report-general-ledgers', function () {
        return view('accounting.report.general-ledgers');
    });
    Route::get('/xml-accounting-report-general-ledgers', function () {
        return view('accounting.report.xml.general-ledgers');
    });
    Route::get('/accounting-report-balance', function () {
        return view('accounting.report.balance');
    });
    Route::get('/xml-accounting-report-balance', function () {
        return view('accounting.report.xml.balance');
    });
    Route::get('/accounting-report-trial-balance', function () {
        return view('accounting.report.trial-balance');
    });
    Route::post('/export-excel-gen', function () {
        return view('export.generate');
    });
    Route::get('/xml-accounting-report-trial-balance', function () {
        return view('accounting.report.xml.trial-balance');
    });
    Route::get('/accounting-report-profit-and-loss', function () {
        return view('accounting.report.profit-and-loss');
    });
    Route::get('/xml-accounting-report-profit-and-loss', function () {
        return view('accounting.report.xml.profit-and-loss');
    });
    Route::get('/accounting-report-cash-flow', function () {
        return view('accounting.report.cash-flow');
    });
    Route::get('/xml-accounting-report-cash-flow', function () {
        return view('accounting.report.xml.cash-flow');
    });
    Route::get('/accounting-payroll-journal', function () {
        return view('accounting.payroll.journal');
    });
    Route::get('/xml-accounting-payroll-journal', function () {
        return view('accounting.payroll.xml.journal');
    });
    Route::get('/accounting-payroll-journal-detail', function () {
        return view('accounting.payroll.journal-detail');
    });
    Route::get('/xml-accounting-payroll-journal-detail', function () {
        return view('accounting.payroll.xml.journal-detail');
    });
    Route::get('/accounting-payroll-issued', function () {
        return view('accounting.payroll.issued');
    });
    Route::get('/xml-accounting-payroll-issued', function () {
        return view('accounting.payroll.xml.issued');
    });
    Route::get('/accounting-payroll-issued-detail', function () {
        return view('accounting.payroll.issued-detail');
    });
    Route::get('/accounting-payroll-issued-posting', function () {
        return view('accounting.payroll.issued-posting');
    });
    Route::get('/xml-accounting-payroll-issued-detail', function () {
        return view('accounting.payroll.xml.issued-detail');
    });
    Route::get('/beginning-balance-upload', function () {
        return view('accounting.beginning-balance-upload');
    });
    Route::get('/accounting-beginning-balance-upload-process', function () {
        return view('accounting.beginning-balance-upload-process');
    });
    Route::get('/accounting-beginning-balance', function () {
        return view('accounting.beginning-balance');
    });
    Route::get('/xml-beginning-balance', function () {
        return view('accounting.xml.beginning-balance');
    });
    Route::get('/user/forgot-password', function () {
        return view('/user/forgot-password');
    });
    Route::get('/sales-opportunity-addendum', function () {
        return view('sales.opportunity-addendum');
    });
    Route::get('/opportunity-addendum-detail', function () {
        return view('sales.opportunity-addendum-detail');
    });

    Route::post('/opportunity-addendum-detail-submit', function () {
        return view('sales.opportunity-addendum-detail-submit');
    });
    Route::get('/sales-opportunity-outstanding', function () {
        return view('sales.opportunity-outstanding');
    });
    Route::get('/sales-opportunity-active', function () {
        return view('sales.opportunity-active');
    });
    Route::get('/xml-sales-opportunity-active', function () {
        return view('sales.xml.opportunity-active');
    });
    Route::get('/sales-opportunity-pipeline', function () {
        return view('sales.opportunity-pipeline');
    });
    Route::get('/xml-sales-opportunity-pipeline', function () {
        return view('sales.xml.opportunity-pipeline');
    });

    Route::get('/sales-opportunity-pipeline-sales', function () {
        return view('sales.opportunity-pipeline-sales');
    });
    Route::get('/xml-sales-opportunity-pipeline-sales', function () {
        return view('sales.xml.opportunity-pipeline-sales');
    });
    Route::get('/sales-opportunity-pipeline-customer', function () {
        return view('sales.opportunity-pipeline-customer');
    });
    Route::get('/opportunity-pipeline-customer-chart', function () {
        return view('sales.opportunity-pipeline-customer-chart');
    });
    Route::get('/xml-sales-opportunity-pipeline-customer', function () {
        return view('sales.xml.opportunity-pipeline-customer');
    });
    Route::get('/sales-opportunity-pipeline-customer2', function () {
        return view('sales.opportunity-pipeline-customer2');
    });
    Route::get('/xml-sales-opportunity-pipeline-customer2', function () {
        return view('sales.xml.opportunity-pipeline-customer2');
    });
    Route::get('/sales-opportunity-finalize-opportunity', function () {
        return view('sales.opportunity-finalize');
    });
    Route::get('/xml-sales-opportunity-finalize', function () {
        return view('sales.xml.opportunity-finalize');
    });
    Route::get('/xml-opportunity-outstanding', function () {
        return view('sales.xml.opportunity-outstanding');
    });
    Route::get('/opportunity-outstanding-detail', function () {
        return view('sales.opportunity-outstanding-detail');
    });
    Route::get('/sales-opportunity-job-requisition', function () {
        return view('sales.opportunity-job-requisition');
    });
    Route::get('/xml-opportunity-job-requisition', function () {
        return view('sales.xml.opportunity-job-requisition');
    });
    Route::get('/sales-opportunity-search', function () {
        return view('sales.opportunity-search');
    });
    Route::get('/sales-opportunity-new', function () {
        return view('sales.opportunity-new');
    });
    Route::post('/sales-opportunity-new-submit', function () {
        return view('sales.opportunity-new-submit');
    });
    Route::get('/xml-sales-opportunity-new', function () {
        return view('sales.xml.opportunity-new');
    });
    Route::get('/sales-customer-lists', function () {
        return view('sales.customer-lists');
    });
    Route::get('/xml-sales-customer-lists', function () {
        return view('sales.xml.customer-lists');
    });
    Route::post('/sales-proforma-initiate-update', function () {
        return view('sales.proforma-initiate-update');
    });
    Route::get('/sales-proforma-initiate', function () {
        return view('sales.proforma-initiate');
    });
    Route::get('/xml-sales-proforma-initiate', function () {
        return view('sales.xml.proforma-initiate');
    });
    Route::get('/sales-proforma-approved', function () {
        return view('sales.proforma-approved');
    });
    Route::get('/xml-sales-proforma-approved', function () {
        return view('sales.xml.proforma-approved');
    });
    Route::get('/sales-proforma-posting', function () {
        return view('sales.proforma-posting');
    });
    Route::get('/xml-sales-proforma-posting', function () {
        return view('sales.xml.proforma-posting');
    });
    Route::get('/sales-proforma-posting-detail', function () {
        return view('sales.proforma-posting-detail');
    });
    Route::post('/sales-proforma-posting-detail-update', function () {
        return view('sales.proforma-posting-detail-update');
    });
    Route::get('/xml-sales-proforma-posting-detail', function () {
        return view('sales.xml.proforma-posting-detail');
    });
    Route::get('/xml-sales-proforma-posting-detail2', function () {
        return view('sales.xml.proforma-posting-detail2');
    });
    Route::get('/sales-proforma-attachment', function () {
        return view('sales.proforma-attachment');
    });
    Route::get('/xml-sales-proforma-attachment', function () {
        return view('sales.xml.proforma-attachment');
    });
    Route::get('/sales-proforma-attachment-detail', function () {
        return view('sales.proforma-attachment-detail');
    });
    Route::get('/sales-proforma-attachment-detail', function () {
        return view('sales.proforma-attachment-detail');
    });
    Route::get('/sales-proforma-attachment-upload', function () {
        return view('sales.proforma-attachment-upload');
    });
    Route::post('/sales-proforma-attachment-detail-update', function () {
        return view('sales.proforma-attachment-detail-update');
    });
    Route::get('/xml-sales-proforma-attachment-detail', function () {
        return view('sales.xml.proforma-attachment-detail');
    });
    Route::get('/xml-sales-proforma-attachment-detail2', function () {
        return view('sales.xml.proforma-attachment-detail');
    });


    Route::get('/fppdownload', function () {
        return view('sales.prints.fppdownload');
    });
    Route::get('/finance-proforma-create-invoice', function () {
        return view('finance.proforma-create-invoice');
    });
    Route::get('/xml-finance-proforma-create-invoice', function () {
        return view('finance.xml.proforma-create-invoice');
    });
    Route::get('/xml-proforma-create-invoice-detail', function () {
        return view('finance.xml.proforma-create-invoice-detail');
    });
    Route::get('/finance-proforma-create-invoice-detail', function () {
        return view('finance.proforma-create-invoice-detail');
    });
    Route::post('/proforma-create-invoice-detail-update', function () {
        return view('finance.proforma-create-invoice-detail-update');
    });
    Route::get('/xml-finance-proforma-create-invoice-detail', function () {
        return view('finance.xml.proforma-create-invoice-detail');
    });
    Route::post('/finance-proforma-create-invoice-submit', function () {
        return view('finance.proforma-create-invoice-submit');
    });
    Route::get('/finance-report-invoice-position', function () {
        return view('finance.report-invoice-position');
    });
    Route::get('/xml-finance-invoice-position', function () {
        return view('finance.xml.invoice-position-report');
    });
    Route::get('/finance-report-unbilled', function () {
        return view('finance.report-unbilled');
    });
    Route::get('/xml-finance-report-unbilled', function () {
        return view('finance.xml.report-unbilled');
    });
    Route::get('/finance-report-unbilled-po', function () {
        return view('finance.report-unbilled-po');
    });
    Route::get('/xml-finance-report-unbilled-po', function () {
        return view('finance.xml.report-unbilled-po');
    });
    Route::get('/finance-report-ar-aging', function () {
        return view('finance.ar-report-aging');
    });
    Route::get('/xml-finance-ar-report-aging', function () {
        return view('finance.xml.ar-aging-report');
    });
    Route::get('/finance-ar-history', function () {
        return view('finance.ar-history');
    });
    Route::get('/xml-finance-ar-history', function () {
        return view('finance.xml.ar-history');
    });
    Route::get('/ar-history-detail', function () {
        return view('finance.ar-history-detail');
    });
    Route::get('/finance-reimbursement-detail', function () {
        return view('finance.finance-reimbursement-detail');
    });
    Route::post('/my-reimbursement-update', function () {
        return view('mymenu.reimbursement-update');
    });
    Route::get('/my-reimbursement-new', function () {
        return view('mymenu.reimbursement-new');
    });
    Route::post('/my-reimbursement-new-update', function () {
        return view('mymenu.reimbursement-new-update');
    });
    Route::get('/xml-my-reimbursement', function () {
        return view('mymenu.xml.reimbursement');
    });
    Route::post('/my-reimbursement-new-submit', function () {
        return view('mymenu.reimbursement-new-submit');
    });
    Route::get('/my-reimbursement-detail', function () {
        return view('mymenu.reimbursement-detail');
    });
    Route::get('/xml-my-reimbursement-detail', function () {
        return view('mymenu.xml.reimbursement-detail');
    });
    Route::get('/my-reimbursement-detail-coa', function () {
        return view('mymenu.cash-out-detail-coa');
    });
    Route::get('/xml-my-reimbursement-detail-coa', function () {
        return view('mymenu.xml.cash-out-detail-coa');
    });
    Route::post('/my-reimbursement-detail-update', function () {
        return view('mymenu.cash-out-detail-update');
    });


    Route::get('/xml-finance-reimbursement-detail', function () {
        return view('finance.xml.finance-reimbursement-detail');
    });
    Route::get('/finance-reimbursement-detail-reimbursement', function () {
        return view('finance.finance-reimbursement-detail-reimbursement');
    });
    Route::get('/xml-finance-reimbursement-detail-reimbursement', function () {
        return view('finance.xml.finance-reimbursement-detail-reimbursement');
    });
    Route::post('/finance-reimbursement-detail-reimbursement-submit', function () {
        return view('finance.finance-reimbursement-detail-reimbursement-submit');
    });
    Route::get('/xml-finance-reimbursement-detail-reimbursement', function () {
        return view('finance.xml.finance-reimbursement-detail-reimbursement');
    });
    Route::post('/finance-reimbursement-detail-update', function () {
        return view('finance.finance-reimbursement-detail-update');
    });
    Route::get('/finance-reimbursement-out-add', function () {
        return view('finance.finance-reimbursement-out-add');
    });
    Route::get('/finance-reimbursement-approval', function () {
        return view('finance.finance-reimbursement-approval');
    });
    Route::get('/xml-finance-reimbursement-approval', function () {
        return view('finance.xml.finance-reimbursement-approval');
    });
    Route::get('/finance-reimbursement-history', function () {
        return view('finance.finance-reimbursement-history');
    });
    Route::get('/xml-finance-reimbursement-history', function () {
        return view('finance.xml.finance-reimbursement-history');
    });
    Route::get('/finance-reimbursement-history-detail', function () {
        return view('finance.finance-reimbursement-history-detail');
    });
    Route::get('/xml-finance-reimbursement-history-detail', function () {
        return view('finance.xml.finance-reimbursement-history-detail');
    });
    Route::get('/finance-reimbursement2-approval', function () {
        return view('finance.finance-reimbursement2-approval');
    });
    Route::get('/xml-finance-reimbursement2-approval', function () {
        return view('finance.xml.finance-reimbursement2-approval');
    });
    Route::get('/finance-reimbursement2-approval-detail', function () {
        return view('finance.finance-reimbursement2-detail-reimbursement');
    });
    Route::get('/xml-finance-reimbursement2-detail-reimbursement', function () {
        return view('finance.xml.finance-reimbursement2-detail-reimbursement');
    });
    Route::post('/finance-reimbursement2-detail-reimbursement-submit', function () {
        return view('finance.finance-reimbursement2-detail-reimbursement-submit');
    });
    Route::post('/finance-reimbursement2-detail-reimbursement-update', function () {
        return view('finance.finance-reimbursement2-detail-reimbursement-update');
    });
    Route::get('/finance-reimbursement-history', function () {
        return view('finance.finance-reimbursement-history');
    });
    Route::get('/xml-finance-reimbursement-history', function () {
        return view('finance.xml.finance-reimbursement-history');
    });
    Route::get('/finance-reimbursement-history-detail', function () {
        return view('finance.finance-reimbursement-history-detail');
    });
    Route::get('/xml-finance-reimbursement-history-detail', function () {
        return view('finance.xml.finance-reimbursement-history-detail');
    });

    Route::get('/finance-reimbursement2-history', function () {
        return view('finance.finance-reimbursement2-history');
    });
    Route::get('/xml-finance-reimbursement2-history', function () {
        return view('finance.xml.finance-reimbursement2-history');
    });
    Route::get('/finance-reimbursement2-history-detail', function () {
        return view('finance.finance-reimbursement2-detail-history');
    });
    Route::get('/xml-finance-reimbursement2-history-detail', function () {
        return view('finance.xml.finance-reimbursement2-history-detail');
    });


    Route::get('/xml-ar-history-detail', function () {
        return view('finance.xml.ar-history-detail');
    });
    Route::get('/xml-ar-history-detail-history', function () {
        return view('finance.xml.ar-history-detail-history');
    });
    Route::get('/ap-reference', function () {
        return view('finance.ap-reference');
    });
    Route::get('/ar-reference', function () {
        return view('finance.ar-reference');
    });
    Route::get('/ar-monitoring-detail', function () {
        return view('finance.ar-monitoring-detail');
    });
    Route::get('/ar-monitoring-detail-coa', function () {
        return view('finance.ar-monitoring-detail-coa');
    });
    Route::get('/xml-ar-monitoring-detail-coa', function () {
        return view('finance.xml.ar-monitoring-detail-coa');
    });
    Route::post('/ar-monitoring-detail-list-update', function () {
        return view('finance.ar-monitoring-detail-list-update');
    });
    Route::post('/ar-monitoring-detail-update', function () {
        return view('finance.ar-monitoring-detail-update');
    });
    Route::get('/xml-ar-monitoring-detail', function () {
        return view('finance.xml.ar-monitoring-detail');
    });
    Route::get('/xml-ar-monitoring-detail-history', function () {
        return view('finance.xml.ar-monitoring-detail-history');
    });
    Route::get('/finance-ar-monitoring', function () {
        return view('finance.ar-monitoring');
    });
    Route::get('/xml-finance-ar-monitoring', function () {
        return view('finance.xml.ar-monitoring');
    });
    Route::post('/finance-ar-delivery-update', function () {
        return view('finance.ar-delivery-update');
    });
    Route::get('/finance-ar-delivery', function () {
        return view('finance.ar-delivery');
    });
    Route::get('/xml-finance-ar-delivery', function () {
        return view('finance.xml.ar-delivery');
    });
    Route::post('/finance-ar-receive-update', function () {
        return view('finance.ar-receive-update');
    });
    Route::get('/finance-ar-receive', function () {
        return view('finance.ar-receive');
    });
    Route::get('/xml-finance-ar-receive', function () {
        return view('finance.xml.ar-receive');
    });
    Route::get('/print-invoice', function () {
        return view('finance.prints.print-invoice');
    });
    Route::get('/print-pajak', function () {
        return view('finance.prints.print-pajak');
    });
    Route::get('/finance-invoice-approved', function () {
        return view('finance.approved-invoice');
    });
    Route::get('/xml-finance-approved-invoice', function () {
        return view('finance.xml.approved-invoice');
    });
    Route::get('/finance-approved-invoice-detail', function () {
        return view('finance.approved-invoice-detail');
    });
    Route::get('/accounting-journal-transaction-manual', function () {
        return view('accounting.journal-transaction-manual');
    });
    Route::get('/finance-invoice-return', function () {
        return view('finance.return-invoice');
    });
    Route::get('/finance-invoice-return-detail', function () {
        return view('finance.return-invoice-detail');
    });
    Route::get('/xml-finance-return-invoice', function () {
        return view('finance.xml.return-invoice');
    });
    Route::get('/finance-invoice-approval', function () {
        return view('finance.approval-invoice');
    });
    Route::get('/xml-finance-approval-invoice', function () {
        return view('finance.xml.approval-invoice');
    });
    Route::post('/finance-approval-invoice-update', function () {
        return view('finance.approval-invoice-update');
    });
    Route::post('/finance-approval-invoice-submit', function () {
        return view('finance.approval-invoice-submit');
    });
    Route::get('/finance-approval-invoice-detail', function () {
        return view('finance.approval-invoice-detail');
    });
    Route::get('/xml-finance-approval-invoice-detail', function () {
        return view('finance.xml.approval-invoice-detail');
    });
    Route::get('/finance-proforma-outstanding', function () {
        return view('finance.proforma-outstanding');
    });
    Route::get('/xml-finance-proforma-outstanding', function () {
        return view('finance.xml.proforma-outstanding');
    });

    Route::post('/finance-proforma-outstanding-detail-update', function () {
        return view('finance.proforma-outstanding-detail-update');
    });
    Route::get('/finance-proforma-outstanding-detail', function () {
        return view('finance.proforma-outstanding-detail');
    });
    Route::get('/xml-finance-proforma-outstanding-detail', function () {
        return view('finance.xml.proforma-outstanding-detail');
    });

    Route::get('/budget-management-detail', function () {
        return view('finance.budget.budget-management-detail');
    });

    Route::post('/finance-budget-management-detail-update', function () {
        return view('finance.budget.budget-management-detail-update');
    });

    Route::get('/xml-finance-budget-management-detail', function () {
        return view('finance.budget.xml.budget-management-detail');
    });

    Route::get('/finance-budget-management', function () {
        return view('finance.budget.budget-management');
    });

    Route::post('/finance-budget-management-update', function () {
        return view('finance.budget.budget-management-update');
    });

    Route::get('/xml-finance-budget-management', function () {
        return view('finance.budget.xml.budget-management');
    });

    Route::get('/finance-budget-history', function () {
        return view('finance.budget.budget-history');
    });

    Route::get('/xml-finance-budget-history', function () {
        return view('finance.budget.xml.budget-history');
    });
    Route::get('/finance-budget-history-detail', function () {
        return view('finance.budget.budget-history-detail');
    });

    Route::get('/xml-finance-budget-history-detail', function () {
        return view('finance.budget.xml.budget-history-detail');
    });

    Route::get('/finance-budget-transaction', function () {
        return view('finance.budget.budget-transaction');
    });

    Route::get('/xml-finance-budget-transaction', function () {
        return view('finance.budget.xml.budget-transaction');
    });

    Route::get('/finance-budget-summary', function () {
        return view('finance.budget.budget-summary');
    });

    Route::get('/xml-finance-budget-summary', function () {
        return view('finance.budget.xml.budget-summary');
    });

    Route::get('/finance-ap-coa', function () {
        return view('finance.ap.coa');
    });
    Route::get('/finance-ap-manual', function () {
        return view('finance.ap.manual');
    });
    Route::get('/finance-ap-search-employee', function () {
        return view('finance.ap.search-employee');
    });
    Route::post('/finance-ap-manual-submit', function () {
        return view('finance.ap.manual-submit');
    });
    Route::get('/finance-ap-receive', function () {
        return view('finance.ap.receive');
    });
    Route::post('/finance-ap-receive-update', function () {
        return view('finance.ap.receive-update');
    });
    Route::get('/xml-finance-ap-receive', function () {
        return view('finance.ap.xml.receive');
    });
    Route::get('/finance-ap-receive-detail', function () {
        return view('finance.ap.receive-detail');
    });
    Route::get('/finance-ap-request', function () {
        return view('finance.ap.request');
    });
    Route::post('/finance-ap-request-update', function () {
        return view('finance.ap.request-update');
    });
    Route::get('/xml-finance-ap-request', function () {
        return view('finance.ap.xml.request');
    });
    Route::get('/finance-ap-request-detail', function () {
        return view('finance.ap.request-detail');
    });


    Route::get('/finance-ap-management', function () {
        return view('finance.ap.management');
    });

    Route::get('/xml-finance-ap-management', function () {
        return view('finance.ap.xml.management');
    });
    Route::get('/finance-ap-management-detail', function () {
        return view('finance.ap.management-detail');
    });
    Route::get('/finance-ap-management-detail-coa', function () {
        return view('finance.ap.management-detail-coa');
    });
    Route::get('/xml-finance-ap-management-detail-coa', function () {
        return view('finance.ap.xml.management-detail-coa');
    });
    Route::get('/xml-finance-ap-management-detail', function () {
        return view('finance.ap.xml.management-detail');
    });
    Route::get('/xml-finance-ap-management-detail-history', function () {
        return view('finance.ap.xml.management-detail-history');
    });
    Route::post('/finance-ap-management-detail-list-update', function () {
        return view('finance.ap.management-detail-list-update');
    });
    Route::post('/finance-ap-management-detail-submit', function () {
        return view('finance.ap.management-detail-submit');
    });

    Route::post('/finance-ap-management-detail-reject', function () {
        return view('finance.ap.management-detail-reject');
    });


    Route::get('/finance-ap-history', function () {
        return view('finance.ap.history');
    });

    Route::get('/xml-finance-ap-history', function () {
        return view('finance.ap.xml.history');
    });
    Route::get('/finance-ap-history-detail', function () {
        return view('finance.ap.history-detail');
    });

    Route::get('/xml-finance-ap-history-detail', function () {
        return view('finance.ap.xml.history-detail');
    });
    Route::post('/finance-ap-history-detail-submit', function () {
        return view('finance.ap.history-detail-submit');
    });

    Route::post('/finance-ap-history-detail-reject', function () {
        return view('finance.ap.history-detail-reject');
    });

    Route::post('/customer-lists-update', function () {
        return view('sales.customer-lists-update');
    });
    Route::get('/customer-lists-detail', function () {
        return view('sales.customer-lists-detail');
    });
    Route::post('/customer-lists-detail-submit', function () {
        return view('sales.customer-lists-detail-submit');
    });
    Route::post('/sales-lists-update', function () {
        return view('sales.sales-lists-update');
    });
    Route::get('/sales-lists-add', function () {
        return view('sales.sales-list-add');
    });
    Route::get('/xml-sales-lists', function () {
        return view('sales.xml.sales-lists');
    });
    Route::post('/sales-list-add-update', function () {
        return view('sales.sales-list-add-update');
    });
    Route::post('/customer-lists-add-submit', function () {
        return view('sales.customer-lists-add-submit');
    });
    Route::get('/sales-master-sales', function () {
        return view('sales.master-sales');
    });
    Route::get('/xml-master-sales', function () {
        return view('sales.xml.master-sales');
    });
    Route::get('/sales-opportunity-fu-lists', function () {
        return view('sales.opportunity-fu-lists');
    });
    Route::get('/xml-sales-opportunity-fu-lists', function () {
        return view('sales.xml.opportunity-fu-lists');
    });
    Route::post('/sales-opportunity-fu-lists-update', function () {
        return view('sales.opportunity-fu-lists-update');
    });
    Route::get('/sales-opportunity-qualified-lists', function () {
        return view('sales.opportunity-qualified-lists');
    });
    Route::get('/xml-sales-opportunity-qualified-lists', function () {
        return view('sales.xml.opportunity-qualified-lists');
    });
    Route::post('/sales-opportunity-qualified-lists-update', function () {
        return view('sales.opportunity-qualified-lists-update');
    });
    Route::get('/sales-opportunity-closed-lists', function () {
        return view('sales.opportunity-closed-lists');
    });
    Route::get('/xml-sales-opportunity-closed-lists', function () {
        return view('sales.xml.opportunity-closed-lists');
    });
    Route::post('/sales-opportunity-closed-lists-update', function () {
        return view('sales.opportunity-closed-lists-update');
    });
    Route::get('/sales-opportunity-warm-lists', function () {
        return view('sales.opportunity-warm-lists');
    });
    Route::get('/xml-sales-opportunity-warm-lists', function () {
        return view('sales.xml.opportunity-warm-lists');
    });
    Route::post('/sales-opportunity-warm-lists-update', function () {
        return view('sales.opportunity-warm-lists-update');
    });
    Route::get('/sales-opportunity-registration', function () {
        return view('sales.opportunity-registration');
    });
    Route::post('/sales-opportunity-registration-submit', [PartnerRegistrationController::class, 'submit']);
    Route::get('/sales-opportunity-lists', function () {
        return view('sales.opportunity-lists');
    });
    Route::get('/customer-lists-add', function () {
        return view('sales.customer-lists-add');
    });
    Route::get('/xml-sales-opportunity-lists', function () {
        return view('sales.xml.opportunity-lists');
    });
    Route::post('/opportunity-detail-submit', function () {
        return view('sales.opportunity-detail-submit');
    });
    Route::get('/opportunity-lists-detail', function () {
        return view('sales.opportunity-lists-detail');
    });

    Route::get('/xml-opportunity-lists-detail', function () {
        return view('sales.xml.opportunity-lists-detail');
    });
    Route::get('/xml-opportunity-lists-attachment', function () {
        return view('sales.xml.opportunity-lists-attachment');
    });
    Route::get('/opportunity-lists-detail2', function () {
        return view('sales.opportunity-lists-detail2');
    });
    Route::get('/xml-opportunity-lists-detail2', function () {
        return view('sales.xml.opportunity-lists-detail2');
    });
    Route::post('/opportunity-lists-detail-submit', function () {
        return view('sales.opportunity-lists-detail-submit');
    });
    Route::post('/opportunity-lists-detail-update', function () {
        return view('sales.opportunity-lists-detail-update');
    });
    Route::post('/opportunity-lists-detail-update2', function () {
        return view('sales.opportunity-lists-detail-update2');
    });
    Route::post('/opportunity-lists-attachment-update', function () {
        return view('sales.opportunity-lists-attachment-update');
    });
    Route::post('/opportunity-lists-submit', function () {
        return view('sales.opportunity-lists-submit');
    });
    Route::get('/sales-opportunity-activity', function () {
        return view('sales.opportunity-activity');
    });
    Route::get('/xml-sales-opportunity-activity', function () {
        return view('sales.xml.opportunity-activity');
    });
    Route::get('/sales-opportunity-activity-add', function () {
        return view('sales.opportunity-activity-add');
    });
    Route::get('/opportunity-activity-detail', function () {
        return view('sales.opportunity-activity-detail');
    });
    Route::get('/search-city', function () {
        return view('sales.search-city');
    });
    Route::post('/sales-opportunity-activity-detail-submit', function () {
        return view('sales.opportunity-activity-detail-submit');
    });
    Route::post('/sales-opportunity-activity-add-submit', function () {
        return view('sales.opportunity-activity-add-submit');
    });
    Route::get('/sales-opportunity-search', function () {
        return view('sales.opportunity-search');
    });
    Route::get('/sales-opportunity-activity-document-upload', function () {
        return view('sales.opportunity-activity-document-upload');
    });
    Route::post('/sales-opportunity-activity-document-upload-submit', function () {
        return view('sales.opportunity-activity-document-upload-submit');
    });
    Route::get('/sales-opportunity-activity-online-document', function () {
        return view('sales.opportunity-activity-online-document');
    });
    Route::post('/sales-opportunity-activity-online-document-submit', function () {
        return view('sales.opportunity-activity-online-document-submit');
    });

    Route::get('/finance-report-archive-cash-in', function () {
        return view('finance.archives.cash-in');
    });
    Route::get('/xml-finance-report-archive-cash-in', function () {
        return view('finance.archives.xml.cash-in');
    });

    Route::get('/finance-report-archive-cash-in-detail', function () {
        return view('finance.archives.cash-in-detail');
    });
    Route::get('/xml-finance-report-archive-cash-in-detail', function () {
        return view('finance.archives.xml.cash-in-detail');
    });

    Route::get('/finance-report-archive-cash-out', function () {
        return view('finance.archives.cash-out');
    });
    Route::get('/xml-finance-report-archive-cash-out', function () {
        return view('finance.archives.xml.cash-out');
    });

    Route::get('/finance-report-archive-cash-out-detail', function () {
        return view('finance.archives.cash-out-detail');
    });
    Route::get('/xml-finance-report-archive-cash-out-detail', function () {
        return view('finance.archives.xml.cash-out-detail');
    });
    Route::get('/finance-report-archive-bank-withdrawal', function () {
        return view('finance.archives.bank-withdrawal');
    });
    Route::get('/xml-finance-report-archive-bank-withdrawal', function () {
        return view('finance.archives.xml.bank-withdrawal');
    });
    Route::get('/finance-report-archive-bank-withdrawal-detail', function () {
        return view('finance.archives.bank-withdrawal-detail');
    });
    Route::get('/finance-report-archive-bank-in', function () {
        return view('finance.archives.bank-in');
    });
    Route::get('/xml-finance-report-archive-bank-in', function () {
        return view('finance.archives.xml.bank-in');
    });

    Route::get('/finance-report-archive-bank-in-detail', function () {
        return view('finance.archives.bank-in-detail');
    });
    Route::get('/xml-finance-report-archive-bank-in-detail', function () {
        return view('finance.archives.xml.bank-in-detail');
    });

    Route::get('/finance-report-archive-bank-advance', function () {
        return view('finance.archives.bank-advance');
    });
    Route::get('/xml-finance-report-archive-bank-advance', function () {
        return view('finance.archives.xml.bank-advance');
    });

    Route::get('/finance-report-archive-bank-advance-detail', function () {
        return view('finance.archives.bank-advance-detail');
    });
    Route::get('/xml-finance-report-archive-bank-advance-detail', function () {
        return view('finance.archives.xml.bank-advance-detail');
    });

    Route::get('/finance-report-archive-cash-advance', function () {
        return view('finance.archives.cash-advance');
    });
    Route::get('/xml-finance-report-archive-cash-advance', function () {
        return view('finance.archives.xml.cash-advance');
    });

    Route::get('/finance-report-archive-cash-advance-detail', function () {
        return view('finance.archives.cash-advance-detail');
    });
    Route::get('/xml-finance-report-archive-cash-advance-detail', function () {
        return view('finance.archives.xml.cash-advance-detail');
    });

    Route::get('/finance-report-archive-bank-out', function () {
        return view('finance.archives.bank-out');
    });
    Route::get('/xml-finance-report-archive-bank-out', function () {
        return view('finance.archives.xml.bank-out');
    });

    Route::get('/finance-report-archive-bank-out-detail', function () {
        return view('finance.archives.bank-out-detail');
    });
    Route::get('/xml-finance-report-archive-bank-out-detail', function () {
        return view('finance.archives.xml.bank-out-detail');
    });

    Route::get('/finance-report-archive-bank-transfer', function () {
        return view('finance.archives.bank-transfer');
    });
    Route::get('/xml-finance-report-archive-bank-transfer', function () {
        return view('finance.archives.xml.bank-transfer');
    });


    Route::get('/finance-cash-in', function () {
        return view('finance.cash-in');
    });
    Route::get('/xml-finance-cash-in', function () {
        return view('finance.xml.cash-in');
    });
    Route::post('/finance-cash-in-update', function () {
        return view('finance.cash-in-update');
    });
    Route::get('/finance-cash-in-detail', function () {
        return view('finance.cash-in-detail');
    });
    Route::get('/xml-finance-cash-in-detail', function () {
        return view('finance.xml.cash-in-detail');
    });
    Route::get('/finance-cash-in-detail-coa', function () {
        return view('finance.cash-in-detail-coa');
    });
    Route::get('/xml-finance-cash-in-detail-coa', function () {
        return view('finance.xml.cash-in-detail-coa');
    });
    Route::post('/finance-cash-in-detail-update', function () {
        return view('finance.cash-in-detail-update');
    });

    Route::get('/finance-cash-out', function () {
        return view('finance.cash-out');
    });
    Route::get('/xml-finance-cash-out', function () {
        return view('finance.xml.cash-out');
    });
    Route::post('/finance-cash-out-update', function () {
        return view('finance.cash-out-update');
    });
    Route::get('/finance-cash-out-detail', function () {
        return view('finance.cash-out-detail');
    });
    Route::get('/xml-finance-cash-out-detail', function () {
        return view('finance.xml.cash-out-detail');
    });
    Route::get('/finance-cash-out-detail-coa', function () {
        return view('finance.cash-out-detail-coa');
    });
    Route::get('/xml-finance-cash-out-detail-coa', function () {
        return view('finance.xml.cash-out-detail-coa');
    });
    Route::post('/finance-cash-out-detail-update', function () {
        return view('finance.cash-out-detail-update');
    });
    Route::get('/xml-finance-department', function () {
        return view('finance.xml.finance-department');
    });
    Route::get('/finance-cash-transfer-add', function () {
        return view('finance.cash-transfer-add');
    });
    Route::post('/finance-cash-transfer-add-submit', function () {
        return view('finance.cash-transfer-add-submit');
    });
    Route::post('/finance-cash-transfer-add-submit-receive', function () {
        return view('finance.cash-transfer-add-submit-receive');
    });

    Route::get('/finance-cash-transfer', function () {
        return view('finance.cash-transfer');
    });
    Route::get('/xml-finance-cash-transfer', function () {
        return view('finance.xml.cash-transfer');
    });
    Route::post('/finance-cash-transfer-update', function () {
        return view('finance.cash-transfer-update');
    });
    Route::get('/finance-cash-transfer-detail', function () {
        return view('finance.cash-transfer-detail');
    });

    Route::get('/my-reimbursement', function () {
        return view('mymenu.reimbursement');
    });
    Route::get('/xml-my-reimbursement', function () {
        return view('mymenu.xml.reimbursement');
    });

    Route::get('/my-cash-advance', function () {
        return view('mymenu.cash-advance');
    });
    Route::get('/xml-my-cash-advance', function () {
        return view('mymenu.xml.cash-advance');
    });

    Route::get('/finance-cash-advance', function () {
        return view('finance.cash-advance');
    });
    Route::get('/xml-finance-cash-advance', function () {
        return view('finance.xml.cash-advance');
    });
    Route::get('/finance-cash-advance-add', function () {
        return view('finance.cash-advance-add');
    });
    Route::get('/finance-cash-advance-search-user', function () {
        return view('finance.cash-advance-search-user');
    });
    Route::post('/finance-cash-advance-add-submit', function () {
        return view('finance.cash-advance-add-submit');
    });
    Route::post('/finance-cash-advance-update', function () {
        return view('finance.cash-advance-update');
    });
    Route::get('/finance-cash-advance-detail', function () {
        return view('finance.cash-advance-detail');
    });
    Route::get('/xml-finance-cash-advance-detail', function () {
        return view('finance.xml.cash-advance-detail');
    });
    Route::get('/finance-cash-advance-detail-coa', function () {
        return view('finance.cash-advance-detail-coa');
    });
    Route::get('/xml-finance-cash-advance-detail-coa', function () {
        return view('finance.xml.cash-advance-detail-coa');
    });
    Route::get('/finance-cash-advance-detail-coa2', function () {
        return view('finance.cash-advance-detail-coa2');
    });
    Route::get('/xml-finance-cash-advance-detail-coa2', function () {
        return view('finance.xml.cash-advance-detail-coa2');
    });
    Route::post('/finance-cash-advance-detail-update', function () {
        return view('finance.cash-advance-detail-update');
    });
    Route::get('/finance-cash-deposit-add', function () {
        return view('finance.cash-deposit-add');
    });
    Route::get('/finance-cash-deposit', function () {
        return view('finance.cash-deposit');
    });
    Route::get('/xml-finance-cash-deposit', function () {
        return view('finance.xml.cash-deposit');
    });
    Route::post('/finance-cash-deposit-update', function () {
        return view('finance.cash-deposit-update');
    });
    Route::post('/finance-cash-deposit-add-submit', function () {
        return view('finance.cash-deposit-add-submit');
    });
    Route::get('/finance-cash-deposit-detail', function () {
        return view('finance.cash-deposit-detail');
    });
    Route::post('/finance-cash-deposit-detail-submit', function () {
        return view('finance.cash-deposit-detail-submit');
    });

    Route::get('/finance-cash-handle', function () {
        return view('finance.cash-handler');
    });
    Route::post('/finance-cash-handle-update', function () {
        return view('finance.cash-handler-update');
    });
    Route::get('/xml-finance-cash-handler', function () {
        return view('finance.xml.cash-handler');
    });
    Route::get('/finance-cash-handle-add', function () {
        return view('finance.cash-handle-add');
    });
    Route::post('/finance-cash-handle-add-submit', function () {
        return view('finance.cash-handle-add-submit');
    });
    Route::get('/finance-cash-handler-detail', function () {
        return view('finance.cash-handler-detail');
    });
    Route::get('/finance-bankout-reference', function () {
        return view('finance.bankout-reference');
    });
    Route::get('/finance-bankin-reference', function () {
        return view('finance.bankin-reference');
    });
    Route::get('/finance-cashout-reference', function () {
        return view('finance.reference2');
    });
    Route::get('/finance-window-reference', function () {
        return view('finance.reference');
    });
    Route::get('/xml-finance-reference', function () {
        return view('finance.xml.reference');
    });
    //bank
    Route::get('/reference-search', function () {
        return view('finance.reference-search');
    });
    Route::get('/xml-finance-bank', function () {
        return view('finance.xml.finance-bank');
    });
    Route::get('/xml-finance-currency', function () {
        return view('finance.xml.finance-currency');
    });
    Route::get('/finance-bank-in', function () {
        return view('finance.bank-in');
    });
    Route::get('/xml-finance-bank-in', function () {
        return view('finance.xml.bank-in');
    });
    Route::post('/finance-bank-in-update', function () {
        return view('finance.bank-in-update');
    });
    Route::get('/finance-bank-in-detail', function () {
        return view('finance.bank-in-detail');
    });
    Route::get('/xml-finance-bank-in-detail', function () {
        return view('finance.xml.bank-in-detail');
    });
    Route::get('/finance-bank-in-detail-coa', function () {
        return view('finance.bank-in-detail-coa');
    });
    Route::get('/xml-finance-bank-in-detail-coa', function () {
        return view('finance.xml.bank-in-detail-coa');
    });
    Route::post('/finance-bank-in-detail-update', function () {
        return view('finance.bank-in-detail-update');
    });

    Route::get('/finance-bank-advance-detail-ap', function () {
        return view('finance.bank-advance-detail-ap');
    });
    Route::get('/xml-finance-bank-advance-detail-ap', function () {
        return view('finance.xml.bank-advance-detail-ap');
    });

    Route::get('/finance-bank-advance-detail-coa', function () {
        return view('finance.bank-advance-detail-coa');
    });
    Route::get('/xml-finance-bank-advance-detail-coa', function () {
        return view('finance.xml.bank-advance-detail-coa');
    });
    Route::get('/finance-bank-advance-detail-coa2', function () {
        return view('finance.bank-advance-detail-coa2');
    });
    Route::get('/xml-finance-bank-advance-detail-coa2', function () {
        return view('finance.xml.bank-advance-detail-coa2');
    });
    Route::get('/finance-bank-advance', function () {
        return view('finance.bank-advance');
    });
    Route::get('/xml-finance-bank-advance', function () {
        return view('finance.xml.bank-advance');
    });
    Route::get('/finance-bank-advance-outstanding', function () {
        return view('finance.bank-advance-outstanding');
    });
    Route::get('/finance-bank-advance-detail-outstanding', function () {
        return view('finance.bank-advance-detail-outstanding');
    });
    Route::post('/finance-bank-advance-detail-outstanding-submit', function () {
        return view('finance.bank-advance-detail-outstanding-submit');
    });
    Route::get('/xml-finance-bank-advance-outstanding', function () {
        return view('finance.xml.bank-advance-outstanding');
    });
    Route::get('/my-bank-advance-detail', function () {
        return view('mymenu.bank-advance-detail');
    });

    Route::get('/xml-my-bank-advance-detail', function () {
        return view('mymenu.xml.bank-advance-detail');
    });

    Route::get('/my-bank-advance', function () {
        return view('mymenu.bank-advance');
    });

    Route::get('/xml-my-bank-advance', function () {
        return view('mymenu.xml.bank-advance');
    });
    Route::post('/my-bank-advance-add-submit', function () {
        return view('mymenu.bank-advance-add-submit');
    });
    Route::get('/my-bank-advance-add', function () {
        return view('mymenu.bank-advance-add');
    });

    Route::post('/my-bank-advance-add-submit', function () {
        return view('mymenu.bank-advance-add-submit');
    });

    Route::get('/finance-bank-advance-add', function () {
        return view('finance.bank-advance-add');
    });
    Route::get('/finance-bank-advance-search-user', function () {
        return view('finance.bank-advance-search-user');
    });
    Route::post('/finance-bank-advance-add-submit', function () {
        return view('finance.bank-advance-add-submit');
    });
    Route::post('/finance-bank-advance-update', function () {
        return view('finance.bank-advance-update');
    });
    Route::get('/finance-bank-advance-detail', function () {
        return view('finance.bank-advance-detail');
    });
    Route::get('/xml-finance-bank-advance-detail', function () {
        return view('finance.xml.bank-advance-detail');
    });
    Route::post('/finance-bank-advance-detail-update', function () {
        return view('finance.bank-advance-detail-update');
    });


    Route::get('/finance-bank-out', function () {
        return view('finance.bank-out');
    });
    Route::get('/xml-finance-bank-out', function () {
        return view('finance.xml.bank-out');
    });
    Route::post('/finance-bank-out-update', function () {
        return view('finance.bank-out-update');
    });
    Route::get('/finance-bank-out-detail', function () {
        return view('finance.bank-out-detail');
    });
    Route::get('/xml-finance-bank-out-detail', function () {
        return view('finance.xml.bank-out-detail');
    });
    Route::get('/finance-bank-out-detail-coa', function () {
        return view('finance.bank-out-detail-coa');
    });
    Route::get('/xml-finance-bank-out-detail-coa', function () {
        return view('finance.xml.bank-out-detail-coa');
    });
    Route::post('/finance-bank-out-detail-update', function () {
        return view('finance.bank-out-detail-update');
    });

    Route::get('/finance-bank-transfer-add', function () {
        return view('finance.bank-transfer-add');
    });
    Route::post('/finance-bank-transfer-add-submit', function () {
        return view('finance.bank-transfer-add-submit');
    });
    Route::post('/finance-bank-transfer-add-submit-receive', function () {
        return view('finance.bank-transfer-add-submit-receive');
    });

    Route::get('/finance-bank-transfer', function () {
        return view('finance.bank-transfer');
    });
    Route::get('/xml-finance-bank-transfer', function () {
        return view('finance.xml.bank-transfer');
    });
    Route::post('/finance-bank-transfer-update', function () {
        return view('finance.bank-transfer-update');
    });
    Route::get('/finance-bank-transfer-detail', function () {
        return view('finance.bank-transfer-detail');
    });

    Route::get('/finance-bank-withdrawal-add', function () {
        return view('finance.bank-withdrawal-add');
    });
    Route::post('/finance-bank-withdrawal-add-submit', function () {
        return view('finance.bank-withdrawal-add-submit');
    });
    Route::get('/finance-bank-withdrawal', function () {
        return view('finance.bank-withdrawal');
    });
    Route::get('/xml-finance-bank-withdrawal', function () {
        return view('finance.xml.bank-withdrawal');
    });
    Route::post('/finance-bank-withdrawal-update', function () {
        return view('finance.bank-withdrawal-update');
    });
    Route::get('/finance-bank-withdrawal-detail', function () {
        return view('finance.bank-withdrawal-detail');
    });
    Route::post('/finance-bank-withdrawal-add-submit-confirm', function () {
        return view('finance.bank-withdrawal-add-submit-confirm');
    });

    //acounting approval

    Route::get('/accounting-master-pum', function () {
        return view('accounting.pum');
    });
    Route::get('/pum-add', function () {
        return view('accounting.pum-add');
    });
    Route::post('/pum-add-update', function () {
        return view('accounting.pum-add-update');
    });
    Route::get('/xml-pum-add', function () {
        return view('accounting.xml.pum-add');
    });
    Route::post('/pum-update', function () {
        return view('accounting.pum-update');
    });
    Route::get('/xml-accounting-pum', function () {
        return view('accounting.xml.pum');
    });

    Route::get('/accounting-recurring-data', function () {
        return view('accounting.recurring-data');
    });
    Route::get('/accounting-recurring-data-detail', function () {
        return view('accounting.recurring-data-detail');
    });
    Route::post('/accounting-recurring-data-detail-update', function () {
        return view('accounting.recurring-data-detail-update');
    });
    Route::get('/accounting-recurring-manual-exec', function () {
        return view('accounting.recurring-manual-exec');
    });
    Route::post('/accounting-recurring-data-update', function () {
        return view('accounting.recurring-data-update');
    });
    Route::get('/xml-accounting-recurring-data', function () {
        return view('accounting.xml.recurring-data');
    });
    Route::get('/xml-accounting-recurring-data-detail', function () {
        return view('accounting.xml.recurring-data-detail');
    });
    Route::get('/accounting-recurring-data-create-new', function () {
        return view('accounting.recurring-create-new');
    });
    Route::post('/accounting-recurring-create-new-submit', function () {
        return view('accounting.recurring-create-new-submit');
    });
    Route::post('/accounting-recurring-create-new-update', function () {
        return view('accounting.recurring-create-new-update');
    });
    Route::get('/xml-accounting-recurring-cash-out-detail', function () {
        return view('accounting.xml.recurring-cash-out-detail');
    });
    Route::get('/recurring-cash-out-detail-coa', function () {
        return view('accounting.recurring-cash-out-detail-coa');
    });
    Route::get('/xml-recurring-cash-out-detail-coa', function () {
        return view('accounting.xml.recurring-cash-out-detail-coa');
    });


    Route::get('/accounting-recurring-bank-out', function () {
        return view('accounting.recurring-bank-out');
    });
    Route::get('/xml-accounting-recurring-bank-out', function () {
        return view('accounting.xml.recurring-bank-out');
    });

    Route::get('/accounting-recurring-finished', function () {
        return view('accounting.recurring-finished');
    });
    Route::get('/xml-accounting-recurring-finished', function () {
        return view('accounting.xml.recurring-finished');
    });

    Route::get('/accounting-cash-in', function () {
        return view('accounting.cash-in');
    });
    Route::get('/xml-accounting-cash-in', function () {
        return view('accounting.xml.cash-in');
    });
    Route::post('/accounting-cash-in-update', function () {
        return view('accounting.cash-in-update');
    });
    Route::get('/accounting-cash-in-detail', function () {
        return view('accounting.cash-in-detail');
    });
    Route::get('/xml-accounting-cash-in-detail', function () {
        return view('accounting.xml.cash-in-detail');
    });
    Route::get('/accounting-cash-in-detail-coa', function () {
        return view('accounting.cash-in-detail-coa');
    });
    Route::get('/xml-accounting-cash-in-detail-coa', function () {
        return view('accounting.xml.cash-in-detail-coa');
    });
    Route::post('/accounting-cash-in-detail-update', function () {
        return view('accounting.cash-in-detail-update');
    });

    Route::get('/accounting-cash-out', function () {
        return view('accounting.cash-out');
    });
    Route::get('/xml-accounting-cash-out', function () {
        return view('accounting.xml.cash-out');
    });
    Route::post('/accounting-cash-out-update', function () {
        return view('accounting.cash-out-update');
    });
    Route::get('/accounting-cash-out-detail', function () {
        return view('accounting.cash-out-detail');
    });
    Route::get('/xml-accounting-cash-out-detail', function () {
        return view('accounting.xml.cash-out-detail');
    });
    Route::get('/accounting-cash-out-detail-coa', function () {
        return view('accounting.cash-out-detail-coa');
    });
    Route::get('/xml-accounting-cash-out-detail-coa', function () {
        return view('accounting.xml.cash-out-detail-coa');
    });
    Route::post('/accounting-cash-out-detail-update', function () {
        return view('accounting.cash-out-detail-update');
    });

    Route::get('/accounting-cash-transfer-add', function () {
        return view('accounting.cash-transfer-add');
    });
    Route::post('/accounting-cash-transfer-add-submit', function () {
        return view('accounting.cash-transfer-add-submit');
    });
    Route::post('/accounting-cash-transfer-add-submit-receive', function () {
        return view('accounting.cash-transfer-add-submit-receive');
    });

    Route::get('/accounting-cash-transfer', function () {
        return view('accounting.cash-transfer');
    });
    Route::get('/xml-accounting-cash-transfer', function () {
        return view('accounting.xml.cash-transfer');
    });
    Route::post('/accounting-cash-transfer-update', function () {
        return view('accounting.cash-transfer-update');
    });
    Route::get('/accounting-cash-transfer-detail', function () {
        return view('accounting.cash-transfer-detail');
    });

    Route::get('/accounting-cash-advance', function () {
        return view('accounting.cash-advance');
    });
    Route::get('/xml-accounting-cash-advance', function () {
        return view('accounting.xml.cash-advance');
    });
    Route::get('/accounting-cash-advance-add', function () {
        return view('accounting.cash-advance-add');
    });
    Route::get('/accounting-cash-advance-search-user', function () {
        return view('accounting.cash-advance-search-user');
    });
    Route::post('/accounting-cash-advance-add-submit', function () {
        return view('accounting.cash-advance-add-submit');
    });
    Route::post('/accounting-cash-advance-update', function () {
        return view('accounting.cash-advance-update');
    });
    Route::post('/accounting-cash-advance-detail-update', function () {
        return view('accounting.cash-advance-detail-update');
    });
    Route::get('/accounting-cash-advance-detail', function () {
        return view('accounting.cash-advance-detail');
    });
    Route::get('/accounting-cash-advance-detail-coa', function () {
        return view('accounting.cash-advance-detail-coa');
    });
    Route::get('/xml-accounting-cash-advance-detail-coa', function () {
        return view('accounting.xml.cash-advance-detail-coa');
    });
    Route::get('/xml-accounting-cash-advance-detail', function () {
        return view('accounting.xml.cash-advance-detail');
    });

    //accounting bank advanced posting

    Route::get('/accounting-bank-advance', function () {
        return view('accounting.bank-advance');
    });
    Route::get('/xml-accounting-bank-advance', function () {
        return view('accounting.xml.bank-advance');
    });
    Route::get('/accounting-bank-advance-add', function () {
        return view('accounting.bank-advance-add');
    });
    Route::get('/accounting-bank-advance-search-user', function () {
        return view('accounting.bank-advance-search-user');
    });
    Route::post('/accounting-bank-advance-add-submit', function () {
        return view('accounting.bank-advance-add-submit');
    });
    Route::post('/accounting-bank-advance-update', function () {
        return view('accounting.bank-advance-update');
    });
    Route::post('/accounting-bank-advance-detail-update', function () {
        return view('accounting.bank-advance-detail-update');
    });
    Route::get('/accounting-bank-advance-detail', function () {
        return view('accounting.bank-advance-detail');
    });
    Route::get('/accounting-bank-advance-detail-coa', function () {
        return view('accounting.bank-advance-detail-coa');
    });
    Route::get('/xml-accounting-bank-advance-detail-coa', function () {
        return view('accounting.xml.bank-advance-detail-coa');
    });
    Route::get('/xml-accounting-bank-advance-detail', function () {
        return view('accounting.xml.bank-advance-detail');
    });
    // Cash Deposit

    Route::get('/accounting-cash-deposit-add', function () {
        return view('accounting.cash-deposit-add');
    });
    Route::get('/accounting-cash-deposit', function () {
        return view('accounting.cash-deposit');
    });
    Route::get('/xml-accounting-cash-deposit', function () {
        return view('accounting.xml.cash-deposit');
    });
    Route::post('/accounting-cash-deposit-update', function () {
        return view('accounting.cash-deposit-update');
    });
    Route::post('/accounting-cash-deposit-detail-submit', function () {
        return view('accounting.cash-deposit-detail-submit');
    });
    Route::get('/accounting-cash-deposit-detail', function () {
        return view('accounting.cash-deposit-detail');
    });


    //bank

    Route::get('/xml-accounting-bank', function () {
        return view('accounting.xml.accounting-bank');
    });
    Route::get('/xml-accounting-currency', function () {
        return view('accounting.xml.accounting-currency');
    });
    Route::get('/accounting-bank-in', function () {
        return view('accounting.bank-in');
    });
    Route::get('/xml-accounting-bank-in', function () {
        return view('accounting.xml.bank-in');
    });
    Route::post('/accounting-bank-in-update', function () {
        return view('accounting.bank-in-update');
    });
    Route::get('/accounting-bank-in-detail', function () {
        return view('accounting.bank-in-detail');
    });
    Route::get('/xml-accounting-bank-in-detail', function () {
        return view('accounting.xml.bank-in-detail');
    });
    Route::get('/accounting-bank-in-detail-coa', function () {
        return view('accounting.bank-in-detail-coa');
    });
    Route::get('/xml-accounting-bank-in-detail-coa', function () {
        return view('accounting.xml.bank-in-detail-coa');
    });
    Route::post('/accounting-bank-in-detail-update', function () {
        return view('accounting.bank-in-detail-update');
    });

    Route::get('/accounting-bank-out', function () {
        return view('accounting.bank-out');
    });
    Route::get('/xml-accounting-bank-out', function () {
        return view('accounting.xml.bank-out');
    });
    Route::post('/accounting-bank-out-update', function () {
        return view('accounting.bank-out-update');
    });
    Route::get('/accounting-bank-out-detail', function () {
        return view('accounting.bank-out-detail');
    });
    Route::get('/xml-accounting-bank-out-detail', function () {
        return view('accounting.xml.bank-out-detail');
    });
    Route::get('/accounting-bank-out-detail-coa', function () {
        return view('accounting.bank-out-detail-coa');
    });
    Route::get('/xml-accounting-bank-out-detail-coa', function () {
        return view('accounting.xml.bank-out-detail-coa');
    });
    Route::post('/accounting-bank-out-detail-update', function () {
        return view('accounting.bank-out-detail-update');
    });

    Route::get('/accounting-bank-transfer-add', function () {
        return view('accounting.bank-transfer-add');
    });
    Route::post('/accounting-bank-transfer-add-submit', function () {
        return view('accounting.bank-transfer-add-submit');
    });

    Route::get('/accounting-bank-transfer', function () {
        return view('accounting.bank-transfer');
    });
    Route::get('/xml-accounting-bank-transfer', function () {
        return view('accounting.xml.bank-transfer');
    });
    Route::post('/accounting-bank-transfer-update', function () {
        return view('accounting.bank-transfer-update');
    });
    Route::get('/accounting-bank-transfer-detail', function () {
        return view('accounting.bank-transfer-detail');
    });
    Route::post('/accounting-bank-transfer-add-submit-receive', function () {
        return view('accounting.bank-transfer-add-submit-receive');
    });

    Route::get('/accounting-bank-withdrawal', function () {
        return view('accounting.bank-withdrawal');
    });
    Route::get('/xml-accounting-bank-withdrawal', function () {
        return view('accounting.xml.bank-withdrawal');
    });
    Route::post('/accounting-bank-withdrawal-update', function () {
        return view('accounting.bank-withdrawal-update');
    });
    Route::get('/accounting-bank-withdrawal-detail', function () {
        return view('accounting.bank-withdrawal-detail');
    });
    Route::post('/accounting-bank-withdrawal-add-submit-confirm', function () {
        return view('accounting.bank-withdrawal-add-submit-confirm');
    });

    ///producrement
    Route::get('/po-contract-data', function () {
        return view('procurement.contract-data');
    });
    Route::get('/add-contract-data', function () {
        return view('procurement.add-contract-data');
    });
    Route::post('/add-contract-data-submit', function () {
        return view('procurement.add-contract-data-submit');
    });
    Route::get('/xml-po-contract-data', function () {
        return view('procurement.xml.contract-data');
    });
    Route::get('/add-receive-invoice', function () {
        return view('procurement.add-receive-invoice');
    });
    Route::post('/add-receive-invoice-submit', function () {
        return view('procurement.add-receive-invoice-submit');
    });
    Route::get('/po-receive-invoice', function () {
        return view('procurement.po-receive-invoice');
    });
    Route::get('/search-po-manual', function () {
        return view('procurement.po-search-manual');
    });
    Route::get('/search-supplier', function () {
        return view('procurement.search-supplier');
    });
    Route::get('/po-receive-invoice-detail', function () {
        return view('procurement.po-receive-invoice-detail');
    });
    Route::post('/po-receive-invoice-detail-submit', function () {
        return view('procurement.po-receive-invoice-detail-submit');
    });
    Route::get('/printfpp_po', function () {
        return view('procurement.prints.printfpp_po');
    });
    Route::get('/po-receive-invoice-detail', function () {
        return view('procurement.po-receive-invoice-detail');
    });
    Route::get('/xml-po-receive-invoice', function () {
        return view('procurement.xml.po-receive-invoice');
    });
    Route::get('/po-invoice-management', function () {
        return view('procurement.po-invoice-management');
    });
    Route::get('/xml-po-invoice-management', function () {
        return view('procurement.xml.po-invoice-management');
    });
    Route::get('/po-invoice-history', function () {
        return view('procurement.po-receive-invoice-history');
    });
    Route::get('/xml-po-receive-invoice-history', function () {
        return view('procurement.xml.po-receive-invoice-history');
    });
    Route::get('/po-receive-invoice-history-detail', function () {
        return view('procurement.po-receive-invoice-history-detail');
    });
    Route::get('/search-po', function () {
        return view('assets.search-po');
    });
    Route::get('/purchasing-master-vendor', function () {
        return view('procurement.master-vendor');
    });
    Route::get('/xml-purchasing-master-vendor', function () {
        return view('procurement.xml.master-vendor');
    });
    Route::get('/purchasing-master-vendor-detail', function () {
        return view('procurement.master-vendor-detail');
    });
    Route::post('/master-vendor-detail-submit', function () {
        return view('procurement.master-vendor-detail-submit');
    });
    Route::get('/purchasing-master-vendor-new', function () {
        return view('procurement.master-vendor-new');
    });
    Route::post('/master-vendor-new-submit', function () {
        return view('procurement.master-vendor-new-submit');
    });
    Route::get('/inventory-stock-count-new', function () {
        return view('assets.inventory-stock-count-new');
    });
    Route::get('/inventory-stock-count', function () {
        return view('assets.inventory-stock-count');
    });
    Route::get('/xml-inventory-stock-count', function () {
        return view('assets.xml.inventory-stock-count');
    });
    Route::get('/inventory-stock-count-detail', function () {
        return view('assets.inventory-stock-count-detail');
    });
    Route::get('/xml-inventory-stock-count-detail', function () {
        return view('assets.xml.inventory-stock-count-detail');
    });
    Route::post('/inventory-stock-count-detail-update', function () {
        return view('assets.inventory-stock-count-detail-update');
    });
    Route::post('/inventory-stock-count-detail-submit', function () {
        return view('assets.inventory-stock-count-detail-submit');
    });
    Route::get('/xml-inventory-stock-count-final', function () {
        return view('assets.xml.inventory-stock-count-final');
    });
    Route::get('/search-produk', function () {
        return view('assets.search-produk');
    });
    Route::get('/inventory-adjustment', function () {
        return view('assets.inventory-adjustment');
    });
    Route::post('/inventory-adjustment-submit', function () {
        return view('assets.inventory-adjustment-submit');
    });
    Route::get('/xml-inventory-adjustment', function () {
        return view('assets.xml.inventory-adjustment');
    });
    Route::get('/inventory-incoming', function () {
        return view('assets.inventory-incoming');
    });
    Route::get('/xml-inventory-incoming', function () {
        return view('assets.xml.inventory-incoming');
    });
    Route::get('/inventory-incoming-detail', function () {
        return view('assets.inventory-incoming-detail');
    });
    Route::get('/inventory-incoming-detail2', function () {
        return view('assets.inventory-incoming-detail2');
    });
    Route::get('/xml-inventory-incoming-detail', function () {
        return view('assets.xml.inventory-incoming-detail');
    });
    Route::post('/inventory-incoming-detail-submit', function () {
        return view('assets.inventory-incoming-detail-submit');
    });
    Route::post('/inventory-incoming-detail-submit2', function () {
        return view('assets.inventory-incoming-detail-submit2');
    });
    Route::get('/inventory-incoming-new', function () {
        return view('assets.inventory-incoming-new');
    });;

    Route::post('/inventory-incoming-detail-update2', function () {
        return view('assets.inventory-incoming-detail-update2');
    });
    Route::post('/inventory-incoming-new-submit', function () {
        return view('assets.inventory-incoming-new-submit');
    });
    Route::post('/inventory-incoming-new-update', function () {
        return view('assets.inventory-incoming-new-update');
    });
    Route::get('/xml-inventory-incoming-new', function () {
        return view('assets.xml.inventory-incoming-new');
    });
    Route::get('/inventory-request', function () {
        return view('assets.inventory-request');
    });
    Route::get('/approval-stock', function () {
        return view('project.approval-stock');
    });
    Route::get('/approval-stock-detail', function () {
        return view('project.approval-stock-detail');
    });
    Route::get('/xml-approval-stock', function () {
        return view('project.xml.approval-stock');
    });
    Route::get('/approval-purchase', function () {
        return view('project.approval-purchase');
    });
    Route::get('/xml-approval-purchase', function () {
        return view('project.xml.pr-request-approval');
    });
    Route::get('/approval-purchase-detail', function () {
        return view('project.approval-purchase-detail');
    });

    Route::get('/inventory-request-management', function () {
        return view('assets.inventory-request-management');
    });
    Route::get('/xml-inventory-request-management', function () {
        return view('assets.xml.inventory-request-management');
    });
    Route::get('/inventory-request-management-detail', function () {
        return view('assets.inventory-request-management-detail');
    });
    Route::get('/inventory-request-management-detail2', function () {
        return view('assets.inventory-request-management-detail2');
    });
    Route::get('/xml-inventory-request-management-detail', function () {
        return view('assets.xml.inventory-request-management-detail');
    });
    Route::get('/xml-inventory-request-management-detail2', function () {
        return view('assets.xml.inventory-request-management-detail2');
    });
    Route::post('/inventory-request-management-detail2-update', function () {
        return view('assets.inventory-request-management-detail2-update');
    });
    Route::post('/inventory-request-management-detail2-submit', function () {
        return view('assets.inventory-request-management-detail2-submit');
    });
    Route::post('/inventory-request-management-submit', function () {
        return view('assets.inventory-request-management-submit');
    });
    Route::post('/inventory-request-management-detail-update', function () {
        return view('assets.inventory-request-management-detail-update');
    });
    Route::post('/inventory-request-management-detail-submit', function () {
        return view('assets.inventory-request-management-detail-submit');
    });
    Route::post('/inventory-request-update', function () {
        return view('assets.inventory-request-update');
    });
    Route::get('/inventory-request-product-list', function () {
        return view('assets.inventory-request-product-list');
    });
    Route::post('/inventory-request-submit', function () {
        return view('assets.inventory-request-submit');
    });
    Route::get('/xml-inventory-request-product-lists', function () {
        return view('assets.xml.inventory-request-product-list');
    });
    Route::get('/inventory-lists', function () {
        return view('assets.inventory-lists');
    });
    Route::get('/xml-inventory-lists', function () {
        return view('assets.xml.inventory-lists');
    });
    Route::get('/inventory-lists-detail', function () {
        return view('assets.inventory-lists-detail');
    });
    Route::get('/xml-inventory-lists-detail', function () {
        return view('assets.xml.inventory-lists-detail');
    });
    Route::get('/asset-lists', function () {
        return view('assets.lists');
    });
    Route::get('/asset-management-incoming', function () {
        return view('assets.management-incoming');
    });
    Route::get('/asset-lists-detail', function () {
        return view('assets.lists-detail');
    });
    Route::post('/asset-lists-detail-submit', function () {
        return view('assets.lists-detail-submit');
    });
    Route::post('/asset-lists-stnk-update', function () {
        return view('assets.lists-stnk-update');
    });
    Route::post('/asset-lists-kir-update', function () {
        return view('assets.lists-kir-update');
    });
    Route::post('/asset-lists-photo-upload', function () {
        return view('assets.lists-photo-upload');
    });
    Route::post('/asset-lists-photo-delete', function () {
        return view('assets.lists-photo-delete');
    });
    Route::get('/xml-asset-lists', function () {
        return view('assets.xml.asset-lists');
    });
    Route::get('/asset-master-bin', function () {
        return view('assets.master-bin');
    });
    Route::get('/xml-asset-master-bin', function () {
        return view('assets.xml.master-bin');
    });
    Route::post('/asset-master-bin-update', function () {
        return view('assets.master-bin-update');
    });
    Route::get('/asset-master-product-code', function () {
        return view('procurement.master-product-code');
    });
    Route::get('/xml-master-product-code', function () {
        return view('procurement.xml.master-product-code');
    });
    Route::post('/master-product-code-update', function () {
        return view('procurement.master-product-code-update');
    });
    Route::get('/purchasing-master-product', function () {
        return view('procurement.master-product-code');
    });
    Route::get('/xml-master-product-code', function () {
        return view('procurement.xml.master-product-code');
    });
    Route::get('/master-product-code-detail', function () {
        return view('procurement.master-product-code-detail');
    });
    Route::post('/master-product-code-detail-submit', function () {
        return view('procurement.master-product-code-detail-submit');
    });
    Route::get('/master-product-code-new', function () {
        return view('procurement.master-product-code-new');
    });
    Route::post('/master-product-code-new-submit', function () {
        return view('procurement.master-product-code-new-submit');
    });

    Route::get('/purchasing-request-new', function () {
        return view('procurement.pr-request-new');
    });
    Route::post('/pr-request-new-update', function () {
        return view('procurement.pr-request-new-update');
    });
    Route::post('/pr-request-new-submit', function () {
        return view('procurement.pr-request-new-submit');
    });
    Route::get('/pr-load-sub', function () {
        return view('procurement.pr-load-sub');
    });
    Route::get('/pr-load-subcat', function () {
        return view('procurement.pr-load-subcat');
    });
    Route::get('/pr-load-subcat2', function () {
        return view('procurement.pr-load-subcat2');
    });
    Route::get('/purchasing-product-list', function () {
        return view('procurement.purchasing-product-list');
    });
    Route::get('/xml-purchasing-product-lists', function () {
        return view('procurement.xml.purchasing-product-list');
    });
    Route::get('/purchasing-request-approval', function () {
        return view('procurement.pr-request-approval');
    });
    Route::get('/xml-purchasing-request-approval', function () {
        return view('procurement.xml.pr-request-approval');
    });
    Route::get('/purchasing-request-approval-detail', function () {
        return view('procurement.pr-request-approval-detail');
    });
    Route::post('/purchasing-request-approval-detail-submit', function () {
        return view('procurement.pr-request-approval-detail-submit');
    });
    Route::post('/purchasing-request-approval-detail-update', function () {
        return view('procurement.pr-request-approval-detail-update');
    });
    Route::post('/purchasing-request-approval-detail-reject', function () {
        return view('procurement.pr-request-approval-detail-reject');
    });
    Route::get('/xml-purchasing-request-approval-detail', function () {
        return view('procurement.xml.pr-request-approval-detail');
    });
    Route::get('/purchasing-request-outstanding', function () {
        return view('procurement.pr-request-outstanding');
    });
    Route::get('/xml-pr-request-outstanding', function () {
        return view('procurement.xml.pr-request-outstanding');
    });
    Route::post('/purchasing-request-outstanding-update', function () {
        return view('procurement.pr-request-outstanding-update');
    });
    Route::get('/po-input-vendor', function () {
        return view('procurement.po-input-vendor');
    });
    Route::post('/po-input-vendor-submit', function () {
        return view('procurement.po-input-vendor-submit');
    });
    Route::get('/purchasing-order-approval', function () {
        return view('procurement.purchasing-order-approval');
    });
    Route::get('/xml-purchasing-order-approval', function () {
        return view('procurement.xml.purchasing-order-approval');
    });

    Route::get('/purchasing-order-collection', function () {
        return view('procurement.purchasing-order-collection');
    });
    Route::get('/xml-po-collection', function () {
        return view('procurement.xml.po-collection');
    });
    Route::get('/purchasing-order-collection-detail', function () {
        return view('procurement.purchasing-order-collection-detail');
    });
    Route::get('/purchasing-order-vendor-selection', function () {
        return view('procurement.purchasing-order-vendor-selection');
    });
    Route::get('/xml-purchasing-order-vendor-selection', function () {
        return view('procurement.xml.purchasing-order-vendor-selection');
    });
    Route::get('/purchasing-order-pending', function () {
        return view('procurement.purchasing-order-pending');
    });
    Route::get('/purchasing-order-cancel', function () {
        return view('procurement.purchasing-order-cancel');
    });
    Route::get('/purchasing-order-rfq', function () {
        return view('humanresources.procurement.purchasing-order-rfq');
    });
    Route::get('/xml-purchasing-order-rfq', function () {
        return view('humanresources.procurement.xml.purchasing-order-rfq');
    });

Route::get('/pr-outstanding-list', function () {
        return view('humanresources.procurement.pr-outstanding-list');
    });
    Route::get('/xml-pr-outstanding-list', function () {
        return view('humanresources.procurement.xml.pr-outstanding-list');
    });

    

Route::get('/purchase-request-detail-editpr', [ProcurementController::class, 'detailPREdit']);
Route::post('/cancel-pr', [ProcurementController::class, 'cancelPR']);

    Route::get('/purchasing-order-rfq-created', [ProcurementController::class, 'createRFQForm']);

    Route::get('/rfq-approved-pr-list', [ProcurementController::class, 'getApprovedPRForRFQ']);

    Route::get('/rfq-edit-panel', [ProcurementController::class, 'getRFQEditPanel']);

Route::post('/rfq-update', [ProcurementController::class, 'updateRFQData']);

Route::get('/rfq-preview', [ProcurementController::class, 'previewRFQ']);
Route::get('/rfq-print', [ProcurementController::class, 'printRFQ']);
Route::post('/rfq-send-wa', [ProcurementController::class, 'sendRFQWhatsApp']);
Route::post('/rfq-send-email', [ProcurementController::class, 'sendRFQEmail']);

// Route::post('cancel-rfq-quotation', [ProcurementController::class, 'cancelRFQQuotation']);


Route::post('cancel-quotation', [ProcurementController::class, 'cancelQuotation']);

// Create PO Emergency (Bypass PR / RFQ / QTN)
Route::get('/po-emergency-form', [ProcurementController::class, 'createEmergencyPOForm'])->name('po.emergency.form');
Route::post('/po-emergency-store', [ProcurementController::class, 'storeEmergencyPO'])->name('po.emergency.store');


// Halaman & XML Purchase Order List (Single-Click via Button)
Route::get('/purchase-order-list', [ProcurementController::class, 'purchaseOrderListIndex'])->name('po.list');
Route::get('/xml-purchase-order-list', [ProcurementController::class, 'xmlPurchaseOrderList'])->name('po.xml.list');

// Detail, Edit & Update PO
Route::get('/po-detail', [ProcurementController::class, 'detailPO'])->name('po.detail');
Route::get('/po-edit-form', [ProcurementController::class, 'editPOForm'])->name('po.edit.form');
Route::post('/po-update', [ProcurementController::class, 'updatePO'])->name('po.update');

// Approve, Cancel & Print PO
Route::post('/po-approve', [ProcurementController::class, 'approvePO'])->name('po.approve');
Route::post('/po-cancel', [ProcurementController::class, 'cancelPO'])->name('po.cancel');
Route::get('/po-print', [ProcurementController::class, 'printPO'])->name('po.print');

// Kirim PO Otomatis via WhatsApp & Email
Route::post('/po-send-whatsapp', [ProcurementController::class, 'sendPOWhatsApp'])->name('po.send.wa');
Route::post('/po-send-email', [ProcurementController::class, 'sendPOEmail'])->name('po.send.email');



    Route::get('/purchasing-quotation', function () {
        return view('humanresources.procurement.purchasing-quotation');
    });
    Route::get('/xml-purchasing-quotation', function () {
        return view('humanresources.procurement.xml.purchasing-quotation');
    });

    // Route::get('/qtn-create-detail', function () {
    //     return view('procurement.qtn-create-detail');
    // });

    Route::get('/qtn-create-detail', [ProcurementController::class, 'createDetail']);
    

    Route::get('/purchasing-order-approved', function () {
        return view('procurement.purchasing-order-approved');
    });

    Route::get('/xml-purchasing-order-approved', function () {
        return view('procurement.xml.purchasing-order-approved');
    });
    Route::get('/purchasing-order-approved-detail', function () {
        return view('procurement.purchasing-order-approved-detail');
    });
    Route::get('/purchasing-request-cancelation', function () {
        return view('procurement.pr-request-cancelation');
    });
    Route::get('/purchasing-request-cancelation-detail', function () {
        return view('procurement.pr-request-cancelation-detail');
    });
    Route::get('/xml-pr-request-cancelation', function () {
        return view('procurement.xml.pr-request-cancelation');
    });
    Route::get('/purchasing-request-cancelation', function () {
        return view('procurement.pr-request-cancelation');
    });
    Route::get('/xml-pr-request-cancelation', function () {
        return view('procurement.xml.pr-request-cancelation');
    });
    Route::get('/purchasing-order-price-input-detail', function () {
        return view('procurement.purchasing-order-price-input-detail');
    });
    Route::get('/printout_po', function () {
        return view('procurement.prints.printout_po');
    });
    Route::get('/purchasing-order-approval-detail', function () {
        return view('procurement.purchasing-order-approval-detail');
    });
    Route::get('/xml-purchasing-order-approval-detail', function () {
        return view('procurement.xml.purchasing-order-approval-detail');
    });
    Route::post('/purchasing-order-price-input-detail-update', function () {
        return view('procurement.purchasing-order-price-input-detail-update');
    });
    Route::post('/purchasing-order-price-input-detail-submit', function () {
        return view('procurement.purchasing-order-price-input-detail-submit');
    });
    Route::post('/purchasing-order-price-input-detail-submit2', function () {
        return view('procurement.purchasing-order-price-input-detail-submit2');
    });
    Route::post('/purchasing-order-approval-detail-submit', function () {
        return view('procurement.purchasing-order-approval-detail-submit');
    });
    Route::post('/purchasing-order-approval-detail-submit2', function () {
        return view('procurement.purchasing-order-approval-detail-submit2');
    });
    Route::get('/xml-purchasing-order-input-price-detail', function () {
        return view('procurement.xml.purchasing-order-input-price-detail');
    });
    Route::get('/purchasing-order-approval-reject1', function () {
        return view('procurement.purchasing-order-approval-reject1');
    });
    Route::get('/xml-purchasing-order-approval', function () {
        return view('procurement.xml.purchasing-order-approval');
    });
    Route::get('/purchasing-order-price-input', function () {
        return view('procurement.purchasing-order-price-input');
    });
    Route::get('/xml-purchasing-order-price-input', function () {
        return view('procurement.xml.purchasing-order-price-input');
    });
    Route::post('/purchasing-cancelation-detail-submit', function () {
        return view('procurement.pr-request-cancelation-detail-submit');
    });
    Route::get('/hr-report-tax', function () {
        return view('humanresources.report.tax');
    });
    Route::get('/xml-hr-report-tax', function () {
        return view('humanresources.report.xml.tax');
    });
    Route::get('/hr-report-bpjs', function () {
        return view('humanresources.report.bpjs');
    });
    Route::get('/xml-hr-report-bpjs', function () {
        return view('humanresources.report.xml.bpjs');
    });
    Route::get('/hr-report-outstanding-recruitment', function () {
        return view('humanresources.report.outstanding-recruitment');
    });
    Route::get('/xml-hr-report-outstanding-recruitment', function () {
        return view('humanresources.report.xml.outstanding-recruitment');
    });
    Route::get('/recruitment-requisition', [HCGARequisitionController::class, 'index'])->name('hrd-recruitment-requisition');
    Route::get('/recruitment-requisition-detail', [HCGARequisitionController::class, 'detail'])->name('hrd-recruitment-requisition-detail');
    Route::get('/requisition-lists-detail', [HCGARequisitionController::class, 'detail']);
    Route::post('/requisition-submit', function () {
        return view('humanresources.recruitment.requisition-submit');
    });
    Route::get('/xml-recruitment-requisition', function () {
        return view('humanresources.recruitment.xml.requisition');
    });
    Route::get('/xml-requisition-lists', function () {
        return view('humanresources.recruitment.xml.requisition');
    });
    Route::get('/requisition-new', [HCGARequisitionController::class, 'create'])->name('hrd-requisition-new');
    Route::post('/recruitment-requisition-new-submit', [HCGARequisitionController::class, 'store']);
    Route::get('/requisition-new-po', function () {
        return view('humanresources.recruitment.requisition-new-po');
    });
    Route::post('/requisition-new-po-submit', function () {
        return view('humanresources.recruitment.requisition-new-po-submit');
    });
    Route::get('/recruitment-requisition-approval', [App\Http\Controllers\HCGA\RequisitionApprovalController::class, 'index'])->name('hrd-recruitment-requisition-approval');
    Route::get('/xml-recruitment-requisition-approval', [App\Http\Controllers\HCGA\RequisitionApprovalController::class, 'data']);
    Route::post('/requisition-approval-update', [App\Http\Controllers\HCGA\RequisitionApprovalController::class, 'update']);
    Route::get('/xml-sales-po-lists-detail', function () {
        return view('humanresources.recruitment.xml.sales-po-lists-detail');
    });
    Route::get('/hrd-master-template', function () {
        return view('humanresources.recruitment.hrd-master-template');
    });
    Route::post('/hrd-master-template-submit', function () {
        return view('humanresources.recruitment.hrd-master-template-submit');
    });
    Route::get('/hrd-master-template-detail', function () {
        return view('humanresources.recruitment.hrd-master-template-detail');
    });
    Route::post('/hrd-master-template-new-submit', function () {
        return view('humanresources.recruitment.hrd-master-template-new-submit');
    });
    Route::post('/hrd-master-template-detail-submit', function () {
        return view('humanresources.recruitment.hrd-master-template-detail-submit');
    });
    Route::get('/xml-recruitment-template', function () {
        return view('humanresources.recruitment.xml.recruitment-template');
    });
    Route::get('/hrd-master-template-new', function () {
        return view('humanresources.recruitment.hrd-master-template-new');
    });
    Route::get('/xml-hrd-master-template', function () {
        return view('humanresources.recruitment.xml.hrd-master-template');
    });
    Route::post('/sales-po-lists-update', function () {
        return view('humanresources.recruitment.sales-po-lists-update');
    });
    Route::get('/recruitment-new', function () {
        return view('humanresources.recruitment.recruitment-new');
    });
    Route::post('/recruitment-new-submit', [HCGARecruitmentNewSubmitController::class, 'store']);
    Route::get("/recruitment-new-inline", function () {
        return view("humanresources.recruitment.recruitment-new-inline");
    });
    Route::get('/recruitment-test-result', function () {
        return view('humanresources.recruitment.recruitment-test-result');
    });
    Route::get('/xml-recruitment-test-result', function () {
        return view('humanresources.recruitment.xml.recruitment-test-result');
    });
    Route::get('/recruitment-test-result-detail', function () {
        return view('humanresources.recruitment.recruitment-test-result-detail');
    });
    Route::post('/recruitment-test-result-detail-submit', function () {
        return view('humanresources.recruitment.recruitment-test-result-detail-submit');
    });
    Route::get('/recruitment-data', function () {
        return view('humanresources.recruitment.recruitment-data');
    });
    Route::post('/recruitment-data-columns-save', [HCGARecruitmentCandidateBatchController::class, 'saveColumns']);
    Route::get('/xml-recruitment-data', function () {
        return view('humanresources.recruitment.xml.recruitment-data');
    });

    // Batch Action: Create Candidate User Accounts
    Route::post('/recruitment-data-batch-create-user', [HCGARecruitmentCandidateBatchController::class, 'batchCreateUser']);

    // Batch Action: Update Position / Link Requisition PTK (Approved)
    Route::post('/recruitment-data-batch-update-position', [HCGARecruitmentCandidateBatchController::class, 'batchUpdatePosition']);
    Route::get('/recruitment-pending', function () {
        return view('humanresources.recruitment.recruitment-pending');
    });
    Route::get('/recruitment-pending-detail', function () {
        return view('humanresources.recruitment.recruitment-pending-detail');
    });
    Route::get('/recruitment-outstanding', function () {
        return view('humanresources.recruitment.recruitment-outstanding');
    });
    Route::get('/xml-recruitment-outstanding', function () {
        return view('humanresources.recruitment.xml.recruitment-outstanding');
    });
    Route::get('/recruitment-pending-detail2', function () {
        return view('humanresources.recruitment.recruitment-pending-detail2');
    });
    Route::post('/recruitment-pending-detail2-submit', function () {
        return view('humanresources.recruitment.recruitment-pending-detail2-submit');
    });
    Route::get('/xml-recruitment-pending', function () {
        return view('humanresources.recruitment.xml.recruitment-pending');
    });
    Route::get('/recruitment-candidate-analisys', [HCGACandidateAnalysisController::class, 'index']);
    Route::get('/recruitment-candidate-analysis', [HCGACandidateAnalysisController::class, 'index']);
    Route::get('/xml-recruitment-candidate-analysis', [HCGACandidateAnalysisController::class, 'data']);
    Route::get('/recruitment-candidate-analysis-detail', [HCGACandidateAnalysisController::class, 'detail']);
    Route::post('/recruitment-candidate-analysis-detail-submit', [HCGACandidateAnalysisController::class, 'store']);
    Route::post('/recruitment-data-submit', function () {
        return view('humanresources.recruitment.recruitment-data-submit');
    });
    Route::get('/recruitment-lists-detail', function () {
        return view('humanresources.recruitment.recruitment-lists-detail');
    });
    Route::get('/recruitment-lists-detail-data', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-data');
    });
    Route::get('/recruitment-document', function () {
        return view('humanresources.recruitment.recruitment-document');
    });
    Route::get('/xml-recruitment-document', function () {
        return view('humanresources.recruitment.xml.recruitment-document');
    });
    Route::get('/recruitment-document-detail', function () {
        return view('humanresources.recruitment.recruitment-document-detail');
    });
    Route::post('/recruitment-document-detail-submit', function () {
        return view('humanresources.recruitment.recruitment-document-detail-submit');
    });
    Route::get('/recruitment-document-approval-detail', function () {
        return view('humanresources.recruitment.recruitment-document-approval-detail');
    });
    Route::get('/recruitment-notification', function () {
        return view('humanresources.recruitment.recruitment-notification');
    });
    Route::post('/recruitment-notification-submit', function () {
        return view('humanresources.recruitment.recruitment-notification-submit');
    });

    Route::get('/xml-recruitment-notification', function () {
        return view('humanresources.recruitment.xml.recruitment-notification');
    });
    Route::get('/recruitment-interview', [HCGAInterviewController::class, 'index']);
    Route::get('/xml-recruitment-interview', [HCGAInterviewController::class, 'data']);
    Route::get('/recruitment-interview-detail', [HCGAInterviewController::class, 'detail']);
    Route::post('/recruitment-interview-detail-submit', [HCGAInterviewController::class, 'store']);
    Route::get('/sales-proforma-ba', function () {
        return view('sales.proforma-ba');
    });
    Route::get('/xml-sales-proforma-ba', function () {
        return view('sales.xml.proforma-ba');
    });
    Route::get('/sales-proforma-ba-detail', function () {
        return view('sales.proforma-ba-detail');
    });
    Route::get('/sales-proforma-ba-detail2', function () {
        return view('sales.proforma-ba-detail2');
    });
    Route::get('/xml-sales-proforma-ba-detail', function () {
        return view('sales.xml.proforma-ba-detail');
    });
    Route::post('/sales-proforma-ba-detail-submit', function () {
        return view('sales.proforma-ba-detail-submit');
    });
    Route::post('/sales-proforma-ba-detail2-submit', function () {
        return view('sales.proforma-ba-detail2-submit');
    });
    Route::get('/badownload', function () {
        return view('sales.badownload');
    });
    Route::get('/baladownload', function () {
        return view('sales.baladownload');
    });
    Route::get('/bala2download', function () {
        return view('sales.bala2download');
    });



    // project
    Route::get('/opportunity-timeline-file', function () {
        return view('project.opportunity-timeline-file');
    });
    Route::get('/project-stock', function () {
        return view('project.project-stock');
    });
    Route::get('/project-stock-detail', function () {
        return view('project.project-stock-detail');
    });
    Route::get('/project-stock-add', function () {
        return view('project.project-stock-add');
    });

    Route::post('/project-stock-add-submit', function () {
        return view('project.project-stock-submit');
    });
    Route::get('/po-outstanding', function () {
        return view('procurement.po-outstanding');
    });
    Route::get('/po-outstanding-detail', function () {
        return view('procurement.po-outstanding-detail');
    });
    Route::get('/xml-po-outstanding', function () {
        return view('procurement.xml.po-outstanding');
    });
    Route::get('/po-vendor-summary', function () {
        return view('procurement.po-vendor-summary');
    });
    Route::get('/xml-po-vendor-summary', function () {
        return view('procurement.xml.po-vendor-summary');
    });
    Route::get('/po-vendor-summary-detail', function () {
        return view('procurement.po-vendor-summary-detail');
    });
    Route::get('/xml-po-vendor-summary-detail', function () {
        return view('procurement.xml.po-vendor-summary-detail');
    });
    Route::get('/po-payment-monitoring', function () {
        return view('procurement.po-payment-monitoring');
    });
    Route::get('/po-payment-monitoring-detail', function () {
        return view('procurement.po-payment-monitoring-detail');
    });
    Route::get('/xml-po-payment-monitoring', function () {
        return view('procurement.xml.po-payment-monitoring');
    });
    Route::get('/project-purchase', function () {
        return view('project.project-purchase');
    });
    Route::get('/project-purchase-add', function () {
        return view('project.project-purchase-add');
    });

    Route::get('/project-purchase-detail', function () {
        return view('project.project-purchase-detail');
    });
    Route::post('/project-purchase-submit', function () {
        return view('project.project-purchase-submit');
    });
    Route::get('/project-hrd-approval', function () {
        return view('project.project-hrd-approval');
    });
    Route::get('/project-hrd-approval-recounting', function () {
        return view('project.project-hrd-approval-recounting');
    });
    Route::get('/xml-project-hrd-approval', function () {
        return view('project.xml.project-hrd-approval');
    });
    Route::get('/xml-project-hrd-approval-detail', function () {
        return view('project.xml.project-hrd-approval-detail');
    });
    Route::get('/project-hrd-approval-detail', function () {
        return view('project.project-hrd-approval-detail');
    });
    Route::post('/project-hrd-approval-detail-submit', function () {
        return view('project.project-hrd-approval-detail-submit');
    });
    Route::post('/project-hrd-approval-detail-update', function () {
        return view('project.project-hrd-approval-detail-update');
    });
    Route::get('/xml-project-reimbursement-history', function () {
        return view('project.xml.project-reimbursement-history');
    });

    Route::post('/approval-reimbursement-update', function () {
        return view('project.approval-reimbursement-update');
    });
    Route::get('/approval-reimbursement', function () {
        return view('project.approval-reimbursement');
    });
    Route::get('/approval-reimbursement-detail', function () {
        return view('project.approval-reimbursement-detail');
    });

    Route::get('/xml-approval-reimbursement', function () {
        return view('project.xml.approval-reimbursement');
    });
    Route::get('/xml-approval-reimbursement-detail', function () {
        return view('project.xml.approval-reimbursement-detail');
    });


    Route::get('/project-reimbursement-history', function () {
        return view('project.project-reimbursement-history');
    });
    Route::get('/project-reimbursement', function () {
        return view('project.project-reimbursement');
    });
    Route::get('/project-reimbursement-detail', function () {
        return view('project.project-reimbursement-detail');
    });
    Route::get('/xml-project-reimbursement-detail', function () {
        return view('project.xml.project-reimbursement-detail');
    });
    Route::get('/project-reimbursement-detail-advance', function () {
        return view('project.project-reimbursement-detail-advance');
    });
    Route::get('/xml-project-reimbursement-detail-advance', function () {
        return view('project.xml.project-reimbursement-detail-advance');
    });
    Route::post('/project-reimbursement-detail-advance-update', function () {
        return view('project.project-reimbursement-detail-advance-update');
    });
    Route::get('/project-reimbursement-detail-reimbursement', function () {
        return view('project.project-reimbursement-detail-reimbursement');
    });
    Route::get('/xml-project-reimbursement-detail-reimbursement', function () {
        return view('project.xml.project-reimbursement-detail-reimbursement');
    });
    Route::post('/project-reimbursement-detail-reimbursement-update', function () {
        return view('project.project-reimbursement-detail-reimbursement-update');
    });
    Route::get('/xml-project-reimbursement-detail-reimbursement', function () {
        return view('project.xml.project-reimbursement-detail-reimbursement');
    });
    Route::post('/project-reimbursement-detail-update', function () {
        return view('project.project-reimbursement-detail-update');
    });
    Route::get('/project-reimbursement-out-add', function () {
        return view('project.project-reimbursement-out-add');
    });
    Route::get('/xml-project-reimbursement', function () {
        return view('project.xml.project-reimbursement');
    });
    Route::get('/project-organization', function () {
        return view('project.organization');
    });
    Route::get('/project-organization-detail', function () {
        return view('project.organization-detail');
    });

    Route::get('/xml-project-organization', function () {
        return view('project.xml.organization');
    });
    Route::get('/project-lists', function () {
        return view('project.project-lists');
    });
    Route::get('/project-lists-detail', function () {
        return view('project.project-detail');
    });
    Route::post('/project-detail-finish', function () {
        return view('project.project-detail-finish');
    });
    Route::post('/project-detail-final', function () {
        return view('project.project-detail-final');
    });
    Route::post('/project-detail-submit', function () {
        return view('project.project-detail-submit');
    });
    Route::post('/project-lists-submit', function () {
        return view('project.project-lists-submit');
    });
    Route::get('/xml-project-lists', function () {
        return view('project.xml.project-lists');
    });
    Route::get('/project-search-customer', function () {
        return view('project.search-customer');
    });
    Route::get('/search-customer', function () {
        return view('sales.search-customer');
    });
    Route::get('/project-search-vendor', function () {
        return view('project.search-vendor');
    });
    Route::get('/project-search-opportunity', function () {
        return view('project.search-opportunity');
    });
    Route::get('/project-new', function () {
        return view('project.new');
    });
    Route::post('/project-new-submit', function () {
        return view('project.new-submit');
    });

    Route::get('/project-new-opportunity', function () {
        return view('project.new-opportunity');
    });
    Route::post('/project-new-opportunity-submit', function () {
        return view('project.new-opportunity-submit');
    });

    Route::get('/project-activity', function () {
        return view('project.project-activity');
    });
    Route::get('/xml-project-activity', function () {
        return view('project.xml.project-activity');
    });
    Route::get('/project-activity2', function () {
        return view('project.project-activity2');
    });
    Route::get('/xml-project-activity2', function () {
        return view('project.xml.project-activity2');
    });
    Route::post('/project-activity2-update', function () {
        return view('project.project-activity2-update');
    });
    Route::get('/project-activity-add', function () {
        return view('project.project-activity-add');
    });
    Route::get('/project-activity-detail', function () {
        return view('project.project-activity-detail');
    });

    Route::get('/project-time', function () {
        return view('project.project-time');
    });

    Route::get('/project-times-detail', function () {
        return view('project.project-times-detail');
    });
    Route::get('/xml-project-times-costs', function () {
        return view('project.xml.project-times-costs');
    });
    Route::get('/xml-project-times-documents', function () {
        return view('project.xml.project-times-documents');
    });
    Route::get('/xml-project-times', function () {
        return view('project.xml.project-time');
    });
    Route::get('/project-time-detail', function () {
        return view('project.project-time-detail');
    });
    Route::post('/project-activity-detail-submit', function () {
        return view('project.project-activity-detail-submit');
    });
    Route::post('/project-activity-add-submit', function () {
        return view('project.project-activity-add-submit');
    });
    Route::get('/recruitment-outstanding-requisition', function () {
        return view('humanresources.recruitment.outstanding-requisition');
    });
    Route::get('/xml-outstanding-requisition', function () {
        return view('humanresources.recruitment.xml.outstanding-requisition');
    });

    Route::post('/outstanding-requisition-update', function () {
        return view('humanresources.recruitment.outstanding-requisition-update');
    });
    Route::get('/requisition-new-detail', function () {
        return view('humanresources.recruitment.requisition-new-project-detail');
    });
    Route::get('/xml-requisition-new-detail', function () {
        return view('humanresources.recruitment.xml.requisition-new-detail');
    });
    Route::get('/project-hrd', function () {
        return view('project.project-hrd');
    });
    Route::get('/project-hrd-detail', function () {
        return view('project.project-hrd-detail');
    });
    Route::get('/xml-project-hrd-detail', function () {
        return view('project.xml.project-hrd-detail');
    });
    Route::post('/project-hrd-detail-update', function () {
        return view('project.project-hrd-detail-update');
    });
    Route::get('/project-hrd-detail-detail', function () {
        return view('project.project-hrd-detail-detail');
    });
    Route::get('/xml-project-hrd-detail-detail', function () {
        return view('project.xml.project-hrd-detail-detail');
    });
    Route::get('/requisition-new-project', function () {
        return view('humanresources.recruitment.requisition-new-project');
    });
    Route::post('/requisition-new-project-submit', function () {
        return view('humanresources.recruitment.requisition-new-project-submit');
    });
    Route::get('/os-lists', function () {
        return view('humanresources.employment.os-lists');
    });
    Route::get('/xml-os-lists', function () {
        return view('humanresources.employment.xml.os-lists');
    });
    Route::get('/employee-lists', [\App\Http\Controllers\HCGA\EmployeeListsController::class, 'index']);
    Route::get('/hrd-employee-thr-scheme-modal', [\App\Http\Controllers\HCGA\EmployeeThrSchemeController::class, 'modal']);
    Route::post('/hrd-employee-thr-scheme-save', [\App\Http\Controllers\HCGA\EmployeeThrSchemeController::class, 'save']);
    Route::get('/hrd-employee-user-account-modal', [\App\Http\Controllers\HCGA\EmployeeUserAccountController::class, 'modal']);
    Route::get('/hrd-employee-user-account-candidates', [\App\Http\Controllers\HCGA\EmployeeUserAccountController::class, 'searchCandidates']);
    Route::post('/hrd-employee-user-account-save', [\App\Http\Controllers\HCGA\EmployeeUserAccountController::class, 'save']);
    Route::get('/xml-employee-lists', [\App\Http\Controllers\HCGA\EmployeeListsController::class, 'xmlData']);
    Route::post('/employee-lists-columns-save', [\App\Http\Controllers\HCGA\EmployeeListsController::class, 'saveColumns']);
    Route::get('/xml-employee-pivot', [\App\Http\Controllers\HCGA\EmployeeListsController::class, 'pivotData']);
    Route::get('/employee-lists-detail', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'index']);
    Route::get('/employee-lists-detail-data', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'data']);
    Route::post('/employee-lists-detail-data-submit', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'submitData']);
    Route::get('/employee-lists-detail-other', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'other']);

    Route::get('/employee-lists-detail-insurance', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'insurance']);
    Route::get('/xml-employee-lists-detail-document', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlDocument']);
    Route::get('/xml-employee-lists-detail-history', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlHistory']);
    Route::get('/recruitment-lists-detail-other', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-other');
    });
    Route::get('/recruitment-lists-detail-family', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-family');
    });
    Route::get('/recruitment-lists-detail-education', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-education');
    });
    Route::get('/recruitment-lists-detail-skill', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-skill');
    });
    Route::get('/xml-recruitment-lists-detail-other-skill', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-other-skill');
    });
    Route::get('/recruitment-lists-detail-document', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-document');
    });

    Route::get('/recruitment-lists-detail-progress', [App\Http\Controllers\HCGA\RecruitmentProgressController::class, 'detail']);
    Route::post('/recruitment-lists-detail-progress-update', [App\Http\Controllers\HCGA\RecruitmentProgressController::class, 'update']);
    Route::post('/recruitment-lists-detail-progress-stage', [App\Http\Controllers\HCGA\RecruitmentProgressController::class, 'progress']);
    Route::post('/recruitment-lists-detail-data-submit', [App\Http\Controllers\HCGA\RecruitmentDetailController::class, 'updateDetailData']);
    Route::get('/xml-recruitment-lists-detail-document', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-document');
    });
    Route::get('/recruitment-lists-detail-insurance', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-insurance');
    });
    Route::get('/xml-recruitment-lists-detail-insurance', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-insurance');
    });
    Route::post('/recruitment-lists-detail-insurance-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-insurance-update');
    });
    Route::get('/xml-recruitment-lists-detail-organization', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-organization');
    });
    Route::post('/recruitment-lists-detail-organization-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-organization-update');
    });
    Route::get('/xml-recruitment-lists-detail-family', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-family');
    });
    Route::get('/xml-recruitment-lists-detail-academic', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-academic');
    });
    Route::get('/xml-recruitment-lists-detail-contact-points', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-contact-points');
    });
    Route::post('/recruitment-lists-detail-contact-points-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-contact-points-update');
    });
    Route::post('/recruitment-lists-detail-academic-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-academic-update');
    });
    Route::get('/xml-recruitment-lists-detail-informal', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-informal');
    });
    Route::post('/recruitment-lists-detail-informal-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-informal-update');
    });
    Route::get('/xml-recruitment-lists-detail-driving', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-driving');
    });
    Route::post('/recruitment-lists-detail-driving-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-driving-update');
    });
    Route::get('/xml-recruitment-lists-detail-health', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-health');
    });
    Route::post('/recruitment-lists-detail-health-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-health-update');
    });
    Route::get('/xml-recruitment-lists-detail-experience', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-experience');
    });
    Route::post('/recruitment-lists-detail-experience-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-experience-update');
    });
    Route::get('/xml-recruitment-lists-detail-skill', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-skill');
    });
    Route::post('/recruitment-lists-detail-skill-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-skill-update');
    });
    Route::get('/xml-recruitment-lists-detail-award', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-award');
    });
    Route::post('/recruitment-lists-detail-award-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-award-update');
    });
    Route::get('/xml-recruitment-lists-detail-language', function () {
        return view('humanresources.recruitment.xml.recruitment-lists-detail-language');
    });
    Route::post('/recruitment-lists-detail-language-update', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-language-update');
    });
    Route::get('/recruitment-lists-detail-recruitment', function () {
        return view('humanresources.recruitment.recruitment-lists-detail-recruitment');
    });

    Route::get('/xml-employee-lists-detail-insurance', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlInsurance']);
    Route::post('/employee-lists-detail-insurance-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateInsurance']);
    Route::get('/xml-employee-lists-detail-organization', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlOrganization']);
    Route::post('/employee-lists-detail-organization-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateOrganization']);
    Route::get('/xml-employee-lists-detail-family', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlFamily']);
    Route::post('/employee-lists-detail-family-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateFamily']);
    Route::get('/xml-employee-lists-detail-academic', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlAcademic']);
    Route::get('/xml-employee-lists-detail-contact-points', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlContactPoints']);
    Route::post('/employee-lists-detail-contact-points-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateContactPoints']);
    Route::post('/employee-lists-detail-academic-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateAcademic']);
    Route::get('/xml-employee-lists-detail-informal', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlInformal']);
    Route::post('/employee-lists-detail-informal-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateInformal']);
    Route::get('/xml-employee-lists-detail-driving', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlDriving']);
    Route::post('/employee-lists-detail-driving-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateDriving']);
    Route::get('/xml-employee-lists-detail-health', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlHealth']);
    Route::post('/employee-lists-detail-health-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateHealth']);
    Route::post('/employee-lists-detail-other-medical-save', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'saveOtherMedical']);
    Route::get('/xml-employee-lists-detail-experience', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlExperience']);
    Route::post('/employee-lists-detail-experience-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateExperience']);
    Route::get('/xml-employee-lists-detail-skill', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlOtherSkill']);
    Route::get('/xml-employee-lists-detail-other-skill', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlOtherSkill']);
    Route::post('/employee-lists-detail-skill-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateOtherSkill']);
    Route::post('/employee-lists-detail-other-skill-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateOtherSkill']);
    Route::get('/xml-employee-lists-detail-award', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlAward']);
    Route::post('/employee-lists-detail-award-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateAward']);
    Route::get('/xml-employee-lists-detail-language', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlLanguage']);
    Route::post('/employee-lists-detail-language-update', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'updateLanguage']);
    Route::post('/employee-lists-detail-photo-upload', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'uploadPhoto']);
    Route::get('/employee-lists-detail-document-form', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'documentForm']);
    Route::post('/employee-lists-detail-document-upload', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'uploadDocument']);
    Route::post('/employee-lists-detail-document-delete', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'deleteDocument']);
    Route::get('/employee-lists-detail-recruitment', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'recruitment']);

    Route::get('/employee-mutation', function () {
        return view('humanresources.employment.employee-mutation');
    });
    Route::get('/employee-mutation-detail', function () {
        return view('humanresources.employment.employee-mutation-detail');
    });
    Route::post('/employee-mutation-detail-submit', function () {
        return view('humanresources.employment.employee-mutation-detail-submit');
    });
    Route::get('/xml-employee-mutation', function () {
        return view('humanresources.employment.xml.employee-mutation');
    });
    Route::get('/employee-promotion', function () {
        return view('humanresources.employment.employee-promotion');
    });
    Route::get('/employee-promotion-detail', function () {
        return view('humanresources.employment.employee-promotion-detail');
    });
    Route::post('/employee-promotion-detail-submit', function () {
        return view('humanresources.employment.employee-promotion-detail-submit');
    });
    Route::get('/xml-employee-promotion', function () {
        return view('humanresources.employment.xml.employee-promotion');
    });
    Route::get('/os-conversion', function () {
        return view('humanresources.employment.os-conversion');
    });
    Route::get('/os-conversion-detail', function () {
        return view('humanresources.employment.os-conversion-detail');
    });
    Route::post('/os-conversion-detail-submit', function () {
        return view('humanresources.employment.os-conversion-detail-submit');
    });
    Route::get('/xml-os-conversion', function () {
        return view('humanresources.employment.xml.os-conversion');
    });

    Route::get('/employee-lists-detail-history', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'history']);
    Route::get('/employee-lists-detail-document', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'document']);
    Route::get('/employee-lists-detail-kjk', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'kjk']);
    Route::get('/xml-employee-lists-detail-kjk', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlKjk']);
    Route::get('/xml-employee-lists-detail-overtime', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'xmlOvertime']);
    Route::get('/employee-lists-detail-family', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'family']);
    Route::get('/employee-lists-detail-education', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'education']);
    Route::get('/employee-lists-detail-skill', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'skill']);
    Route::post('/employee-lists-detail-submit', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'submitData']);
    Route::post('/os-contract-renew-submit', function () {
        return view('humanresources.employment.os-contract-renew-submit');
    });
    Route::get('/os-contract', function () {
        return view('humanresources.employment.os-contract');
    });
    Route::get('/xml-os-contract', function () {
        return view('humanresources.employment.xml.os-contract');
    });
    Route::get('/os-contract-detail', function () {
        return view('humanresources.employment.os-contract-detail');
    });
    Route::get('/close-contract', function () {
        return view('humanresources.employment.os-contract-close');
    });
    Route::post('/os-contract-close-submit', function () {
        return view('humanresources.employment.os-contract-close-submit');
    });
    Route::get('/os-contract-renew', function () {
        return view('humanresources.employment.os-contract-renew');
    });

    Route::get('/project-team', function () {
        return view('project.project-team');
    });

    Route::get('/xml-project-team', function () {
        return view('project.xml.project-team');
    });

    Route::get('/project-team-detail', function () {
        return view('project.project-team-detail');
    });
    Route::post('/project-team-detail-update', function () {
        return view('project.project-team-detail-update');
    });

    Route::get('/xml-project-team-detail', function () {
        return view('project.xml.project-team-detail');
    });
    Route::get('/project-team-detail-add', function () {
        return view('project.project-team-detail-add');
    });
    Route::get('/xml-project-team-detail-add', function () {
        return view('project.xml.project-team-detail-add');
    });
    Route::post('/project-team-detail-add-update', function () {
        return view('project.project-team-detail-add-update');
    });
    Route::post('/project-team-detail-add-submit', function () {
        return view('project.project-team-detail-add-submit');
    });


    Route::get('/project-issues', function () {
        return view('project.project-issues');
    });

    Route::get('/xml-project-issues', function () {
        return view('project.xml.project-issues');
    });

    Route::get('/project-issues-detail', function () {
        return view('project.project-issues-detail');
    });
    Route::get('/project-issues-detail-log', function () {
        return view('project.project-issues-detail-log');
    });
    Route::post('/project-issues-detail-update', function () {
        return view('project.project-issues-detail-update');
    });
    Route::get('/xml-project-issues-detail', function () {
        return view('project.xml.project-issues-detail');
    });
    Route::get('/xml-project-issues-detail-log', function () {
        return view('project.xml.project-issues-detail-log');
    });
    Route::get('/project-issues-detail-add', function () {
        return view('project.project-issues-detail-add');
    });
    Route::post('/project-issues-detail-add-submit', function () {
        return view('project.project-issues-detail-add-submit');
    });
    Route::get('/project-issues-detail-edit', function () {
        return view('project.project-issues-detail-edit');
    });
    Route::post('/project-issues-detail-edit-submit', function () {
        return view('project.project-issues-detail-edit-submit');
    });
    Route::get('/project-documents', function () {
        return view('project.project-documents');
    });

    Route::get('/xml-project-documents', function () {
        return view('project.xml.project-documents');
    });

    Route::get('/project-documents-detail', function () {
        return view('project.project-documents-detail');
    });
    Route::post('/project-documents-detail-update', function () {
        return view('project.project-documents-detail-update');
    });
    Route::get('/xml-project-documents-detail', function () {
        return view('project.xml.project-documents-detail');
    });
    Route::get('/project-documents-detail-add', function () {
        return view('project.project-documents-detail-add');
    });
    Route::post('/project-documents-detail-add-submit', function () {
        return view('project.project-documents-detail-add-submit');
    });
    Route::get('/project-documents-detail-edit', function () {
        return view('project.project-documents-detail-edit');
    });



    Route::get('/master-product-sub-group', function () {
        return view('procurement.master-product-sub-group');
    });
    Route::get('/xml-master-product-sub-group', function () {
        return view('procurement.xml.master-product-sub-group');
    });
    Route::post('/master-product-sub-group-update', function () {
        return view('procurement.master-product-sub-group-update');
    });

    Route::get('/master-product-sub-sub-group', function () {
        return view('procurement.master-product-sub-sub-group');
    });
    Route::get('/xml-master-product-sub-sub-group', function () {
        return view('procurement.xml.master-product-sub-sub-group');
    });
    Route::post('/master-product-sub-sub-group-update', function () {
        return view('procurement.master-product-sub-sub-group-update');
    });
    Route::get('/budget-load-batch-coa', function () {
        return view('finance.budget.load-batch-coa');
    });
    Route::get('/budget-load-from-file', function () {
        return view('finance.budget.load-from-file');
    });
    Route::get('/budget-finalize', function () {
        return view('finance.budget.finalize');
    });
    Route::get('/budget-finalize-submit', function () {
        return view('finance.budget.finalize-submit');
    });
    Route::get('/load-excel-coa', function () {
        return view('finance.budget.load-excel-coa');
    });
    Route::get('/combo-coa', function () {
        return view('accounting.xml.combo-coa');
    });
    Route::get('/combo-coa-all', function () {
        return view('accounting.xml.combo-coa-all');
    });
    Route::get('/master-product-group', function () {
        return view('procurement.master-product-group');
    });
    Route::get('/xml-master-product-group', function () {
        return view('procurement.xml.master-product-group');
    });
    Route::post('/master-product-group-update', function () {
        return view('procurement.master-product-group-update');
    });
    Route::get('/xml-combo-product-group', function () {
        return view('procurement.xml.product-group');
    });
    Route::get('/xml-combo-product-sub-group', function () {
        return view('procurement.xml.product-sub-group');
    });
    Route::get('/xml-combo-product-approval', function () {
        return view('procurement.xml.product-approval');
    });
    Route::get('/permission-all', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'allIndex']);
    Route::get('/xml-permission-all', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'xmlAll']);
    Route::get('/permission-all-detail', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'detail']);
    Route::get('/permission-approval-detail', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'detail']);
    Route::get('/permission-approval-cancel', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'cancelApproval']);
    Route::get('/attendant-data', [\App\Http\Controllers\HCGA\AttendancesController::class, 'index'])->name('attendance.data');
    Route::get('/attendant-data/ajax', [\App\Http\Controllers\HCGA\AttendancesController::class, 'getMonitoringDataAjax'])->name('attendance.data.ajax');
    Route::get('/attendant-data/export-excel', [\App\Http\Controllers\HCGA\AttendancesController::class, 'exportExcel'])->name('attendance.data.export');
    Route::get('/attendant-data/manual-correction/context', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionContext'])->name('attendance.manual.context');
    Route::post('/attendant-data/manual-correction/store', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionStore'])->name('attendance.manual.store');
    Route::get('/attendant-data/manual-correction/settings', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionSettingsGet'])->name('attendance.manual.settings.get');
    Route::post('/attendant-data/manual-correction/settings', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionSettingsSave'])->name('attendance.manual.settings.save');
    Route::get('/attendant-data/manual-correction/template', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionTemplate'])->name('attendance.manual.template');
    Route::post('/attendant-data/manual-correction/bulk-upload', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionBulkUpload'])->name('attendance.manual.bulk_upload');
    Route::get('/attendant-data/manual-correction/pending', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionPendingList'])->name('attendance.manual.pending');
    Route::post('/attendant-data/manual-correction/bulk-approve', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionBulkApprove'])->name('attendance.manual.bulk_approve');
    Route::get('/attendant-data/manual-correction/audit-logs', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualCorrectionAuditLogs'])->name('attendance.manual.audit');
    Route::get('/attendant-data/manual-leave/context', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeaveContext'])->name('attendance.manual_leave.context');
    Route::post('/attendant-data/manual-leave/store', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeaveStore'])->name('attendance.manual_leave.store');
    Route::get('/attendant-data/manual-leave/template', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeaveTemplate'])->name('attendance.manual_leave.template');
    Route::post('/attendant-data/manual-leave/bulk-upload', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeaveBulkUpload'])->name('attendance.manual_leave.bulk_upload');
    Route::get('/attendant-data/manual-leave/pending', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeavePendingList'])->name('attendance.manual_leave.pending');
    Route::post('/attendant-data/manual-leave/bulk-approve', [\App\Http\Controllers\HCGA\AttendancesController::class, 'manualLeaveBulkApprove'])->name('attendance.manual_leave.bulk_approve');
    Route::get('/xml-attendant-data', [\App\Http\Controllers\HCGA\AttendancesController::class, 'indexXml']);

    // Web Desktop Portal Attendance, Leave & Approval Tracking
    Route::get('/attendance-portal', [\App\Http\Controllers\HCGA\AttendancesController::class, 'portalIndex'])->name('attendance.portal');
    Route::get('/attendance/portal', [\App\Http\Controllers\HCGA\AttendancesController::class, 'portalIndex']); // Alias fallback
    Route::get('/attendance/approval-progress/{id}', [\App\Http\Controllers\HCGA\AttendancesController::class, 'getApprovalProgress'])->name('attendance.approval.progress');
    Route::post('/attendance/admin/reset', [\App\Http\Controllers\HCGA\AttendancesController::class, 'resetAttendance'])->name('attendance.admin.reset');
    Route::post('/attendance/request/correction', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiSubmitCorrection'])->name('attendance.request.correction');

    // Master Attendance Cutoff & Period Cycles
    Route::get('/hrd-master-attendance-cutoff', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'index'])->name('attendance.cutoff.index');
    Route::get('/xml-hrd-master-attendance-cutoff', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'dataXml'])->name('attendance.cutoff.xml');
    Route::post('/hrd-master-attendance-cutoff-store', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'store'])->name('attendance.cutoff.store');
    Route::post('/hrd-master-attendance-cutoff/{id}/update', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'update'])->name('attendance.cutoff.update');
    Route::delete('/hrd-master-attendance-cutoff/{id}', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'destroy'])->name('attendance.cutoff.destroy');
    Route::get('/hrd-master-attendance-cutoff-preview', [\App\Http\Controllers\HCGA\MasterAttendanceCutoffController::class, 'previewRange'])->name('attendance.cutoff.preview');

    // Setting Lokasi & Batas Maksimal Jarak Absensi (Geofence Radius)
    Route::get('/hrd-attendance-locations', [\App\Http\Controllers\HCGA\AttendancesController::class, 'locationsIndex'])->name('attendance.locations.index');
    Route::post('/hrd-attendance-locations/store', [\App\Http\Controllers\HCGA\AttendancesController::class, 'locationsStore'])->name('attendance.locations.store');
    Route::post('/hrd-attendance-locations/{id}/update', [\App\Http\Controllers\HCGA\AttendancesController::class, 'locationsUpdate'])->name('attendance.locations.update');
    Route::delete('/hrd-attendance-locations/{id}', [\App\Http\Controllers\HCGA\AttendancesController::class, 'locationsDestroy'])->name('attendance.locations.destroy');

    // HCGA Master Location (Duplikasi UI Modern dari accounting-master-location)
    Route::get('/hrd-master-location', [\App\Http\Controllers\HCGA\MasterLocationController::class, 'index'])->name('hrd.master-location.index');
    Route::post('/hrd-master-location/store', [\App\Http\Controllers\HCGA\MasterLocationController::class, 'store'])->name('hrd.master-location.store');
    Route::post('/hrd-master-location/{id}/update', [\App\Http\Controllers\HCGA\MasterLocationController::class, 'update'])->name('hrd.master-location.update');
    Route::delete('/hrd-master-location/{id}', [\App\Http\Controllers\HCGA\MasterLocationController::class, 'destroy'])->name('hrd.master-location.destroy');
    
    // HCGA Master Warehouse / Site (gudang_list)
    Route::get('/hrd-master-warehouse', [\App\Http\Controllers\HCGA\MasterWarehouseController::class, 'index'])->name('hrd.master-warehouse.index');
    Route::post('/hrd-master-warehouse', [\App\Http\Controllers\HCGA\MasterWarehouseController::class, 'store'])->name('hrd.master-warehouse.store');
    Route::post('/hrd-master-warehouse/{id}/update', [\App\Http\Controllers\HCGA\MasterWarehouseController::class, 'update'])->name('hrd.master-warehouse.update');
    Route::post('/hrd-master-warehouse/{id}/toggle-status', [\App\Http\Controllers\HCGA\MasterWarehouseController::class, 'toggleStatus'])->name('hrd.master-warehouse.toggle-status');

    // Overtime (Lembur) Matrix & Requests
    Route::get('/hrd-overtime-matrix', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'indexMatrix'])->name('attendance.overtime.matrix');
    Route::get('/hrd-overtime-matrix/{id}/detail', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'getMatrixDetail'])->name('attendance.overtime.matrix.detail');
    Route::post('/hrd-overtime-matrix/store', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'storeMatrix'])->name('attendance.overtime.matrix.store');
    Route::post('/hrd-overtime-matrix/{id}/update', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'updateMatrix'])->name('attendance.overtime.matrix.update');
    Route::delete('/hrd-overtime-matrix/{id}', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'destroyMatrix'])->name('attendance.overtime.matrix.destroy');

    // Overtime Regions (Master Wilayah Lembur Dinamis)
    Route::get('/hrd-overtime-regions', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'indexRegions'])->name('attendance.overtime.regions');
    Route::get('/hrd-overtime-regions/{id}/detail', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'getRegionDetail'])->name('attendance.overtime.region.detail');
    Route::post('/hrd-overtime-regions/store', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'storeRegion'])->name('attendance.overtime.region.store');
    Route::post('/hrd-overtime-regions/{id}/update', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'updateRegion'])->name('attendance.overtime.region.update');
    Route::delete('/hrd-overtime-regions/{id}', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'destroyRegion'])->name('attendance.overtime.region.destroy');

    Route::post('/attendance/overtime/calculate-preview', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'apiCalculatePreview'])->name('attendance.overtime.preview');
    Route::post('/attendance/request/overtime', [\App\Http\Controllers\HCGA\OvertimeRequestController::class, 'storeOvertimeRequest'])->name('attendance.request.overtime');

    // Change Shift / Tukar Shift Requests
    Route::get('/attendance/change-shift/schedule', [\App\Http\Controllers\HCGA\ShiftExchangeController::class, 'getScheduleByDate'])->name('attendance.changeshift.schedule');
    Route::post('/attendance/request/change-shift', [\App\Http\Controllers\HCGA\ShiftExchangeController::class, 'submitChangeShift'])->name('attendance.request.changeshift');

    // Mobile Webview Attendance & Timesheet (Legacy URL redirects to /mobile/attendance*)
    Route::redirect('/attendance/mobile', '/mobile/attendance');
    Route::redirect('/attendance/mobile/timesheet', '/mobile/attendance/timesheet');
    Route::redirect('/attendance/mobile/leave', '/mobile/attendance/leave');
    Route::post('/attendance/mobile/clock-in', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiClockIn']);
    Route::post('/attendance/mobile/clock-out', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiClockOut']);
    Route::post('/attendance/mobile/request/leave', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiSubmitLeave']);
    Route::post('/attendance/request/leave/cancel', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiCancelLeave'])->name('attendance.request.leave.cancel');
    Route::post('/attendance/mobile/request/correction', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiSubmitCorrection']);
    Route::get('/permission-approval', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'approvalIndex']);
    Route::post('/permission-approval-update', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'updateApproval']);
    Route::get('/xml-permission-approval', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'xmlApproval']);
    Route::get('/xml-combo-directorat', function () {
        return view('humanresources.master.xml.combo-directorat');
    });
    Route::get('/xml-combo-department', function () {
        return view('humanresources.master.xml.combo-department');
    });
    Route::get('/xml-combo-section', function () {
        return view('humanresources.master.xml.combo-section');
    });
    Route::get('/xml-combo-parent-position', function () {
        return view('humanresources.master.xml.combo-parent-position');
    });
    Route::get('/master-holiday-detail', function () {
        return view('humanresources.permission.master-holiday-detail');
    });
    Route::get('/xml-master-holiday-detail', function () {
        return view('humanresources.permission.xml.holiday-detail');
    });
    Route::post('/master-section-update', function () {
        return view('humanresources.master.section-submit');
    });
    Route::get('/hrd-master-section', function () {
        return view('humanresources.master.section');
    });
    Route::get('/xml-hrd-master-section', function () {
        return view('humanresources.master.xml.section');
    });
    Route::post('/master-position-update', [\App\Http\Controllers\HCGA\PositionMasterController::class, 'update']);
    Route::get('/hrd-master-position', [\App\Http\Controllers\HCGA\PositionMasterController::class, 'index']);
    Route::get('/xml-hrd-master-position', [\App\Http\Controllers\HCGA\PositionMasterController::class, 'xmlData']);
    Route::post('/hrd-master-position/sync-existing', [\App\Http\Controllers\HCGA\PositionMasterController::class, 'syncExisting'])->name('hrd.master.position.sync-existing');


    Route::post('/hrd-master-department-submit', function () {
        return view('humanresources.master.department-update');
    });
    Route::get('/hrd-master-department', function () {
        return view('humanresources.master.department');
    });
    Route::get('/xml-hrd-master-department', function () {
        return view('humanresources.master.xml.department');
    });
    Route::post('/master-department-update', function () {
        return view('humanresources.master.department-submit');
    });
    Route::get('/hrd-master-directorat', function () {
        return view('humanresources.master.directorat');
    });
    Route::get('/xml-hrd-master-directorat', function () {
        return view('humanresources.master.xml.directorat');
    });
    Route::post('/master-directorat-update', function () {
        return view('humanresources.master.directorat-submit');
    });

    Route::post('/hrd-master-permission-submit', [\App\Http\Controllers\HCGA\MasterPermissionController::class, 'update']);
    Route::get('/hrd-master-permission', [\App\Http\Controllers\HCGA\MasterPermissionController::class, 'index']);
    Route::get('/xml-hrd-master-permission', [\App\Http\Controllers\HCGA\MasterPermissionController::class, 'xmlData']);
    Route::get('/xml-combo-permission-group', function () {
        return view('humanresources.permission.xml.combo-permission-group');
    });
    Route::get('/hrd-master-holiday', function () {
        return view('humanresources.permission.master-holiday');
    });
    Route::post('/hrd-master-holiday-submit', function () {
        return view('humanresources.permission.master-holiday-update');
    });
    Route::get('/xml-hrd-master-holiday', function () {
        return view('humanresources.permission.xml.master-holiday');
    });
    Route::get('/permission-new', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'newIndex']);
    Route::post('/permission-new-submit', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'submitNew']);
    Route::get('/load-kategori-izin', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'loadKategoriIzin']);
    Route::get('/permission-collective-leave', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'collectiveLeaveIndex'])->name('permission.collective.index');
    Route::post('/permission-collective-leave-submit', [\App\Http\Controllers\HCGA\PermissionLegacyController::class, 'submitCollectiveLeave'])->name('permission.collective.submit');

    Route::get('/print-bpjs', function () {
        return view('humanresources.payroll.prints.bpjs');
    });
    Route::get('/print-pph', function () {
        return view('humanresources.payroll.prints.tax');
    });
    Route::get('/print-salary', [\App\Http\Controllers\HCGA\PayrollController::class, 'showDigitalPayslip'])->name('payroll.payslip.digital');
    Route::get('/payslip-digital', [\App\Http\Controllers\HCGA\PayrollController::class, 'showDigitalPayslip'])->name('payroll.payslip.show');
    Route::post('/api/payroll/send-payslip-email', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiSendPayslipEmail']);
    Route::get('/print-salary-legacy', function () {
        return view('humanresources.payroll.prints.salary');
    });
    Route::get('/payroll-lists', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollListsIndex'])->name('payroll.lists.index');
    Route::get('/payroll-list', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollListsIndex']);
    Route::post('/payroll-lists-update', function () {
        return view('humanresources.payroll.payroll-lists-update');
    });
    Route::get('/xml-payroll-lists', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollLists'])->name('payroll.lists.xml');
    Route::get('/xml-payroll-list', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollList'])->name('payroll.list.xml');

    Route::get('/xml-payroll-ap-salary', function () {
        return view('humanresources.payroll.xml.payroll-ap-salary');
    });

    Route::get('/payroll-tax', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollTaxIndex'])->name('payroll.tax.index');
    Route::post('/payroll-tax-update', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollTaxUpdate'])->name('payroll.tax.update');
    Route::get('/xml-payroll-tax', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollTax'])->name('payroll.tax.xml');

    // API Konfigurasi Tarif PPh 21 TER, Progresif UU HPP & Parameter Deductions Dinamis
    Route::get('/api/payroll/tax-ter-rates', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiGetTaxTerRates']);
    Route::post('/api/payroll/tax-ter-rates/update', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiUpdateTaxTerRate']);
    Route::get('/api/payroll/tax-brackets', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiGetTaxBrackets']);
    Route::post('/api/payroll/tax-brackets/update', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiUpdateTaxBracket']);
    Route::get('/api/payroll/deduction-configs', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiGetDeductionConfigs']);
    Route::post('/api/payroll/deduction-configs/update', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiUpdateDeductionConfig']);
    Route::get('/api/payroll/employee-salary-detail', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiGetEmployeeSalarySlipDetail']);

    // Perhitungan & Manajemen THR Mandiri (Tunjangan Hari Raya) terpisah dari Payroll utama
    Route::get('/payroll-thr', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'index'])->name('payroll.thr.index');
    Route::get('/api/payroll/thr/batches', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'listBatches'])->name('payroll.thr.batches');
    Route::get('/xml-payroll-thr-items', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'batchItemsXml'])->name('payroll.thr.items.xml');
    Route::post('/api/payroll/thr/generate', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'generateDraft'])->name('payroll.thr.generate');
    Route::post('/api/payroll/thr/item/update', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'updateItem'])->name('payroll.thr.item.update');
    Route::post('/api/payroll/thr/tax-mode', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'updateTaxMode'])->name('payroll.thr.tax-mode');
    Route::post('/api/payroll/thr/submit-approval', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'submitApproval'])->name('payroll.thr.submit-approval');
    Route::post('/api/payroll/thr/revert-draft', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'revertToDraft'])->name('payroll.thr.revert-draft');
    Route::post('/api/payroll/thr/lock', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'lockBatch'])->name('payroll.thr.lock');
    Route::post('/api/payroll/thr/unlock', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'unlockBatch'])->name('payroll.thr.unlock');
    Route::post('/api/payroll/thr/delete', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'deleteDraft'])->name('payroll.thr.delete');

    // Digital Payslip THR, PDF, Email Satuan, Blasting Massal, & Export Transfer Bank
    Route::get('/payslip-thr', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'showDigitalPayslip'])->name('payroll.thr.payslip.show');
    Route::get('/payslip-thr/pdf', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'downloadPayslipPdf'])->name('payroll.thr.payslip.pdf');
    Route::post('/api/payroll/thr/send-payslip-email', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'apiSendThrPayslipEmail'])->name('payroll.thr.email.send');
    Route::post('/api/payroll/thr/blast-payslip-emails', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'apiBlastThrPayslipEmails'])->name('payroll.thr.email.blast');
    Route::get('/payroll-thr-export-excel', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'exportExcel'])->name('payroll.thr.export.excel');

    // Approval Batch THR Mandiri (PAYROLL_THR)
    Route::get('/payroll-thr-approval', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'approvalIndex'])->name('payroll.thr.approval.index');
    Route::get('/xml-payroll-thr-approval', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'xmlApprovalList'])->name('payroll.thr.approval.xml');
    Route::get('/payroll-thr-approval-detail', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'approvalDetail'])->name('payroll.thr.approval.detail');
    Route::get('/xml-payroll-thr-approval-detail', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'xmlApprovalDetail'])->name('payroll.thr.approval.detail.xml');
    Route::get('/payroll-thr-approval-approve', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'approvalApprove'])->name('payroll.thr.approval.approve');
    Route::get('/payroll-thr-approval-reject', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'approvalReject'])->name('payroll.thr.approval.reject');
    Route::get('/payroll-thr-approval-cancel', [\App\Http\Controllers\HCGA\PayrollThrController::class, 'approvalCancel'])->name('payroll.thr.approval.cancel');


    Route::get('/payroll-group', function () {
        return view('humanresources.payroll.payroll-group');
    });
    Route::post('/payroll-group-update', function () {
        return view('humanresources.payroll.payroll-group-update');
    });
    Route::get('/xml-payroll-group', function () {
        return view('humanresources.payroll.xml.payroll-group');
    });
    Route::get('/payroll-group-lists-none', function () {
        return view('humanresources.payroll.payroll-group-lists-none');
    });
    Route::get('/payroll-group-detail', function () {
        return view('humanresources.payroll.payroll-group-detail');
    });
    Route::post('/payroll-group-detail-update', function () {
        return view('humanresources.payroll.payroll-group-detail-update');
    });
    Route::get('/payroll-employee-detail', function () {
        return view('humanresources.payroll.payroll-employee-detail');
    });
    Route::get('/payroll-employee-detail-add', function () {
        return view('humanresources.payroll.payroll-employee-detail-add');
    });
    Route::post('/payroll-employee-detail-update', function () {
        return view('humanresources.payroll.payroll-employee-detail-update');
    });
    Route::get('/payroll-employee-recounting', function () {
        return view('humanresources.payroll.payroll-employee-recounting');
    });
    Route::post('/payroll-group-employee-update', function () {
        return view('humanresources.payroll.payroll-group-employee-update');
    });
    Route::get('/xml-payroll-group-detail', function () {
        return view('humanresources.payroll.xml.payroll-group-detail');
    });
    Route::get('/xml-payroll-employee-detail', function () {
        return view('humanresources.payroll.xml.payroll-employee-detail');
    });
    Route::get('/payroll-group-detail-add', function () {
        return view('humanresources.payroll.payroll-group-detail-add');
    });
    Route::post('/payroll-group-detail-add-update', function () {
        return view('humanresources.payroll.payroll-group-detail-add-update');
    });
    Route::get('/xml-payroll-group-detail-add', function () {
        return view('humanresources.payroll.xml.payroll-group-detail-add');
    });

    Route::get('/payroll-group-lists', function () {
        return view('humanresources.payroll.payroll-group-lists');
    });
    Route::post('/payroll-group-lists-update', function () {
        return view('humanresources.payroll.payroll-group-lists-update');
    });
    Route::get('/xml-payroll-group-lists', function () {
        return view('humanresources.payroll.xml.payroll-group-lists');
    });

    Route::get('/payroll-group-lists-add', function () {
        return view('humanresources.payroll.payroll-group-lists-add');
    });
    Route::post('/payroll-group-lists-add-update', function () {
        return view('humanresources.payroll.payroll-group-lists-add-update');
    });
    Route::get('/xml-payroll-group-lists-add', function () {
        return view('humanresources.payroll.xml.payroll-group-lists-add');
    });
    Route::get('/payroll-employee', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollEmployeeIndex'])->name('payroll.employee.index');
    Route::post('/payroll-employee-update', function () {
        return view('humanresources.payroll.payroll-employee-update');
    });
    Route::get('/xml-payroll-employee', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollEmployee'])->name('payroll.employee.xml');
    Route::post('/payroll-recounting-ajax', [\App\Http\Controllers\HCGA\PayrollController::class, 'recountingAjax'])->name('payroll.recounting.ajax');
    Route::get('/payroll-deductions/employees', [\App\Http\Controllers\HCGA\PayrollController::class, 'deductionsEmployees'])->name('payroll.deductions.employees');
    Route::get('/payroll-deductions/list', [\App\Http\Controllers\HCGA\PayrollController::class, 'deductionsList'])->name('payroll.deductions.list');
    Route::post('/payroll-deductions/auto-pull', [\App\Http\Controllers\HCGA\PayrollController::class, 'deductionsAutoPull'])->name('payroll.deductions.autopull');
    Route::post('/payroll-deductions/save', [\App\Http\Controllers\HCGA\PayrollController::class, 'deductionsSave'])->name('payroll.deductions.save');
    Route::delete('/payroll-deductions/{id}', [\App\Http\Controllers\HCGA\PayrollController::class, 'deductionsDelete'])->name('payroll.deductions.delete');
    Route::get('/search-employee', function () {
        return view('humanresources.overtime.search-employee');
    });
    Route::get('/overtime-new', function () {
        return view('humanresources.overtime.new');
    });
    Route::get('/overtime-criteria-options', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'getFilterCriteria']);
    Route::get('/overtime-employees-by-criteria', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'getEmployeesByCriteria']);
    Route::post('/overtime-calculate-realtime', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'calculateOvertimeRealtime']);
    Route::get('/xml-overtime-new', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'xmlOvertimeNew']);
    Route::post('/overtime-new-update', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'updateNew']);
    Route::get('/overtime-approval', function () {
        return view('humanresources.overtime.overtime-approval');
    });
    Route::get('/xml-overtime-approval', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'xmlOvertimeApproval']);
    Route::post('/overtime-approval-update', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'updateApproval']);
    Route::get('/overtime-all', function () {
        return view('humanresources.overtime.all');
    });
    Route::get('/xml-overtime-all', [\App\Http\Controllers\HCGA\OvertimeLegacyController::class, 'xmlOvertimeAll']);
    Route::get('/kjk-all', function () {
        return view('humanresources.overtime.kjk-all');
    });
    Route::get('/xml-kjk-all', function () {
        return view('humanresources.overtime.xml.kjk-all');
    });
    Route::get('/new-select-employee', function () {
        return view('humanresources.overtime.new-select-employee');
    });
    Route::get('/xml-select-employee', function () {
        return view('humanresources.overtime.xml.new-select-employee');
    });
    Route::get('/new-kjk-employee', function () {
        return view('humanresources.overtime.new-kjk-employee');
    });
    Route::get('/xml-kjk-employee', function () {
        return view('humanresources.overtime.xml.new-kjk-employee');
    });
    Route::get('/kjk-new', function () {
        return view('humanresources.overtime.new-kjk');
    });
    Route::get('/xml-kjk-new', function () {
        return view('humanresources.overtime.xml.kjk-new');
    });
    Route::post('/kjk-new-update', function () {
        return view('humanresources.overtime.new-kjk-update');
    });
    Route::post('/kjk-approval-update', function () {
        return view('humanresources.overtime.kjk-approval-update');
    });
    Route::get('/kjk-approval', function () {
        return view('humanresources.overtime.kjk-approval');
    });
    Route::get('/xml-kjk-approval', function () {
        return view('humanresources.overtime.xml.kjk-approval');
    });
    Route::get('/load-overtime-kategori', function () {
        return view('humanresources.overtime.load-overtime-kategori');
    });
    Route::get('/load-pegawai', function () {
        return view('humanresources.overtime.load-pegawai');
    });
    Route::get('/payroll-approval', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovalIndex'])->name('payroll.approval.index');
    Route::get('/payroll-approval-cancel', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovalCancel'])->name('payroll.approval.cancel');
    Route::get('/payroll-approval-reject', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovalReject'])->name('payroll.approval.reject');
    Route::get('/payroll-approval-approve', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovalApprove'])->name('payroll.approval.approve');
    Route::get('/xml-payroll-approval', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollApproval'])->name('payroll.approval.xml');
    Route::get('/payroll-approval-detail', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovalDetail'])->name('payroll.approval.detail');
    Route::get('/xml-payroll-approval-detail', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollApprovalDetail'])->name('payroll.approval.detail.xml');
    Route::get('/payroll-approved', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovedIndex'])->name('payroll.approved.index');
    Route::get('/approved-payroll', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollApprovedIndex']);
    Route::get('/payroll-report', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollReportIndex'])->name('payroll.report.index');
    Route::get('/api/payroll/report-data', [\App\Http\Controllers\HCGA\PayrollController::class, 'apiPayrollReportData'])->name('payroll.report.data');
    Route::get('/payroll-report-export-excel', [\App\Http\Controllers\HCGA\PayrollController::class, 'exportPayrollReportExcel'])->name('payroll.report.excel');
    Route::get('/xml-payroll-approved', function () {
        return view('humanresources.payroll.xml.payroll-approved');
    });
    Route::get('/xml-approved-payroll', function () {
        return view('humanresources.payroll.xml.payroll-approved');
    });
    Route::get('/payroll-approved-detail', function () {
        return view('humanresources.payroll.payroll-approved-detail');
    });
    Route::get('/payroll-approved-detail-detail', function () {
        return view('humanresources.payroll.payroll-approved-detail-detail');
    });
    Route::get('/xml-payroll-approved-detail', function () {
        return view('humanresources.payroll.xml.payroll-approved-detail');
    });

    Route::get('/payroll-generator', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollGeneratorIndex'])->name('payroll.generator.index');
    Route::post('/payroll-generator-submit', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollGeneratorSubmit'])->name('payroll.generator.submit');
    Route::get('/payroll-generator-detail', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollGeneratorDetail'])->name('payroll.generator.detail');
    Route::get('/xml-payroll-generator-employee', [\App\Http\Controllers\HCGA\PayrollController::class, 'xmlPayrollGeneratorEmployee'])->name('payroll.generator.employee.xml');
    Route::post('/payroll-generator-detail-update', [\App\Http\Controllers\HCGA\PayrollController::class, 'payrollGeneratorDetailUpdate'])->name('payroll.generator.detail.update');
    Route::get('/payroll-generator-template', [\App\Http\Controllers\HCGA\PayrollController::class, 'downloadGeneratorTemplate'])->name('payroll.generator.template');
    Route::post('/payroll-generator-upload-excel', [\App\Http\Controllers\HCGA\PayrollController::class, 'uploadGeneratorExcel'])->name('payroll.generator.upload.excel');
    Route::get('/payroll-generator-upload', function () {
        return view('humanresources.payroll.payroll-generator-upload');
    });
    Route::get('/payroll-generator-upload-process', function () {
        return view('humanresources.payroll.payroll-generator-upload-process');
    });
    Route::get('/payroll-template-master-lists', function () {
        return view('humanresources.payroll.payroll-template-master-lists');
    });
    Route::post('/payroll-template-master-lists-update', function () {
        return view('humanresources.payroll.payroll-template-master-lists-update');
    });
    Route::get('/xml-payroll-template-master-lists', function () {
        return view('humanresources.payroll.xml.payroll-template-master-lists');
    });
    Route::get('/payroll-template-master', function () {
        return view('humanresources.payroll.payroll-template-master');
    });
    Route::post('/payroll-template-master-update', function () {
        return view('humanresources.payroll.payroll-template-master-update');
    });
    Route::get('/xml-payroll-template-master', function () {
        return view('humanresources.payroll.xml.payroll-template-master');
    });
    Route::get('/payroll-template-master-lists-add', function () {
        return view('humanresources.payroll.payroll-template-master-lists-add');
    });
    Route::post('/payroll-template-master-lists-add-update', function () {
        return view('humanresources.payroll.payroll-template-master-lists-add-update');
    });
    Route::get('/xml-payroll-template-master-lists-add', function () {
        return view('humanresources.payroll.xml.payroll-template-master-lists-add');
    });
    Route::get('/attendant-entry', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryIndex']);
    Route::post('/attendant-entry-update', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryUpdate']);
    Route::get('/xml-attendant-entry', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryXml']);

    Route::get('/attendant-entry-lists', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryLists']);
    Route::post('/attendant-entry-lists-update', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryListsUpdate']);
    Route::get('/xml-attendant-entry-lists', [\App\Http\Controllers\HCGA\AttendancesController::class, 'entryListsXml']);

    Route::get('/attendant-data-lists', [\App\Http\Controllers\HCGA\AttendancesController::class, 'dataLists']);
    Route::get('/xml-attendant-data-lists', [\App\Http\Controllers\HCGA\AttendancesController::class, 'dataListsXml']);
    Route::get('/resigned-employee', function () {
        return view('humanresources.other.resigned-employee');
    });
    Route::get('/xml-resigned-employee', function () {
        return view('humanresources.other.xml.resigned-employee');
    });
    Route::get('/resigned-employee-detail', function () {
        return view('humanresources.other.resigned-employee-detail');
    });

    Route::get('/sales-proforma-monitoring', function () {
        return view('sales.proforma-monitoring');
    });
    Route::get('/xml-sales-proforma-monitoring', function () {
        return view('sales.xml.proforma-monitoring');
    });
    Route::get('/sales-proforma-monitoring-detail', function () {
        return view('sales.proforma-monitoring-detail');
    });


    // route untuk po outstanding

    Route::get('/my-po-outstanding', function () {
        return view('mymenu.po-outstanding');
    });
    Route::get('/my-po-outstanding-detail', function () {
        return view('mymenu.po-outstanding-detail');
    });
    Route::get('/xml-my-po-outstanding', function () {
        return view('mymenu.xml.po-outstanding');
    });

    Route::get('/finance-report-archive-general-ledgers', function () {
        return view('finance.archives.general-ledgers');
    });

    Route::get('/xml-finance-report-archive-general-ledgers', function () {
        return view('finance.archives.xml.general-ledgers');
    });

    Route::get('/my-cash-advance-add', function () {
        return view('mymenu.cash-advance-add');
    });


    Route::post('/my-cash-advance-add-submit', function () {
        return view('mymenu.cash-advance-add-submit');
    });

    Route::get('/approvalcashadvance', function () {
        return view('scheduler.approvalcashadvance');
    });
    Route::get('/approvalcashadvance_approve', function () {
        return view('scheduler.approvalcashadvance_approve');
    });
    Route::get('/approvalcashadvance_reject', function () {
        return view('scheduler.approvalcashadvance_reject');
    });

    Route::post('/accounting-report-general-ledgers-update', function () {
        return view('accounting.report.general-ledgers-update');
    });
    Route::get('/sales-search-proforma-invoice-to', function () {
        return view('sales.search-proforma-invoice-to');
    });
    Route::get('/sales-search-proforma-user-signed', function () {
        return view('sales.search-proforma-user-signed');
    });
    Route::get('/sales-search-proforma-user-signed-2', function () {
        return view('sales.search-proforma-user-signed2');
    });

    Route::post('/sales-proforma-ba-update', function () {
        return view('sales.proforma-ba-update');
    });

    Route::get('/finance-cash-advance-outstanding', function () {
        return view('finance.cash-advance-outstanding');
    });
    Route::get('/finance-cash-advance-detail-outstanding', function () {
        return view('finance.cash-advance-detail-outstanding');
    });
    Route::post('/finance-cash-advance-detail-outstanding-submit', function () {
        return view('finance.cash-advance-detail-outstanding-submit');
    });
    Route::get('/xml-finance-cash-advance-outstanding', function () {
        return view('finance.xml.cash-advance-outstanding');
    });

    Route::post('/accounting-master-coa-update', function () {
        return view('accounting.master-coa-update');
    });


    Route::get('/finance-finish-bank-advance', function () {
        return view('finance.finish.bank-advance');
    });

    Route::get('/finance-finish-bank-advance-detail', function () {
        return view('finance.finish.bank-advance-detail');
    });
    Route::get('/xml-finance-finish-bank-advance', function () {
        return view('finance.finish.xml.bank-advance');
    });

    Route::get('/xml-finance-finish-bank-advance-detail', function () {
        return view('finance.finish.xml.bank-advance-detail');
    });


    Route::get('/sales-master-proforma-signed', function () {
        return view('sales.master-proforma-signed');
    });
    Route::get('/xml-sales-master-proforma-signed', function () {
        return view('sales.xml.master-proforma-signed');
    });
    Route::post('/master-proforma-signed-update', function () {
        return view('sales.master-proforma-signed-update');
    });

    Route::get('/sales-master-proforma-signed-2', function () {
        return view('sales.master-proforma-signed2');
    });
    Route::get('/xml-sales-master-proforma-signed-2', function () {
        return view('sales.xml.master-proforma-signed2');
    });

    Route::post('/master-proforma-signed-button', function () {
        return view('sales.master-proforma-signed-button');
    });

    Route::get('/sales-proforma-posted-history', function () {
        return view('sales.proforma-posted-history');
    });
    Route::get('/xml-sales-proforma-posted-history', function () {
        return view('sales.xml.proforma-posted-history');
    });



    Route::get('/project-spj', function () {
        return view('project.project-spj');
    });
    Route::get('/project-spj-detail', function () {
        return view('project.project-spj-detail');
    });
    Route::get('/xml-project-spj-detail', function () {
        return view('project.xml.project-spj-detail');
    });

    Route::get('/project-spj-add', function () {
        return view('project.project-spj-add');
    });

    Route::post('/project-spj-add-submit', function () {
        return view('project.project-spj-add-submit');
    });


    Route::get('/approvalspj', function () {
        return view('scheduler.approvalspj');
    });
    Route::get('/approvalspj_approve', function () {
        return view('scheduler.approvalspj_approve');
    });
    Route::get('/approvalspj_reject', function () {
        return view('scheduler.approvalspj_reject');
    });

    Route::get('/submitted-spj', function () {
        return view('humanresources.other.submitted-spj');
    });
    Route::get('/xml-submitted-spj', function () {
        return view('humanresources.other.xml.submitted-spj');
    });

    Route::get('/new-reimbursment-spj', function () {
        return view('humanresources.other.new-reimbursment-spj');
    });

    Route::get('/new-reimbursment-spj', function () {
        return view('humanresources.other.new-reimbursment-spj');
    });

    Route::post('/reimbursement-spj-submit', function () {
        return view('humanresources.other.reimbursement-spj-submit');
    });
    Route::get('/finance-report-bank-advance', function () {
        return view('finance.report.bank-advance');
    });
    Route::get('/xml-finance-report-bank-advance', function () {
        return view('finance.report.xml.bank-advance');
    });

    Route::get('/finance-report-bank-advance-detail', function () {
        return view('finance.report.bank-advance-detail');
    });
    Route::get('/xml-finance-report-bank-advance-detail', function () {
        return view('finance.report.xml.bank-advance-detail');
    });

    Route::get('/proyeksi-cashflow-management-detail', function () {
        return view('accounting.cashflow.proyeksi-cashflow-management-detail');
    });

    Route::post('/finance-proyeksi-cashflow-management-detail-update', function () {
        return view('accounting.cashflow.proyeksi-cashflow-management-detail-update');
    });

    Route::get('/xml-finance-proyeksi-cashflow-management-detail', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-management-detail');
    });

    Route::get('/finance-proyeksi-cashflow', function () {
        return view('accounting.cashflow.proyeksi-cashflow');
    });

    Route::get('/xml-finance-proyeksi-cashflow-management', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-management');
    });

    Route::post('/finance-proyeksi-cashflow-management-update', function () {
        return view('accounting.cashflow.proyeksi-cashflow-management-update');
    });

    Route::get('/proyeksi-cashflow-load-from-file', function () {
        return view('accounting.cashflow.load-from-file');
    });
    Route::get('/proyeksi-load-excel-coa', function () {
        return view('accounting.cashflow.load-excel-coa');
    });



    Route::get('/finance-proyeksi-cashflow-history', function () {
        return view('accounting.cashflow.proyeksi-cashflow-history');
    });

    Route::get('/xml-finance-proyeksi-cashflow-history', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-history');
    });
    Route::get('/finance-proyeksi-cashflow-history-detail', function () {
        return view('accounting.cashflow.proyeksi-cashflow-history-detail');
    });

    Route::get('/xml-finance-proyeksi-cashflow-history-detail', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-history-detail');
    });

    Route::get('/finance-proyeksi-cashflow-transaction', function () {
        return view('accounting.cashflow.proyeksi-cashflow-transaction');
    });

    Route::get('/xml-finance-proyeksi-cashflow-transaction', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-transaction');
    });

    Route::get('/finance-proyeksi-cashflow-summary', function () {
        return view('accounting.cashflow.proyeksi-cashflow-summary');
    });

    Route::get('/xml-finance-proyeksi-cashflow-summary', function () {
        return view('accounting.cashflow.xml.proyeksi-cashflow-summary');
    });


    Route::get('/credential-maillog', function () {
        return view('credential.maillog');
    });

    Route::post('/credential-maillog-update', function () {
        return view('credential.maillog-update');
    });

    Route::get('/xml-credential-maillog', function () {
        return view('credential.xml.maillog');
    });

    Route::get('/xml-accounting-report-coa', function () {
        return view('accounting.report.xml.coa');
    });

    Route::get('/accounting-report-gl-coa', function () {
        return view('accounting.report.gl-coa');
    });

    Route::get('/sales-report-po', function () {
        return view('sales.report.po-report');
    });

    Route::get('/xml-sales-report-po', function () {
        return view('sales.report.xml.po-report');
    });

    Route::get('/sales-report-monitoring', function () {
        return view('sales.report.po-monitoring');
    });

    Route::get('/xml-sales-report-monitoring', function () {
        return view('sales.report.xml.monitoring');
    });

    Route::get('/upload-foto', [\App\Http\Controllers\HCGA\EmployeeDetailController::class, 'photoModal']);


    Route::get('/finance-ar-history-invoice', function () {
        return view('finance.ar-history-invoice');
    });

    Route::get('/xml-ar-history-invoice', function () {
        return view('finance.xml.ar-history-invoice');
    });

    Route::get('/sales-opportunity-closed-opportunity', function () {
        return view('sales.opportunity-closed');
    });
    Route::get('/xml-sales-opportunity-closed', function () {
        return view('sales.xml.opportunity-closed');
    });
    Route::get('/xml-load-pic-production', function () {
        return view('humanresources.recruitment.xml.pic-production');
    });


    Route::get('/finance-print-pum-tanda-terima', function () {
        return view('finance.prints.print-pum-tanda-terima');
    });
    Route::get('/finance-print-pum-tanda-keluar', function () {
        return view('finance.prints.print-tanda-keluar');
    });


    Route::get('/finance-report-billing-monitoring', function () {
        return view('finance.report.billing-monitoring');
    });
    Route::get('/xml-finance-report-billing-monitoring', function () {
        return view('finance.report.xml.billing-monitoring');
    });


    Route::post('/finance-report-ar-locator-update', function () {
        return view('finance.report.ar.ar-locator-update');
    });
    Route::get('/finance-report-ar-locator', function () {
        return view('finance.report.ar.ar-locator');
    });
    Route::get('/xml-finance-report-ar-locator', function () {
        return view('finance.report.ar.xml.ar-locator');
    });

    Route::get('/finance-report-ar-locator-upload-file', function () {
        return view('finance.report.ar.ar-locator-upload-file');
    });
    Route::get('/finance-report-ar-locator-load-excel', function () {
        return view('finance.report.ar.ar-locator-load-excel');
    });

    Route::get('/accounting-report-keuangan-rasio', function () {
        return view('accounting.report.keuangan.rasio');
    });

    Route::get('/xml-purchasing-request', function () {
        return view('project.xml.purchasing-request');
    });

    Route::post('/finance-cancel-invoice-update', function () {
        return view('finance.invoice-cancel-update');
    });

    Route::get('credential-organization', function () {
        return view('credential.organization');
    });
    Route::get('/xml-credential-organization', function () {
        return view('credential.xml.organization');
    });
    Route::post('/credential-organization-update', function () {
        return view('credential.organization-update');
    });

    Route::get('/home-businesspartner', function () {
        return view('home-businesspartner');
    });

    Route::get('partner-outstanding-leads', function () {
        return view('partner.outstanding-leads');
    });

    Route::get('xml-partner-outstanding-leads', function () {
        return view('partner.xml.outstanding-leads');
    });

    Route::get('partner-outstanding-leads-detail', function () {
        return view('partner.outstanding-leads-detail');
    });

    Route::post('partner-outstanding-leads-detail-submit', function () {
        return view('partner.outstanding-leads-detail-submit');
    });

    Route::get('partner-registration-business', function () {
        return view('partner.registration');
    });

    Route::get('partner-fresh-leads', function () {
        return view('partner.fresh-leads');
    });

    Route::get('xml-partner-fresh-leads', function () {
        return view('partner.xml.fresh-leads');
    });

    Route::get('partner-fresh-leads-detail', function () {
        return view('partner.fresh-leads-detail');
    });

    Route::post('partner-fresh-leads-update', function () {
        return view('partner.fresh-leads-update');
    });

    Route::get('partner-assign-sales', function () {
        return view('partner.assign-sales');
    });

    Route::get('xml-partner-assign-sales', function () {
        return view('partner.xml.assign-sales');
    });

    Route::post('partner-assign-sales-update', function () {
        return view('partner.assign-sales-update');
    });

    Route::get('partner-assign-sales-detail', function () {
        return view('partner.assign-sales-detail');
    });

    Route::get('partner-assign-sales-detail-whatsapp', function () {
        return view('partner.assign-sales-detail-whatsapp');
    });

    Route::get('xml-partner-assign-sales-detail', function () {
        return view('partner.xml.assign-sales-detail');
    });

    Route::get('partner-assign-sales-detail-leads', function () {
        return view('partner.assign-sales-detail-leads');
    });

    Route::get('partner-reassign-sales', function () {
        return view('partner.reassign-sales');
    });

    Route::get('xml-partner-reassign-sales', function () {
        return view('partner.xml.reassign-sales');
    });

    Route::get('partner-reassign-sales-detail', function () {
        return view('partner.reassign-sales-detail');
    });

    Route::get('xml-partner-reassign-sales-detail', function () {
        return view('partner.xml.reassign-sales-detail');
    });

    Route::post('partner-reassign-sales-update', function () {
        return view('partner.reassign-sales-update');
    });

    Route::get('partner-reassign-sales-detail-leads', function () {
        return view('partner.reassign-sales-detail-leads');
    });

    Route::post('partner-reassign-sales-detail-update', function () {
        return view('partner.reassign-sales-detail-update');
    });

    Route::get('partner-canceled-leads', function () {
        return view('partner.canceled-leads');
    });

    Route::get('xml-partner-canceled-leads', function () {
        return view('partner.xml.canceled-leads');
    });

    Route::get('partner-canceled-leads-detail', function () {
        return view('partner.canceled-leads-detail');
    });

    Route::post('partner-canceled-leads-update', function () {
        return view('partner.canceled-leads-update');
    });

    Route::get('partner-assign-history', function () {
        return view('partner.assign-history');
    });

    Route::get('xml-partner-assign-history', function () {
        return view('partner.xml.assign-history');
    });

    Route::get('partner-assign-history-log', function () {
        return view('partner.assign-history-log');
    });

    Route::get('xml-partner-assign-history-log', function () {
        return view('partner.xml.assign-history-log');
    });

    Route::get('partner-assign-history-detail', function () {
        return view('partner.assign-history-detail');
    });

    Route::get('xml-partner-assign-history-detail', function () {
        return view('partner.xml.assign-history-detail');
    });

    Route::get('partner-assign-history-detail-log', function () {
        return view('partner.assign-history-detail-log');
    });

    Route::get('xml-partner-assign-history-detail-log', function () {
        return view('partner.xml.assign-history-detail-log');
    });

    Route::get('partner-history-leads', function () {
        return view('partner.history-leads');
    });

    Route::get('xml-partner-history-leads', function () {
        return view('partner.xml.history-leads');
    });

    Route::get('partner-history-leads-detail', function () {
        return view('partner.history-leads-detail');
    });

    Route::get('partner-business-registration', function () {
        return view('partner.business-registration');
    });

    Route::get('xml-partner-business-registration', function () {
        return view('partner.xml.business-registration');
    });
    Route::get('partner-business-registration-detail', function () {
        return view('partner.business-registration-detail');
    });


    Route::get('partner-business-lists', function () {
        return view('partner.business-lists');
    });

    Route::get('partner-business-lists-whatsapp', function () {
        return view('partner.business-lists-whatsapp');
    });

    Route::get('xml-partner-business-lists', [PartnerListsController::class, 'indexXML']);

    Route::get('partner-business-lists-detail', [PartnerListsController::class, 'detail']);

    Route::post('upload-csv', [UploaderController::class, 'uploadAndInsertFromCsv']);
    Route::get('download-leads-template', [UploaderController::class, 'downloadLeadsTemplate']);

    /** Master Data */
    $masterData = "master";
    Route::get("$masterData-lead-qualification", [MasterDataController::class, 'getLeadQualification']);
    Route::get("$masterData-lead-classification", [MasterDataController::class, 'getLeadClassification']);
    route::get("$masterData-lead-status", [Masterdatacontroller::class, 'getLeadStatus']);
    route::get("$masterData-lead-response", [Masterdatacontroller::class, 'getLeadResponse']);
    route::get("$masterData-lead-cancel-reason", [Masterdatacontroller::class, 'getLeadCancelReason']);
    Route::get("$masterData-users", [MasterDataController::class, "getAllUsers"]);
    Route::get("$masterData-facility", [MasterDataController::class, 'indexWarehouseFacility']);
    Route::get("$masterData-facility-create", [MasterDataController::class, 'createWarehouseFacility']);
    Route::post("$masterData-facility-create-submit", [MasterDataController::class, 'submitWarehouseFacility']);
    Route::get("$masterData-facility-data", [MasterDataController::class, 'getWarehouseFacility']);
    Route::post("$masterData-facility-edit", [MasterDataController::class, 'editWarehouseFacility']);
    Route::delete("$masterData-facility-delete", [MasterDataController::class, 'deleteWarehouseFacility']);
    Route::get("$masterData-fleet", [MasterDataController::class, 'indexMasterFleet']);
    Route::get("$masterData-fleet-data", [MasterDataController::class, 'getMasterFleet']);
    Route::get("$masterData-fleet-create", [MasterDataController::class, 'createMasterFleet']);
    Route::post("$masterData-fleet-create-submit", [MasterDataController::class, 'submitCreateMasterFleet']);

    // --- Master Packaging ---
    Route::get("$masterData-packaging", [MasterDataController::class, 'packagingIndex']);
    Route::get("$masterData-packaging-data",     [MasterDataController::class, 'packagingData']);
    Route::post("$masterData-packaging-submit",  [MasterDataController::class, 'packagingSubmit']);
    Route::post("$masterData-packaging-edit",    [MasterDataController::class, 'packagingEdit']);
    Route::delete("$masterData-packaging-delete", [MasterDataController::class, 'packagingDelete']);
    Route::get("$masterData-packaging-create", [MasterDataController::class, 'packagingCreate']);

    // --- Master Category ---
    Route::get("$masterData-category", [MasterDataController::class, 'categoryIndex']);
    Route::get("$masterData-category-data",      [MasterDataController::class, 'categoryData']);
    Route::post("$masterData-category-submit",   [MasterDataController::class, 'categorySubmit']);
    Route::post("$masterData-category-edit",     [MasterDataController::class, 'categoryEdit']);
    Route::delete("$masterData-category-delete", [MasterDataController::class, 'categoryDelete']);
    Route::get("$masterData-category-create", [MasterDataController::class, 'categoryCreate']);

    /** Master Bank */
    Route::get("$masterData-bank-data", [MasterDataController::class, 'getBanks']);

    /** Master Warehouse */
    Route::get("$masterData-warehouse-data", [MasterDataController::class, 'getMasterWarehouses']);

    /** POO (Point of Origin UCO) */
    Route::get("$masterData-poo", [MasterDataController::class, 'POOPageIndex']);
    Route::get("$masterData-poo-data", [MasterDataController::class, 'getPOO']);
    Route::get("$masterData-poo-create", [MasterDataController::class, 'createPOOPage']);
    Route::post("$masterData-poo-create-submit", [MasterDataController::class, 'createPOO']);
    Route::get("$masterData-poo-update", [MasterDataController::class, 'updatePOOPage']);
    Route::post("$masterData-poo-update-submit", [MasterDataController::class, 'updatePOO']);
    Route::post("$masterData-poo-delete", [MasterDataController::class, 'deletePOO']);
    Route::get("$masterData-delivery-order-status-list", [UCOLogisticController::class, 'getDeliveryOrderStatusList']);


    // --- Master Work Order Status ---
    Route::get("$masterData-work-order-status", [MasterDataController::class, 'workOrderStatusIndex']);
    Route::get("$masterData-work-order-status-data", [MasterDataController::class, 'workOrderStatusData']);
    Route::get("$masterData-work-order-status-create", [MasterDataController::class, 'workOrderStatusCreate']);
    Route::post("$masterData-work-order-status-submit", [MasterDataController::class, 'workOrderStatusSubmit']);
    Route::post("$masterData-work-order-status-edit", [MasterDataController::class, 'workOrderStatusEdit']);
    Route::delete("$masterData-work-order-status-delete", [MasterDataController::class, 'workOrderStatusDelete']);

    // --- Master Container ---
    Route::get("$masterData-container", [MasterDataController::class, 'containerIndex']);
    Route::get("$masterData-container-data",     [MasterDataController::class, 'containerData']);
    Route::get("$masterData-container-get",     [MasterDataController::class, 'getContainer']);
    Route::post("$masterData-container-submit",  [MasterDataController::class, 'containerSubmit']);
    Route::post("$masterData-container-edit",    [MasterDataController::class, 'containerEdit']);
    Route::delete("$masterData-container-delete", [MasterDataController::class, 'containerDelete']);
    Route::get("$masterData-container-create", [MasterDataController::class, 'containerCreate']);

    // --- Master Config System ---
    Route::get("$masterData-config-system", [MasterDataController::class, 'configSystemIndex']);
    Route::get("$masterData-config-system-data", [MasterDataController::class, 'configSystemData']);
    Route::post("$masterData-config-system-submit", [MasterDataController::class, 'configSystemSubmit']);

    /** finance */
    $finance = "finance";
    Route::get("$finance-pickup-cost", [CostManagementController::class, 'pickupCostIndex']);
    Route::post("$finance-cost-approve-route", [CostManagementController::class, "approvePickupCost"]);
    Route::get("$finance-pickup-route-detail", [UCOLogisticController::class, "getRouteDetail"]);


    Route::get("finance-settlement-cost", [UCOLogisticController::class, 'indexSettlement']);
    Route::get("finance-settlement-approval", [UCOLogisticController::class, "indexSettlementApproval"]);
    Route::get("finance-settlement-detail", [UCOLogisticController::class, "getSettlementDetail"]);
    Route::post("finance-settlement-action", [UCOLogisticController::class, "actionSettlement"]);
    Route::get("finance-acquisition-cost", [UCOLogisticController::class, 'indexAcquisition']);

    Route::get("finance-acquisition-cost-data",   [UCOLogisticController::class, 'getAcquisitionCostData']);
    Route::post("finance-acquisition-cost-submit", [UCOLogisticController::class, 'submitAcquisitionCost']);
    Route::post("finance-acquisition-cost-action", [UCOLogisticController::class, 'actionAcquisitionCost']);
    Route::post("finance-acquisition-cost-upload-receipt", [UCOLogisticController::class, 'uploadAcquisitionReceipt']);
    Route::get("finance-acquisition-cost-detail", [UCOLogisticController::class, 'getAcquisitionDetail']);

    /** Work Order */
    $workOrderPref = "partner-work-order";
    Route::get("$workOrderPref", [UCOLogisticController::class, 'indexWorkOrder']);
    Route::get("$workOrderPref-data", [UCOLogisticController::class, 'getWorkOrder']);
    Route::get("$workOrderPref-create", [UCOLogisticController::class, 'createWorkOrder']);
    Route::post("$workOrderPref-create-submit", [UCOLogisticController::class, 'submitWorkOrder']);

    /** Pickup */
    $pickupPref = "partner-pickup";
    Route::get("$pickupPref", [UCOLogisticController::class, 'indexPickupRequest']);
    Route::get("$pickupPref-data", [UCOLogisticController::class, 'getPickupListData']);
    Route::get("$pickupPref-create", [UCOLogisticController::class, 'createPickupRequest']);
    Route::post("$pickupPref-create-submit", [UCOLogisticController::class, 'submitCreatePickupRequest']);
    Route::post("$pickupPref-assign-fleet", [UCOLogisticController::class, 'assignFleetToPickupRequest']);
    Route::post("$pickupPref-finish-settlement", [UCOLogisticController::class, 'actionSettlement']);



    Route::get("$pickupPref-route", [UCOLogisticController::class, 'indexPickupRouting']);
    Route::get("$pickupPref-route-data", [UCOLogisticController::class, "getSavedRouteList"]);
    Route::get("$pickupPref-do-route-data", [UCOLogisticController::class, "getDeliveryOrderRouteList"]);
    Route::get("$pickupPref-route-waypoints-data", [UCOLogisticController::class, "getSavedRouteWaypointsList"]);
    Route::get("$pickupPref-route-map-data",     [UCOLogisticController::class, 'getRouteMapData']);
    Route::get("$pickupPref-list-data", [UCOLogisticController::class, 'getPickupListData']);
    Route::post("$pickupPref-route-submit", [UCOLogisticController::class, "submitRoute"])->middleware('throttle:60,1');
    Route::post("$pickupPref-route-calculate", [UCOLogisticController::class, "calculateRoute"]);
    Route::get("$pickupPref-order-data", [UCOLogisticController::class, "getPickupOrderData"]);

    Route::get("fleet-data", [UCOLogisticController::class, "getFleetData"]);


    $deliveryOrderPref = "partner-delivery-order";
    Route::get("$deliveryOrderPref", [UCOLogisticController::class, 'indexDeliveryOrder']);
    Route::get("$deliveryOrderPref-data", [UCOLogisticController::class, 'getDeliveryOrderData']);
    Route::get("$deliveryOrderPref-create", [UCOLogisticController::class, 'createDeliveryOrder']);
    Route::post("$deliveryOrderPref-create-submit", [UCOLogisticController::class, 'submitCreateDeliveryOrder']);
    Route::get("$deliveryOrderPref-update", [UCOLogisticController::class, 'updateDeliveryOrderPage']);
    Route::post("$deliveryOrderPref-update-submit", [UCOLogisticController::class, 'submitUpdateDeliveryOrder']);
    Route::post("$deliveryOrderPref-update-receipt", [UCOLogisticController::class, 'updateDeliveryOrderReceipt']);
    Route::post("$deliveryOrderPref-update-note", [UCOLogisticController::class, 'updateDeliveryOrderNote']);


    /** Ticket */
    $ucoTicket = "partner-uco-ticket";
    Route::get("$ucoTicket", []);

    /** leads */
    $partnerLeads =  "partner-leads";
    Route::get("$partnerLeads", [LeadsController::class, 'getLeads']);
    Route::post("$partnerLeads-update", [LeadsController::class, 'updateLeads']);
    Route::delete("$partnerLeads", [LeadsController::class, 'deleteLeads']);

    /** partner registration approval */
    $partnerApprovalPrefix = "partner-approval";
    Route::get("$partnerApprovalPrefix-progress/generate-mou", [ApprovalController::class, 'generateMOU']);
    Route::get("$partnerApprovalPrefix-progress/generate-pks", [ApprovalController::class, 'generatePKS']);
    Route::post("$partnerApprovalPrefix-progress/submit", [ApprovalController::class, 'submit']);
    Route::get("$partnerApprovalPrefix-progress", [ApprovalController::class, 'showProgress']);
    Route::get("$partnerApprovalPrefix-index", [ApprovalController::class, 'index']);
    Route::get("$partnerApprovalPrefix-detail", [ApprovalController::class, 'detail']);
    Route::get("$partnerApprovalPrefix-data", [ApprovalController::class, 'getApprovalData']);
    Route::get("$partnerApprovalPrefix-data-log", [ApprovalController::class, 'getApprovalDataLog']);
    Route::post('partner-onboarding-log/update', [ApprovalController::class, 'updateOnboardingLog']);


    /** Benefit Facility */
    $facilityPref = 'partner-facility';
    Route::get("$facilityPref", [PartnerFacilityController::class, 'index']);
    Route::get("xml-$facilityPref", [PartnerFacilityController::class, 'indexXml']);
    Route::get("$facilityPref-detail-booth", [PartnerFacilityController::class, 'indexDetailBooth']);
    Route::get("xml-$facilityPref-detail-booth-inventory", [PartnerFacilityController::class, 'indexDetailBoothInventoryXml']);
    Route::get("xml-$facilityPref-detail-booth-access", [PartnerFacilityController::class, 'indexDetailBoothAccessXml']);
    Route::get("xml-$facilityPref-detail-booth-support", [PartnerFacilityController::class, 'indexDetailBoothSupportXml']);
    Route::get("$facilityPref-detail-mobil", [PartnerFacilityController::class, 'indexDetailMobil']);
    Route::get("xml-$facilityPref-detail-mobil-inventory", [PartnerFacilityController::class, 'indexDetailMobilInventoryXml']);
    Route::get("xml-$facilityPref-detail-mobil-access", [PartnerFacilityController::class, 'indexDetailMobilAccessXml']);
    Route::get("xml-$facilityPref-detail-mobil-support", [PartnerFacilityController::class, 'indexDetailMobilSupportXml']);
    Route::post("$facilityPref-detail-update", [PartnerFacilityController::class, 'detailFacilityUpdate']);

    /** Asset Management */
    $assetManagementPref = 'partner-asset-management';
    Route::get("$assetManagementPref", [PartnerAssetManagementController::class, 'index']);
    Route::get("xml-$assetManagementPref", [PartnerAssetManagementController::class, 'indexXml']);
    Route::get("$assetManagementPref-detail", [PartnerAssetManagementController::class, 'indexDetail']);
    Route::get("xml-$assetManagementPref-detail-booth-inventory", [PartnerAssetManagementController::class, 'indexDetailBoothInventoryXml']);
    Route::get("xml-$assetManagementPref-detail-booth-access", [PartnerAssetManagementController::class, 'indexDetailBoothAccessXml']);
    Route::get("xml-$assetManagementPref-detail-booth-support", [PartnerAssetManagementController::class, 'indexDetailBoothSupportXml']);
    Route::get("xml-$assetManagementPref-detail-mobil-inventory", [PartnerAssetManagementController::class, 'indexDetailMobilInventoryXml']);
    Route::get("xml-$assetManagementPref-detail-mobil-access", [PartnerAssetManagementController::class, 'indexDetailMobilAccessXml']);
    Route::get("xml-$assetManagementPref-detail-mobil-support", [PartnerAssetManagementController::class, 'indexDetailMobilSupportXml']);
    Route::post("$assetManagementPref-detail-update", [PartnerAssetManagementController::class, 'detailFacilityUpdate']);

    $orderEquipmentPref = "partner-order-equipment";
    Route::get("$orderEquipmentPref", [PartnerOrderEquipmentController::class, 'index']);
    Route::get("xml-$orderEquipmentPref", [PartnerOrderEquipmentController::class, 'indexXml']);
    Route::get("$orderEquipmentPref-detail-booth", [PartnerOrderEquipmentController::class, 'indexDetailBooth']);
    Route::get("xml-$orderEquipmentPref-detail-booth-inventory", [PartnerOrderEquipmentController::class, 'indexDetailBoothInventoryXml']);
    Route::get("$orderEquipmentPref-detail-mobil", [PartnerOrderEquipmentController::class, 'indexDetailMobil']);
    Route::get("xml-$orderEquipmentPref-detail-mobil-inventory", [PartnerOrderEquipmentController::class, 'indexDetailMobilInventoryXml']);
    Route::post("$orderEquipmentPref-detail-update", [PartnerOrderEquipmentController::class, 'detailFacilityUpdate']);

    /** Benefit Facility Mitra */
    $facilityPref = 'partner-business-facility';
    Route::get("$facilityPref", [PartnerBusinessFacilityController::class, 'index']);
    Route::get("xml-$facilityPref", [PartnerBusinessFacilityController::class, 'indexXml']);
    Route::get("$facilityPref-booth", [PartnerBusinessFacilityController::class, 'indexDetailBooth']);
    Route::get("xml-$facilityPref-booth-inventory", [PartnerBusinessFacilityController::class, 'indexDetailBoothInventoryXml']);
    Route::get("xml-$facilityPref-booth-access", [PartnerBusinessFacilityController::class, 'indexDetailBoothAccessXml']);
    Route::get("xml-$facilityPref-booth-support", [PartnerBusinessFacilityController::class, 'indexDetailBoothSupportXml']);
    Route::get("$facilityPref-mobil", [PartnerBusinessFacilityController::class, 'indexDetailMobil']);
    Route::get("xml-$facilityPref-mobil-inventory", [PartnerBusinessFacilityController::class, 'indexDetailMobilInventoryXml']);
    Route::get("xml-$facilityPref-mobil-access", [PartnerBusinessFacilityController::class, 'indexDetailMobilAccessXml']);
    Route::get("xml-$facilityPref-mobil-support", [PartnerBusinessFacilityController::class, 'indexDetailMobilSupportXml']);
    Route::post("$facilityPref-update", [PartnerBusinessFacilityController::class, 'detailFacilityUpdate']);

    /** Master Price Stock */
    $masterPriceStockPref = "partner-master-stock-price";
    Route::get("$masterPriceStockPref", [PartnerMasterStockPriceController::class, 'index']);
    Route::get("xml-$masterPriceStockPref", [PartnerMasterStockPriceController::class, 'indexXml']);
    Route::post("$masterPriceStockPref-update", [PartnerMasterStockPriceController::class, 'update']);

    /** Warehouse */
    $warehousePref = 'partner-warehouse';
    Route::get("$warehousePref-data", [PartnerWarehouseController::class, 'getWarehouses']);
    Route::get("$warehousePref-list", [PartnerWarehouseController::class, 'indexWarehouseList']);
    Route::get("$warehousePref-list-nonaktifkan", [PartnerWarehouseController::class, 'nonActiveWarehouseList']);
    Route::get("xml-$warehousePref-list", [PartnerWarehouseController::class, 'indexWarehouseListXml']);
    Route::get("$warehousePref-list-new", [PartnerWarehouseController::class, 'newWarehouseList']);
    Route::post("$warehousePref-list-new-submit", [PartnerWarehouseController::class, 'newWarehouseListSubmit']);
    Route::get("$warehousePref-list-detail", [PartnerWarehouseController::class, 'detailWarehouseList']);
    Route::post("$warehousePref-list-detail-update", [PartnerWarehouseController::class, 'detailWarehouseListUpdate']);
    Route::get("xml-$warehousePref-list-detail", [PartnerWarehouseController::class, 'detailWarehouseListXml']);
    Route::get("$warehousePref-list-detail-new", [PartnerWarehouseController::class, 'detailWarehouseListNew']);
    Route::post("$warehousePref-list-detail-new-submit", [PartnerWarehouseController::class, 'detailWarehouseListNewSubmit']);
    Route::get("$warehousePref-list-detail-detail", [PartnerWarehouseController::class, 'detailWarehouseListDetail']);
    Route::post("$warehousePref-list-detail-detail-submit", [PartnerWarehouseController::class, 'detailWarehouseListDetailSubmit']);

    Route::get("$warehousePref-open", [PartnerWarehouseOpenController::class, 'indexWarehouseOpen']);
    Route::get("xml-$warehousePref-open", [PartnerWarehouseOpenController::class, 'indexWarehouseOpenXml']);
    Route::get("$warehousePref-open-new", [PartnerWarehouseOpenController::class, 'newWarehouseOpen']);
    Route::post("$warehousePref-open-new-submit", [PartnerWarehouseOpenController::class, 'newWarehouseOpenSubmit']);
    Route::get("$warehousePref-open-detail", [PartnerWarehouseOpenController::class, 'detailWarehouseOpen']);
    Route::post("$warehousePref-open-detail-submit", [PartnerWarehouseOpenController::class, 'detailWarehouseOpenSubmit']);

    Route::get("$warehousePref-request", [PartnerWarehouseStockRequestController::class, 'indexWarehouseStockRequest']);
    Route::get("xml-$warehousePref-request", [PartnerWarehouseStockRequestController::class, 'indexWarehouseStockRequestXml']);
    Route::get("$warehousePref-request-detail", [PartnerWarehouseStockRequestController::class, 'detailWarehouseStockRequest']);
    Route::get("xml-$warehousePref-request-detail", [PartnerWarehouseStockRequestController::class, 'detailWarehouseStockRequestXml']);
    Route::get("$warehousePref-request-detail-new", [PartnerWarehouseStockRequestController::class, 'detailWarehouseStockRequestNew']);
    Route::post("$warehousePref-request-detail-new-submit", [PartnerWarehouseStockRequestController::class, 'detailWarehouseStockRequestNewSubmit']);

    Route::post("partner-get-master-price", [PartnerMasterStockPriceController::class, 'getCurrentPrice']);

    Route::get("$warehousePref-monitoring", [PartnerWarehouseMonitoringController::class, 'indexMonitoringWarehouse']);
    Route::get("xml-$warehousePref-monitoring", [PartnerWarehouseMonitoringController::class, 'indexMonitoringWarehouseXml']);
    Route::get("$warehousePref-monitoring-detail", [PartnerWarehouseMonitoringController::class, 'detailMonitoringWarehouse']);
    Route::get("xml-$warehousePref-monitoring-detail", [PartnerWarehouseMonitoringController::class, 'detailMonitoringWarehouseXml']);
    Route::get("$warehousePref-monitoring-detail-list", [PartnerWarehouseMonitoringController::class, 'detailMonitoringWarehouseList']);
    Route::get("xml-$warehousePref-monitoring-detail-supplies", [PartnerWarehouseMonitoringController::class, 'detailMonitoringWarehouseSuppliesXml']);
    Route::get("xml-$warehousePref-monitoring-detail-request", [PartnerWarehouseMonitoringController::class, 'detailMonitoringWarehouseRequestXml']);

    Route::get("$warehousePref-journal", [PartnerWarehouseJournalController::class, 'indexWarehouseJournal']);
    Route::get("xml-$warehousePref-journal", [PartnerWarehouseJournalController::class, 'indexWarehouseJournalXml']);
    Route::get("$warehousePref-journal-detail", [PartnerWarehouseJournalController::class, 'detailWarehouseJournal']);
    Route::get("xml-$warehousePref-journal-detail", [PartnerWarehouseJournalController::class, 'detailWarehouseJournalXml']);
    Route::get("$warehousePref-journal-detail-new", [PartnerWarehouseJournalController::class, 'detailWarehouseJournalNew']);
    Route::post("$warehousePref-journal-detail-new-submit", [PartnerWarehouseJournalController::class, 'detailWarehouseJournalNewSubmit']);
    Route::get("$warehousePref-journal-detail-detail", [PartnerWarehouseJournalController::class, 'detailWarehouseJournalDetail']);
    Route::post("$warehousePref-journal-detail-detail-submit", [PartnerWarehouseJournalController::class, 'detailWarehouseJournalDetailSubmit']);

    Route::get("$warehousePref-journal-monthly", [PartnerWarehouseJournalSummaryController::class, 'indexWarehouseJournalMonthly']);
    Route::get("xml-$warehousePref-journal-monthly", [PartnerWarehouseJournalSummaryController::class, 'indexWarehouseJournalMonthlyXml']);
    Route::get("$warehousePref-journal-monthly-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalMonthly']);
    Route::get("xml-$warehousePref-journal-monthly-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalMonthlyXml']);
    Route::get("$warehousePref-journal-monthly-detail-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalMonthlyDetail']);
    Route::get("xml-$warehousePref-journal-monthly-detail-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalMonthlyDetailXml']);
    Route::get("$warehousePref-journal-annually", [PartnerWarehouseJournalSummaryController::class, 'indexWarehouseJournalAnnually']);
    Route::get("xml-$warehousePref-journal-annually", [PartnerWarehouseJournalSummaryController::class, 'indexWarehouseJournalAnnuallyXml']);
    Route::get("$warehousePref-journal-annually-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalAnnually']);
    Route::get("xml-$warehousePref-journal-annually-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalAnnuallyXml']);
    Route::get("$warehousePref-journal-annually-detail-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalAnnuallyDetail']);
    Route::get("xml-$warehousePref-journal-annually-detail-detail", [PartnerWarehouseJournalSummaryController::class, 'detailWarehouseJournalAnnuallyDetailXml']);

    Route::get("$warehousePref-audit", [PartnerWarehouseAuditController::class, 'indexWarehouseAudit']);
    Route::get("xml-$warehousePref-audit", [PartnerWarehouseAuditController::class, 'indexWarehouseAuditXml']);
    Route::get("$warehousePref-audit-new", [PartnerWarehouseAuditController::class, 'newWarehouseAudit']);
    Route::post("$warehousePref-audit-new-submit", [PartnerWarehouseAuditController::class, 'newWarehouseAuditSubmit']);
    Route::get("$warehousePref-audit-detail", [PartnerWarehouseAuditController::class, 'detailWarehouseAudit']);
    Route::get("$warehousePref-audit-get-warehouse", [PartnerWarehouseAuditController::class, 'getGudangWarehouseAudit']);

    // --- Stock Opname ---
    Route::get("$warehousePref-stock-opname",              [PartnerWarehouseStockOpnameController::class, 'indexStockOpname']);
    Route::get("$warehousePref-stock-opname-data",         [PartnerWarehouseStockOpnameController::class, 'getStockOpnameData']);
    Route::get("$warehousePref-stock-opname-new",          [PartnerWarehouseStockOpnameController::class, 'createStockOpname']);
    Route::post("$warehousePref-stock-opname-submit",      [PartnerWarehouseStockOpnameController::class, 'submitStockOpname']);
    Route::get("$warehousePref-stock-opname-detail",       [PartnerWarehouseStockOpnameController::class, 'detailStockOpname']);
    Route::post("$warehousePref-stock-opname-update",      [PartnerWarehouseStockOpnameController::class, 'updateStockOpname']);
    Route::post("$warehousePref-stock-opname-finalize",    [PartnerWarehouseStockOpnameController::class, 'finalizeStockOpname']);
    Route::post("$warehousePref-stock-opname-action",     [PartnerWarehouseStockOpnameController::class, 'actionAdjustment']);
    Route::post("$warehousePref-audit-get-nomor", [PartnerWarehouseAuditController::class, 'getNomorWarehouseAudit']);
    Route::post("$warehousePref-stock-opname-add-adjustment", [PartnerWarehouseStockOpnameController::class, 'addAdjustment']);
    Route::get("$warehousePref-stock-opname-adjustment-data",  [PartnerWarehouseStockOpnameController::class, 'getOpnameAdjustments']);
    Route::get("$warehousePref-stock-opname-systemqty",        [PartnerWarehouseStockOpnameController::class, 'getSystemQuantity']);

    Route::post("$warehousePref-audit-get-temuan", [PartnerWarehouseAuditController::class, 'getTemuan']);

    $correctivePref = "$warehousePref-corrective-action";
    Route::get($correctivePref, [PartnerWarehouseCorrectiveController::class, 'indexCorrective']);
    Route::get("xml-$correctivePref", [PartnerWarehouseCorrectiveController::class, 'indexCorrectiveXml']);
    Route::get("$correctivePref-detail", [PartnerWarehouseCorrectiveController::class, 'detailCorrective']);
    Route::get("xml-$correctivePref-detail", [PartnerWarehouseCorrectiveController::class, 'detailCorrectiveXml']);
    Route::get("$correctivePref-detail-corrective", [PartnerWarehouseCorrectiveController::class, 'detailCorrectiveDetail']);
    Route::post("$correctivePref-detail-submit", [PartnerWarehouseCorrectiveController::class, 'detailCorrectiveDetailSubmit']);
    /** */

    /** audit category route */
    $masterAuditPref = "partner-master-audit";
    Route::get("$masterAuditPref-category", [PartnerMasterAuditController::class, 'indexMasterAuditCategory']);
    Route::get("$masterAuditPref-category-new", [PartnerMasterAuditController::class, 'newMasterAuditCategory']);
    Route::post("$masterAuditPref-category-new-submit", [PartnerMasterAuditController::class, 'newMasterAuditCategorySubmit']);
    Route::get("$masterAuditPref-category-detail", [PartnerMasterAuditController::class, 'detailMasterAuditCategory']);
    Route::post("$masterAuditPref-category-detail-submit", [PartnerMasterAuditController::class, 'detailMasterAuditCategorySubmit']);
    Route::post("$masterAuditPref-category-change-status", [PartnerMasterAuditController::class, 'changeStatusMasterAuditCategory']);
    Route::post("$masterAuditPref-category-update", [PartnerMasterAuditController::class, 'updateMasterAuditCategory']);
    Route::get("xml-$masterAuditPref-category", [PartnerMasterAuditController::class, 'indexMasterAuditCategoryXml']);
    Route::get("$masterAuditPref-parameter", [PartnerMasterAuditController::class, 'indexMasterAuditParameter']);
    Route::get("xml-$masterAuditPref-parameter", [PartnerMasterAuditController::class, 'indexMasterAuditParameterXml']);
    Route::get("$masterAuditPref-parameter-new", [PartnerMasterAuditController::class, 'newMasterAuditParameter']);
    Route::post("$masterAuditPref-parameter-new-submit", [PartnerMasterAuditController::class, 'newMasterAuditParameterSubmit']);
    Route::get("$masterAuditPref-parameter-detail", [PartnerMasterAuditController::class, 'detailMasterAuditParameter']);
    Route::post("$masterAuditPref-parameter-detail-submit", [PartnerMasterAuditController::class, 'newMasterAuditParameterSubmit']);
    Route::post("$masterAuditPref-parameter-change-status", [PartnerMasterAuditController::class, 'changeStatusMasterAuditParamater']);
    Route::post("$masterAuditPref-parameter-delete", [PartnerMasterAuditController::class, 'deleteMasterAuditParameter']);

    /** sop compliance route */
    $sopPref = "partner-master-sop";
    Route::get($sopPref, [PartnerMasterSOPController::class, 'indexSOP']);
    Route::get("$sopPref-new", [PartnerMasterSOPController::class, 'newSOP']);
    Route::get("$sopPref-detail", [PartnerMasterSOPController::class, 'detailSOP']);
    Route::post("$sopPref-new-submit", [PartnerMasterSOPController::class, 'storeSOP']);
    Route::post("$sopPref-detail-submit", [PartnerMasterSOPController::class, 'updateSOP']);
    Route::post("$sopPref-delete", [PartnerMasterSOPController::class, 'deleteSOP']);

    /** chat route */
    $chatPref = "partner-chat";
    Route::get("$chatPref-list", [PartnerChatListController::class, 'chatList']);
    Route::get("$chatPref-messages-{conversation}", [PartnerChatListController::class, 'getMessages']);
    Route::post("$chatPref-send", [PartnerChatListController::class, 'sendMessage']);
    Route::post("$chatPref-load-older", [PartnerChatListController::class, 'loadOlder']);
    Route::post("$chatPref-mark-read", [PartnerChatListController::class, 'markRead']);
    Route::post("$chatPref-check-read", [PartnerChatListController::class, 'checkRead']);

    /** chat route */
    $announcementPref = "partner-announcement";
    Route::get("$announcementPref", [PartnerAnnouncementController::class, 'partnerAnnouncement']);
    Route::get("xml-$announcementPref", [PartnerAnnouncementController::class, 'partnerAnnouncementXml']);
    Route::get("$announcementPref-new", [PartnerAnnouncementController::class, 'partnerAnnouncementNew']);
    Route::post("$announcementPref-new-submit", [PartnerAnnouncementController::class, 'partnerAnnouncementNewSubmit']);
    Route::get("$announcementPref-detail", [PartnerAnnouncementController::class, 'partnerAnnouncementDetail']);
    Route::post("$announcementPref-detail-submit", [PartnerAnnouncementController::class, 'partnerAnnouncementDetailSubmit']);

    /** ticket route */
    $ticketPref = "partner-ticket";
    Route::get("$ticketPref-new", [PartnerTicketController::class, 'ticketNew']);
    Route::post("$ticketPref-new-submit", [PartnerTicketController::class, 'ticketNewSubmit']);
    Route::get("$ticketPref-open", [PartnerTicketController::class, 'ticketOpen']);
    Route::get("xml-$ticketPref-open", [PartnerTicketController::class, 'ticketOpenXml']);
    Route::get("$ticketPref-open-detail", [PartnerTicketController::class, 'ticketOpenDetail']);
    Route::get("xml-$ticketPref-open-detail", [PartnerTicketController::class, 'ticketOpenDetailXml']);
    Route::post("$ticketPref-open-detail-submit", [PartnerTicketController::class, 'ticketOpenDetailSubmit']);
    Route::get("$ticketPref-history", [PartnerTicketController::class, 'ticketHistory']);
    Route::get("xml-$ticketPref-history", [PartnerTicketController::class, 'ticketHistoryXml']);
    Route::get("$ticketPref-history-detail", [PartnerTicketController::class, 'ticketHistoryDetail']);
    Route::get("xml-$ticketPref-history-detail", [PartnerTicketController::class, 'ticketHistoryDetailXml']);

    /** broadcast route */
    $broadcastPref = "broadcast";
    Route::get("$broadcastPref-index", [BroadcastController::class, 'index']);
    Route::get("$broadcastPref-detail", [BroadcastController::class, 'detail']);
    Route::get("$broadcastPref-create", [BroadcastController::class, 'create']);
    Route::post("$broadcastPref-submit", [BroadcastController::class, 'submit']);
    Route::get("$broadcastPref-load-data", [BroadcastController::class, 'indexXML']);
    Route::get("$broadcastPref-detail-data", [BroadcastController::class, 'detailData']);
    /** */

    /** panduan operasional route */
    $panduanOpsPref = "panduan";
    Route::get("$panduanOpsPref-index", [OperationalController::class, 'index']);
    Route::get("$panduanOpsPref-create", [OperationalController::class, 'create']);
    Route::get("$panduanOpsPref-detail", [OperationalController::class, 'detail']);
    Route::post("$panduanOpsPref-submit", [OperationalController::class, 'submit']);
    Route::post("$panduanOpsPref-delete", [OperationalController::class, 'delete']);
    Route::get("$panduanOpsPref-load-data", [OperationalController::class, 'loadXML']);
    /** */

    /**  notification route */
    $notification = "notification";
    Route::get("$notification-getall", [NotificationController::class, 'getAll']);
    Route::post("$notification-read", [NotificationController::class, 'markAsRead']);
    Route::get("$notification-remind-contract-expiration", [NotificationController::class, 'reminderContractExpiration']);
    /** */

    /** projection route */
    $projection = "projection";
    $expenditure = "expenditure";
    Route::get("$projection-index", [PartnerProfitSharingController::class, 'indexProjection']);
    Route::get("$projection-create", [PartnerProfitSharingController::class, 'createProjection']);
    Route::get("$projection-data-projection", [PartnerProfitSharingController::class, 'projectionData']);
    Route::post("$projection-upload", [PartnerProfitSharingController::class, 'createMitraProjection']);
    Route::get("$projection-template", [PartnerProfitSharingController::class, 'downloadProjectionTemplate']);
    Route::get("$expenditure-data-expenditure", [PartnerProfitSharingController::class, 'expenditureData']);

    /** Capital expenditure  */
    $capexPrefs = "partner-capex";
    Route::get("$capexPrefs-index", [ExpenditureController::class, 'indexCapitalExpenditure']);
    Route::get("$capexPrefs-create", [ExpenditureController::class, 'createCapitalExpenditure']);
    Route::get("$capexPrefs-detail", [ExpenditureController::class, 'getCapexDetail']);
    Route::post("$capexPrefs-submit", [ExpenditureController::class, 'submitCapitalExpenditure']);
    Route::post("$capexPrefs-submit-edit", [ExpenditureController::class, 'editCapitalExpenditure']);
    Route::post("$capexPrefs-delete", [ExpenditureController::class, 'deleteCapitalExpenditure']);
    Route::get("$capexPrefs-data", [ExpenditureController::class, 'getCapitalExpenditureData']);
    /** */


    /** profit sharing */
    $profitSharingPref = 'partner-profit-sharing';
    Route::get("$profitSharingPref", [PartnerProfitSharingController::class, 'indexProfitSharing']);
    Route::get("xml-$profitSharingPref", [PartnerProfitSharingController::class, 'indexProfitSharingXml']);
    Route::get("$profitSharingPref-lk-monthly", [PartnerProfitSharingController::class, 'lkMonthlyProfitSharing']);
    Route::get("xml-$profitSharingPref-lk-monthly", [PartnerProfitSharingController::class, 'lkProfitSharingXmlV2']);
    Route::get("$profitSharingPref-lk-annually", [PartnerProfitSharingController::class, 'lkAnnuallyProfitSharing']);
    Route::get("xml-$profitSharingPref-lk-annually", [PartnerProfitSharingController::class, 'lkProfitSharingXmlV2']);
    Route::get("$profitSharingPref-overview", [PartnerProfitSharingController::class, 'overviewProfitSharing']);
    Route::get("$profitSharingPref-overview-user", [PartnerProfitSharingController::class, 'overviewUserProfitSharing']);
    Route::get("xml-$profitSharingPref-overview", [PartnerProfitSharingController::class, 'overviewProfitSharingXml']);
    Route::get("$profitSharingPref-download", [PartnerProfitSharingController::class, 'downloadProfitSharingApplication']);
    Route::post("$profitSharingPref-submit-application", [PartnerProfitSharingController::class, 'partnerSubmitProfitSharingApplication']);

    Route::get("$profitSharingPref-overview2", [PartnerProfitSharingController::class, 'indexProfitSharingOverview2']);
    Route::get("xml-$profitSharingPref-overview2", [PartnerProfitSharingController::class, 'indexProfitSharingOverview2Xml']);
    Route::get("$profitSharingPref-management-fee", [PartnerProfitSharingController::class, 'indexProfitSharingManagementFee']);
    Route::get("xml-$profitSharingPref-management-fee", [PartnerProfitSharingController::class, 'indexProfitSharingManagementFeeXml']);

    Route::get("$profitSharingPref-mitra-monthly", [PartnerProfitSharingController::class, 'monthlyMitraprofitSharing']);
    Route::get("$profitSharingPref-mitra-annually", [PartnerProfitSharingController::class, 'annuallyMitraprofitSharing']);

    Route::get("$profitSharingPref-overview-mitra", [PartnerProfitSharingController::class, 'indexOverviewMitraProfitSharing']);
    Route::get("xml-$profitSharingPref-overview-mitra", [PartnerProfitSharingController::class, 'indexOverviewMitraProfitSharingXml']);
    Route::get("$profitSharingPref-overview-detail", [PartnerProfitSharingController::class, 'detailOverviewMitraProfitSharing']);

    Route::get("$profitSharingPref-dashboard", [PartnerProfitSharingController::class, 'dashboardProfitSharing']);
    Route::get("xml-$profitSharingPref-dashboard", [PartnerProfitSharingController::class, 'dashboardProfitSharingXml']);

    Route::get("$profitSharingPref-data", [PartnerProfitSharingController::class, 'getProfitSharingApprovalData']);
    Route::get("$profitSharingPref-data-log", [PartnerProfitSharingController::class, 'getProfitSharingApprovalDataLog']);

    // Route::post("$profitSharingPref-proceed", [ApprovalController::class, 'processProfitSharingToNextProgress']);
    Route::get("$profitSharingPref-approval-index", [ApprovalController::class, 'indexProfitSharing']);
    Route::get("$profitSharingPref-approval-create", [ApprovalController::class, 'createProfitSharingApplication']);
    Route::get("$profitSharingPref-approval-detail", [ApprovalController::class, 'getProfitSharingApprovalDetail']);
    Route::post("$profitSharingPref-approve", [ApprovalController::class, 'processProfitSharingToNextProgress']);
    Route::post("$profitSharingPref-preview-application", [PartnerProfitSharingController::class, 'previewProfitSharingApplication']);
    Route::post("$profitSharingPref-submit-application", [PartnerProfitSharingController::class, 'finalizeProfitSharingApplication']);

    Route::get("$profitSharingPref-royalty-index", [PartnerProfitSharingController::class, 'indexRoyaltyPayment']);
    Route::get("$profitSharingPref-royalty-data", [PartnerProfitSharingController::class, 'getRoyaltyPaymentData']);
    Route::post("$profitSharingPref-royalty-update", [PartnerProfitSharingController::class, 'updateRoyaltyPaymentData']);
    // Route::post("$profitSharingPref-royalty-submit", [PartnerProfitSharingController::class, 'submitRoyaltyPayment']);
    // Route::post("$profitSharingPref-send-notification", [NotificationController::class, 'sendRoyaltyNotification']);

    /**master data route */
    $partner = "partner";

    Route::get("$partner-data-active-mitra", [UserController::class, 'getPartner']);
    Route::get("$partner-data-sales", [UserController::class, 'getSalesperson']);
    Route::get("my-profile", [UserController::class, 'profilePage']);
    Route::get("$partner-profile-data", [UserController::class, 'getMitraData']);
    Route::post("$partner-profile-update", [UserController::class, 'updateMitraData']);
    Route::post("$partner-profile-update-signature", [UserController::class, 'updateSignature']);

    $cns = "cns";
    Route::get("$cns-data-police-license", [UCOLogisticController::class, 'getPoliceLicenseNumber']);



    /** renewal  */
    $partnerRenewalPrefs = "partner-renewal";
    Route::get("$partnerRenewalPrefs-renewal-index", [RenewalController::class, 'indexRenewal']);
    Route::get("$partnerRenewalPrefs-data", [RenewalController::class, 'getRenewalData']);
    Route::get("$partnerRenewalPrefs-data-log", [PartnerProfitSharingController::class, 'getProfitSharingApprovalDataLog']);
    // Route::get("$partnerRenewalPrefs-termination-index", [RenewalController::class, 'indexTermination']);
    Route::get("$partnerRenewalPrefs-transfer-index", [RenewalController::class, 'indexTransferMitra']);
    Route::get("$partnerRenewalPrefs-approval-index", [RenewalController::class, 'indexApproval']);
    Route::get("$partnerRenewalPrefs-approval-detail", [RenewalController::class, 'getRenewalDetail']);
    Route::get("$partnerRenewalPrefs-approval-create", [RenewalController::class, 'createApproval']);
    Route::post("$partnerRenewalPrefs-approval-approve", [ApprovalController::class, 'processRenewalToNextProgress']);
    Route::get("$partnerRenewalPrefs-download", [RenewalController::class, 'downloadRenewalApplication']);
    Route::post("$partnerRenewalPrefs-preview-application", [RenewalController::class, 'previewRenewalApplication']);
    Route::post("$partnerRenewalPrefs-finalize-application", [RenewalController::class, 'finalizeRenewalApplication']);
    Route::post("$partnerRenewalPrefs-submit-application", [RenewalController::class, 'finalizeRenewalApplication']);

    /** exit/terminasi */
    $partnerTerminationPrefs = "partner-termination";
    Route::get("$partnerTerminationPrefs-index", [RenewalController::class, 'indexTermination']);
    Route::get("$partnerTerminationPrefs-data", [RenewalController::class, 'getTerminationData']);
    Route::get("$partnerTerminationPrefs-download", [RenewalController::class, 'downloadTerminationApplication']);
    Route::post("$partnerTerminationPrefs-preview-application", [RenewalController::class, 'previewTerminationApplication']);
    Route::post("$partnerTerminationPrefs-finalize-application", [RenewalController::class, 'finalizeTerminationApplication']);
    Route::post("$partnerTerminationPrefs-submit-application", [RenewalController::class, 'finalizeTerminationApplication']);
    Route::get("$partnerTerminationPrefs-approval-index", [RenewalController::class, 'indexTerminationApproval']);
    Route::get("$partnerTerminationPrefs-approval-create", [RenewalController::class, 'createTerminationApproval']);
    Route::get("$partnerTerminationPrefs-approval-data", [ApprovalController::class, 'getApprovalData']);
    Route::get("$partnerTerminationPrefs-approval-data-log", [ApprovalController::class, 'getApprovalDataLog']);
    Route::post("$partnerTerminationPrefs-approval-approve", [ApprovalController::class, 'processTerminationToNextProgress']);

    Route::get("$partnerTerminationPrefs-approval-detail", [RenewalController::class, 'getTerminationApprovalDetail']);
    /** transfer kepemilikan kemitraan */
    $partnerTransferPrefs = "partner-transfer-membership";
    Route::get("$partnerTransferPrefs-index", [RenewalController::class, 'indexTransferMembership']);
    Route::get("$partnerTransferPrefs-create-application", [RenewalController::class, 'createTransferMembershipApplication']);
    Route::get("$partnerTransferPrefs-data", [RenewalController::class, 'getTransferMembershipData']);
    Route::post("$partnerTransferPrefs-update-application", [RenewalController::class, 'updateTransferMembershipApplication']);
    Route::post("$partnerTransferPrefs-preview-application", [RenewalController::class, 'previewTransferMembershipApplication']);
    Route::post("$partnerTransferPrefs-finalize-application", [RenewalController::class, 'finalizeTransferMembershipApplication']);
    Route::get("$partnerTransferPrefs-download", [RenewalController::class, 'downloadTransferMembershipApplication']);
    Route::get("$partnerTransferPrefs-approval-index", [ApprovalController::class, 'indexTransferMembershipApproval']);
    Route::get("$partnerTransferPrefs-approval-create", [ApprovalController::class, 'createTransferMembershipApproval']);
    Route::get("$partnerTransferPrefs-approval-data", [ApprovalController::class, 'getApprovalData']);
    Route::get("$partnerTransferPrefs-approval-data-log", [ApprovalController::class, 'getApprovalDataLog']);
    Route::post("$partnerTransferPrefs-approval-approve", [ApprovalController::class, 'processTransferMembershipToNextProgress']);
    Route::get("$partnerTransferPrefs-approval-detail", [ApprovalController::class, 'getTransferMembershipApprovalDetail']);


    /** OnboardingController */
    $onboardingPrefs = "partner-onboarding";
    Route::get("$onboardingPrefs-approval-data", [OnboardingController::class, 'getOnboardingApprovalData']);
    Route::post("$onboardingPrefs-approval-submit", [OnboardingController::class, 'processOnboardingApproval']);
    Route::get("$onboardingPrefs-approval-data-log", [OnboardingController::class, 'getOnboardingApprovalDataLog']);
    Route::get("$onboardingPrefs-download-doc", [OnboardingController::class, 'downloadGeneratedDoc']);
    Route::post("$onboardingPrefs-preview-mou", [OnboardingController::class, 'previewMou']);
    Route::post("$onboardingPrefs-submit-mou", [OnboardingController::class, 'uploadMou']);
    Route::post("$onboardingPrefs-preview-pks", [OnboardingController::class, 'previewPks']);
    Route::post("$onboardingPrefs-submit-pks", [OnboardingController::class, 'uploadPks']);
    Route::post("$onboardingPrefs-force-approve", [OnboardingController::class, 'forceApprove']);

    /** Partner Sales */
    $salesPrefs = "partner-sales";
    Route::get("$salesPrefs-master-target", [PartnerSalesController::class, 'masterTarget']);
    Route::get("xml-$salesPrefs-master-target", [PartnerSalesController::class, 'masterTargetXml']);
    Route::post("$salesPrefs-master-target-update", [PartnerSalesController::class, 'masterTargetUpdate']);
    Route::get("$salesPrefs-tiering", [PartnerSalesController::class, 'tieringSales']);
    Route::get("xml-$salesPrefs-tiering", [PartnerSalesController::class, 'tieringSalesXml']);
    Route::get("$salesPrefs-team-performance", [PartnerSalesController::class, 'teamPerformanceSales']);
    Route::get("xml-$salesPrefs-team-performance", [PartnerSalesController::class, 'teamPerformanceSalesXml']);
    Route::get("$salesPrefs-pipeline-leads", [PartnerSalesController::class, 'pipelineLeads']);
    Route::get("xml-$salesPrefs-pipeline-leads", [PartnerSalesController::class, 'pipelineLeadsXml']);
    Route::get("$salesPrefs-ratio-pipeline-leads", [PartnerSalesController::class, 'ratioPipelineLeads']);
    Route::get("xml-$salesPrefs-ratio-pipeline-leads", [PartnerSalesController::class, 'ratioPipelineLeadsXml']);
    Route::get("$salesPrefs-ratio-pipeline-deal", [PartnerSalesController::class, 'ratioPipelineDeal']);
    Route::get("xml-$salesPrefs-ratio-pipeline-deal", [PartnerSalesController::class, 'ratioPipelineDealXml']);
    Route::get("$salesPrefs-aftersales-profit-mitra", [PartnerSalesController::class, 'afterSalesProfitMitra']);
    Route::get("xml-$salesPrefs-aftersales-profit-mitra", [PartnerSalesController::class, 'afterSalesProfitMitraXmlV2']);
    Route::get("test-xml-$salesPrefs-aftersales-profit-mitra", [PartnerSalesController::class, 'afterSalesProfitMitraCollection']);
    Route::get("$salesPrefs-aftersales-handling-complain", [PartnerSalesController::class, 'afterSalesHandlingComplain']);
    Route::get("xml-$salesPrefs-aftersales-handling-complain", [PartnerSalesController::class, 'afterSalesHandlingComplainXml']);
    Route::get("$salesPrefs-performance/monthly-update", [PartnerSalesController::class, 'updateAllSalesPerformance']);


    /** Survey controller */
    $surveyPrefs = "partner-survey";
    Route::get("$surveyPrefs-dashboard", [SurveyController::class, 'dashboardSurvey']);
    Route::get("$surveyPrefs-index", [SurveyController::class, 'indexSurvey']);
    Route::get("$surveyPrefs-create", [SurveyController::class, 'createMasterDataSurvey']);
    Route::get("$surveyPrefs-create-reply", [SurveyController::class, 'createReplyMasterDataSurvey']);
    Route::get("$surveyPrefs-data-history", [SurveyController::class, "getSurveyHistoryData"]);
    Route::get("$surveyPrefs-data", [SurveyController::class, 'getMasterDataSurvey']);
    Route::post("$surveyPrefs-submit", [SurveyController::class, 'submitMasterDataSurvey']);
    Route::post("$surveyPrefs-update", [SurveyController::class, "updateMasterDataSurvey"]);
    Route::post("$surveyPrefs-delete", [SurveyController::class, "deleteMasterDataSurvey"]);
    Route::get("$surveyPrefs-approval-index", [SurveyController::class, 'indexApprovalSurvey']);
    Route::get("$surveyPrefs-approval-data", [ApprovalController::class, 'getApprovalData']);
    Route::get("$surveyPrefs-approval-data-log", [ApprovalController::class, 'getApprovalDataLog']);
    Route::post("$surveyPrefs-approval-submit", [ApprovalController::class, 'processSurveyToNextProgress']);

    /** Perhitungan Valuasi */
    $valuationPrefs = "partner-valuation";
    Route::get("$valuationPrefs", [PartnerValuationController::class, 'indexValuation']);
    Route::get("xml-$valuationPrefs", [PartnerValuationController::class, 'indexValuationXml']);
    Route::get("$valuationPrefs-detail", [PartnerValuationController::class, 'detailValuation']);
    Route::get("xml-$valuationPrefs-detail", [PartnerValuationController::class, 'detailValuationXml']);
    Route::get("xml-$valuationPrefs-detail-aggregate", [PartnerValuationController::class, 'detailAggregateValuationXml']);
    Route::get("$valuationPrefs-summary", [PartnerValuationController::class, 'summaryValuation']);
    Route::get("xml-$valuationPrefs-summary", [PartnerValuationController::class, 'summaryValuationXml']);

    /** Training (LMS) */
    $masterTrainingPref = "partner-master-training";
    Route::get("$masterTrainingPref", [PartnerMasterTrainingController::class, 'indexTraining']);
    Route::get("xml-$masterTrainingPref", [PartnerMasterTrainingController::class, 'indexTrainingXml']);
    Route::post("$masterTrainingPref-update", [PartnerMasterTrainingController::class, 'updateTraining']);

    $masterMaterialPref = "partner-master-material";
    Route::get("$masterMaterialPref", [PartnerMasterMaterialController::class, 'indexMaterial']);
    Route::get("xml-$masterMaterialPref", [PartnerMasterMaterialController::class, 'indexMaterialXml']);
    Route::get("$masterMaterialPref-new", [PartnerMasterMaterialController::class, 'newMaterial']);
    Route::get("xml-$masterMaterialPref-user", [PartnerMasterMaterialController::class, 'userMaterialXml']);
    Route::post("$masterMaterialPref-new-submit", [PartnerMasterMaterialController::class, 'newMaterialSubmit']);
    Route::get("$masterMaterialPref-detail", [PartnerMasterMaterialController::class, 'detailMaterial']);
    Route::get("xml-$masterMaterialPref-detail-user", [PartnerMasterMaterialController::class, 'detailMaterialXml']);
    Route::post("$masterMaterialPref-detail-submit", [PartnerMasterMaterialController::class, 'detailMaterialSubmit']);
    Route::get("$masterMaterialPref-detail", [PartnerMasterMaterialController::class, 'detailMaterial']);
    Route::post("$masterMaterialPref-detail-submit", [PartnerMasterMaterialController::class, 'detailMaterialSubmit']);

    $masterSatisficationPref = "partner-master-satisfication";
    Route::get("$masterSatisficationPref", [PartnerMasterSatisficationController::class, 'indexSatisfication']);
    Route::get("xml-$masterSatisficationPref", [PartnerMasterSatisficationController::class, 'indexSatisficationXml']);
    Route::post("$masterSatisficationPref-update", [PartnerMasterSatisficationController::class, 'updateSatisfication']);

    $trainingPref = "partner-training";
    Route::get("$trainingPref", [PartnerTrainingController::class, 'indexTraining']);
    Route::get("xml-$trainingPref", [PartnerTrainingController::class, 'indexTrainingXml']);
    Route::get("$trainingPref-new", [PartnerTrainingController::class, 'newTraining']);
    Route::post("$trainingPref-new-submit", [PartnerTrainingController::class, 'newTraining']);
    Route::get("$trainingPref-detail", [PartnerTrainingController::class, 'detailTraining']);
    Route::get("$trainingPref-approval", [PartnerTrainingController::class, 'approvalTraining']);
    Route::post("$trainingPref-get-speaker", [PartnerTrainingController::class, 'getSpeaker']);
    Route::get("xml-$trainingPref-approval", [PartnerTrainingController::class, 'approvalTrainingXml']);
    Route::get("$trainingPref-approval-detail", [PartnerTrainingController::class, 'approvalTrainingDetail']);
    Route::post("$trainingPref-approval-detail-submit", [PartnerTrainingController::class, 'approvalTrainingDetailSubmit']);
    Route::get("$trainingPref-list", [PartnerTrainingController::class, 'listTraining']);
    Route::get("xml-$trainingPref-list", [PartnerTrainingController::class, 'listTrainingXml']);
    Route::get("$trainingPref-list-detail", [PartnerTrainingController::class, 'listTrainingDetail']);
    Route::get("xml-$trainingPref-list-detail-participant", [PartnerTrainingController::class, 'listTrainingDetailParticipantXml']);
    Route::get("xml-$trainingPref-list-detail-material", [PartnerTrainingController::class, 'listTrainingDetailMaterialXml']);
    Route::get("$trainingPref-attend", [PartnerTrainingController::class, 'attendTraining']);
    Route::get("xml-$trainingPref-attend", [PartnerTrainingController::class, 'attendTrainingXml']);
    Route::get("$trainingPref-attend-presence", [PartnerTrainingController::class, 'attendTrainingPrecense']);
    Route::get("$trainingPref-assignment", [PartnerTrainingController::class, 'assignmentTraining']);
    Route::get("xml-$trainingPref-assignment", [PartnerTrainingController::class, 'assignmentTrainingXml']);
    Route::get("$trainingPref-create", [PartnerTrainingController::class, 'createTraining']);
    Route::post("$trainingPref-create-submit", [PartnerTrainingController::class, 'createTrainingSubmit']);
    Route::get("$trainingPref-application", [PartnerTrainingController::class, 'applicationTraining']);
    Route::post("$trainingPref-application-submit", [PartnerTrainingController::class, 'applicationTrainingSubmit']);
    Route::get("$trainingPref-satisfication", [PartnerTrainingController::class, 'satisficationTraining']);
    Route::get("xml-$trainingPref-satisfication", [PartnerTrainingController::class, 'satisficationTrainingXml']);
    Route::get("$trainingPref-satisfication-new", [PartnerTrainingController::class, 'satisficationTrainingNew']);
    Route::post("$trainingPref-satisfication-new-submit", [PartnerTrainingController::class, 'satisficationTrainingNewSubmit']);
    Route::get("$trainingPref-satisfication-detail", [PartnerTrainingController::class, 'satisficationTrainingDetail']);
    Route::get("$trainingPref-satisfication-manager", [PartnerTrainingController::class, 'satisficationManagerTraining']);
    Route::get("xml-$trainingPref-satisfication-manager", [PartnerTrainingController::class, 'satisficationManagerTrainingXml']);
    Route::get("$trainingPref-satisfication-manager-new", [PartnerTrainingController::class, 'satisficationManagerTrainingNew']);
    Route::post("$trainingPref-satisfication-manager-new-submit", [PartnerTrainingController::class, 'satisficationManagerTrainingNewSubmit']);
    Route::get("$trainingPref-satisfication-manager-detail", [PartnerTrainingController::class, 'satisficationManagerTrainingDetail']);
    Route::get("$trainingPref-certificate-signature", [PartnerTrainingController::class, 'certificateTrainingSignature']);
    Route::post("$trainingPref-certificate-signature-submit", [PartnerTrainingController::class, 'certificateTrainingSignatureSubmit']);
    Route::get("$trainingPref-certificate", [PartnerTrainingController::class, 'certificateTraining']);
    Route::get("xml-$trainingPref-certificate", [PartnerTrainingController::class, 'certificateTrainingXml']);
    Route::get("$trainingPref-certificate-print", [PartnerTrainingController::class, 'certificateTrainingPrint']);
    Route::get("$trainingPref-certificate-mentor", [PartnerTrainingController::class, 'certificateMentorTraining']);
    Route::get("xml-$trainingPref-certificate-mentor", [PartnerTrainingController::class, 'certificateMentorTrainingXml']);
    Route::get("$trainingPref-certificate-mentor-print", [PartnerTrainingController::class, 'certificateMentorTrainingPrint']);
    Route::get("$trainingPref-library", [PartnerTrainingController::class, 'libraryTraining']);
    Route::get("xml-$trainingPref-library", [PartnerTrainingController::class, 'libraryTrainingXml']);
    Route::get("$trainingPref-report-mitra", [PartnerTrainingController::class, 'reportMitraTraining']);
    Route::get("xml-$trainingPref-report-mitra", [PartnerTrainingController::class, 'reportMitraTrainingXml']);
    Route::get("$trainingPref-mail", [PartnerTrainingController::class, 'mailTraining']);

    /** Marketing & Branding */
    $marketingPrefs = "partner-branding";
    Route::get("$marketingPrefs-marketing-index", [MarketingController::class, 'indexMarketing']);
    Route::get("$marketingPrefs-marketing-recap-data", [MarketingController::class, 'getRecapMarketingData']);
    Route::get("$marketingPrefs-marketing-recap-index", [MarketingController::class, 'indexMarketingRecap']);
    Route::get("$marketingPrefs-promotion-index", [MarketingController::class, 'indexPromotion']);
    Route::get("$marketingPrefs-marketing-data", [MarketingController::class, 'selectMarketingData']);
    Route::get("$marketingPrefs-promotion-data", [MarketingController::class, 'getPromotionData']);
    Route::get("$marketingPrefs-promotion-generate-rab", [MarketingController::class, 'generateVoucherRAB']);
    Route::get("$marketingPrefs-marketing-create", [MarketingController::class, 'createMarketingData']);
    Route::post("$marketingPrefs-marketing-submit", [MarketingController::class, 'submitMarketing']);
    Route::put("$marketingPrefs-marketing-update", [MarketingController::class, 'updateMarketingData']);
    Route::get("$marketingPrefs-promotion-create", [MarketingController::class, 'createPromotionData']);
    Route::post("$marketingPrefs-promotion-submit", [MarketingController::class, 'submitPromotion']);
    Route::get("$marketingPrefs-monitoring-index", [MarketingController::class, 'indexMonitoring']);
    Route::get("$marketingPrefs-monitoring-create", [MarketingController::class, 'createMonitoringData']);
    Route::get("$marketingPrefs-monitoring-data", [MarketingController::class, 'getMonitoringPromotionData']);
    Route::post("$marketingPrefs-monitoring-submit", [MarketingController::class, 'submitMonitoring']);
    Route::post("$marketingPrefs-followup-submit", [MarketingController::class, 'followupPromotion']);
    Route::get("$marketingPrefs-approval-index", [ApprovalController::class, 'indexMarketingApproval']);
    Route::get("$marketingPrefs-approval-index", [ApprovalController::class, 'indexMarketingApproval']);
    Route::post("$marketingPrefs-approval-submit", [ApprovalController::class, 'processPromotionApproval']);
    Route::get("$marketingPrefs-evaluation-index", [MarketingController::class, 'indexEvaluation']);
    Route::get("$marketingPrefs-evaluation-data", [MarketingController::class, 'getEvaluationData']);
    Route::post("$marketingPrefs-evaluation-submit", [MarketingController::class, 'submitPromotionEvaluation']);
    Route::get("$marketingPrefs-export", [MarketingController::class, 'exportMarketingData']);


    $partnerCompliance = "partner-compliance";
    Route::get("$partnerCompliance-tax-index", [ComplianceController::class, 'indexTax']);
    Route::post("$partnerCompliance-tax-update", [ComplianceController::class, 'updateTaxCompliance']);
    Route::get("$partnerCompliance-legal-index", [ComplianceController::class, 'indexLegal']);
    Route::get("$partnerCompliance-tax-data", [ComplianceController::class, 'selectTaxComplianceData']);
    Route::get("$partnerCompliance-legal-data", [ComplianceController::class, 'selectLegalComplianceData']);
    Route::post("$partnerCompliance-legal-submit", [ComplianceController::class, 'inputLegalCompliance']);
    Route::get("$partnerCompliance-legal-create", [ComplianceController::class, 'createLegalCompliance']);


    $partnerUCO = "partner-uco";
    Route::get("$partnerUCO-instock", [UCOLogisticController::class, 'indexInboundUCO']);
    Route::post("$partnerUCO-instock-update", [UCOLogisticController::class, 'updateInstockPhoto']);
    Route::get("$partnerUCO-instock-po-data", [UCOLogisticController::class, 'getInstockPOData']);
    Route::get("$partnerUCO-instock-dregs-data", [UCOLogisticController::class, 'getInstockDregsData']);
    Route::post("$partnerUCO-instock-dregs-submit", [UCOLogisticController::class, 'submitInstockDregs']);
    Route::post("$partnerUCO-instock-recommendation", [UCOLogisticController::class, 'updateRecommendation']);
    Route::get("$partnerUCO-instock-supplies-data", [UCOLogisticController::class, 'getInstockSuppliesData']);
    Route::post("$partnerUCO-instock-supplies-submit", [UCOLogisticController::class, 'submitInstockSupply']);
    Route::post("$partnerUCO-instock-supplies-delete", [UCOLogisticController::class, 'deleteInstockSupply']);
    Route::get("$partnerUCO-instock-containers", [UCOLogisticController::class, 'getInstockContainers']);
    Route::post("$partnerUCO-instock-preview", [UCOLogisticController::class, 'previewInstockAggregation']);
    Route::post("$partnerUCO-instock-submit-batch", [UCOLogisticController::class, 'submitInstockBatch']);
    Route::get("$partnerUCO-inbound-timbang-create", [UCOLogisticController::class, 'createInboundUCO']);
    Route::post("$partnerUCO-inbound-timbang-submit", [UCOLogisticController::class, 'submitInboundUCO']);
    Route::get("$partnerUCO-inbound-timbang-data", [UCOLogisticController::class, 'getUCOInboundXml']);

    Route::get("partner-uco-inbound-quality-check", function () {
        return view('uco.inbound-quality-check');
    });

    Route::get("partner-uco-unit-category", [UCOLogisticController::class, 'indexUnitCategory']);

    Route::get("$partnerUCO-outbound", [UCOLogisticController::class, 'indexOutboundUCO']);
    Route::get("$partnerUCO-outstock", [UCOLogisticController::class, 'indexOutstockUCO']);
    Route::get("$partnerUCO-outbound-data", [UCOLogisticController::class, 'getUCOOutboundXml']);
    Route::get("partner-outstock", [UCOLogisticController::class, 'indexOutstock']);
    Route::get("partner-outstock-data", [UCOLogisticController::class, 'getOutstockData']);
    Route::get("partner-outstock-create", [UCOLogisticController::class, 'createOutstock']);
    Route::post("partner-outstock-create-submit", [UCOLogisticController::class, 'submitCreateOutstock']);
    Route::get("partner-outstock-detail", [UCOLogisticController::class, 'detailOutstock']);
    Route::post("partner-outstock-loading-submit", [UCOLogisticController::class, 'submitOutstockLoading']);
    Route::post("partner-outstock-loading-upload-photo", [UCOLogisticController::class, 'uploadOutstockLoadingPhoto']);
    Route::post("partner-outstock-handover-submit", [UCOLogisticController::class, 'submitOutstockHandover']);
    Route::post("partner-outstock-handover-upload-photo", [UCOLogisticController::class, 'uploadOutstockHandoverPhoto']);
    Route::get("partner-outstock-delivery-note", [UCOLogisticController::class, 'generateDeliveryNote']);


    Route::get("partner-uco-outbound-pickup-request", function () {
        return "OK";
    });

    Route::get("partner-uco-outbound-pickup-parameter", function () {
        return "OK";
    });

    Route::get("partner-uco-outbound-report-inbound-source", [UCOLogisticController::class, 'indexInboundSource']);

    Route::get("partner-uco-outbound-report-stock-trace", function () {
        return "OK";
    });

    Route::get("partner-uco-outbound-report-stock-reconciliation", function () {
        return "OK";
    });

    Route::get("partner-uco-outbound-report-stock-opname-adjustment", function () {
        return "OK";
    });


    $partnerkpi = "partner-performance";

    Route::get("$partnerkpi-kpi-index", [PerformanceController::class, 'indexKPI']);
    Route::get("$partnerkpi-kpi-data", [PerformanceController::class, 'getMasterKPIData']);
    Route::get("$partnerkpi-kpi-create", [PerformanceController::class, 'createMasterKPIData']);
    Route::get("$partnerkpi-kpi-update", [PerformanceController::class, 'updateMasterKPIDataPage']);
    Route::post("$partnerkpi-kpi-submit", [PerformanceController::class, 'submitMasterKPIData']);
    Route::post("$partnerkpi-kpi-submit-edit", [PerformanceController::class, 'updateMasterKPIData']);

    $partnerDashboard = "partner-dashboard";

    Route::get("$partnerDashboard-membership", [PartnerSalesController::class, 'membershipDashboardPage']);
    Route::get("$partnerDashboard-membership-data", [PartnerSalesController::class, 'membershipDashboardData']);
    Route::get("$partnerDashboard-financial-insight", [PartnerSalesController::class, 'financialInsightDashboardPage']);
    Route::get("$partnerDashboard-financial-insight-data", [PartnerSalesController::class, 'financialInsightDashboardData']);
    Route::get("$partnerDashboard-aftersales", [PartnerSalesController::class, 'aftersalesDashboardPage']);
    Route::get("$partnerDashboard-aftersales-data", [PartnerSalesController::class, 'aftersalesDashboardData']);
    Route::get("$partnerDashboard-compliance", [PartnerWarehouseCorrectiveController::class, 'complianceDashboardPage']);
    Route::get("$partnerDashboard-compliance-data", [PartnerWarehouseCorrectiveController::class, 'complianceDashboardData']);


    $vesselPref = "cns-vessel-schedule";
    Route::group(['middleware' => 'can:cns.vessel_schedule.view'], function () use ($vesselPref) {
        Route::get("$vesselPref", [VesselScheduleController::class, "indexVesselSchedule"]);
        Route::get("xml-$vesselPref", [VesselScheduleController::class, "indexVesselScheduleXml"]);
        Route::get("$vesselPref-detail", [VesselScheduleController::class, "detailVesselSchedule"]);
        Route::get("xml-$vesselPref-detail-log", [VesselScheduleController::class, "detailLogVesselScheduleXml"]);
        Route::get("$vesselPref-bookings", [VesselScheduleController::class, "bookings"]);
    });
    Route::group(['middleware' => 'can:cns.vessel_schedule.create'], function () use ($vesselPref) {
        Route::get("$vesselPref-new", [VesselScheduleController::class, "newVesselSchedule"]);
        Route::post("$vesselPref-new-submit", [VesselScheduleController::class, "newVesselScheduleSubmit"]);
    });
    Route::group(['middleware' => 'can:cns.vessel_schedule.edit'], function () use ($vesselPref) {
        Route::post("$vesselPref-detail-submit", [VesselScheduleController::class, "detailVesselScheduleSubmit"]);
    });

    $stuffPref = "cns-stuffing";
    Route::group(['middleware' => 'can:cns.stuffing.view'], function () use ($stuffPref) {
        Route::get("$stuffPref", [CNSStuffingController::class, "indexStuffing"]);
        Route::get("xml-$stuffPref", [CNSStuffingController::class, "indexStuffingXml"]);
        Route::get("$stuffPref-report", [CNSStuffingController::class, "generateStuffingReport"]);
        Route::get("$stuffPref-detail", [CNSStuffingController::class, "detailStuffing"]);
        Route::get("xml-$stuffPref-detail", [CNSStuffingController::class, "detailStuffingXml"]);
        Route::get("$stuffPref-detail-data", [CNSStuffingController::class, "detailStuffingData"]);
        Route::get("$stuffPref-detail-note-info", [CNSStuffingController::class, "detailNoteInfo"]);
        Route::get("$stuffPref-detail-note", [CNSStuffingController::class, "detailNote"]);
    });
    Route::group(['middleware' => 'can:cns.stuffing.edit'], function () use ($stuffPref) {
        Route::post("$stuffPref-detail-save", [CNSStuffingController::class, "saveDetailStuffing"]);
        Route::post("$stuffPref-detail-checklist", [CNSStuffingController::class, "saveDetailChecklist"]);
        Route::post("$stuffPref-detail-booking-confirmation", [CNSStuffingController::class, "saveDetailBookingConfirmation"]);
    });
    Route::group(['middleware' => 'can:cns.stuffing.delete'], function () use ($stuffPref) {
        Route::post("$stuffPref-detail-delete", [CNSStuffingController::class, "deleteDetailStuffing"]);
        Route::post("$stuffPref-detail-photo-delete", [CNSStuffingController::class, "deleteDetailPhoto"]);
    });

    $stuffMonitoringPref = "cns-export-stuffing-monitoring";
    Route::get("$stuffMonitoringPref", function () {
        return redirect()->to('cns-stuffing?tab=monitoring');
    })->middleware('can:cns.stuffing.view');
    Route::group(['middleware' => 'can:cns.stuffing.view'], function () use ($stuffMonitoringPref) {
        Route::get("xml-$stuffMonitoringPref", [CNSStuffingController::class, 'indexStuffingMonitoringXml']);
        Route::get("$stuffMonitoringPref-detail", [CNSStuffingMonitoringController::class, 'detailStuffingMonitoring']);
        Route::get("$stuffMonitoringPref-note", [CNSStuffingMonitoringController::class, 'showWeighbridgeNote']);
        Route::get("$stuffMonitoringPref-note-info", [CNSStuffingMonitoringController::class, 'weighbridgeNoteInfo']);
    });
    Route::group(['middleware' => 'can:cns.stuffing.edit'], function () use ($stuffMonitoringPref) {
        Route::post("$stuffMonitoringPref-save", [CNSStuffingMonitoringController::class, 'saveStuffingMonitoring']);
    });
    Route::group(['middleware' => 'can:cns.stuffing.delete'], function () use ($stuffMonitoringPref) {
        Route::post("$stuffMonitoringPref-delete", [CNSStuffingMonitoringController::class, 'deleteStuffingMonitoring']);
    });

    $masterCompanyPref = "cns-master-company";
    Route::get("$masterCompanyPref", [MasterCompanyController::class, "indexMasterCompany"]);
    Route::get("$masterCompanyPref-supplier", [MasterCompanyController::class, "getSupplierCompany"]);
    Route::get("$masterCompanyPref-buyer", [MasterCompanyController::class, "getBuyerCompany"]);
    Route::get("xml-$masterCompanyPref", [MasterCompanyController::class, "indexMasterCompanyXml"]);
    Route::get("$masterCompanyPref-new", [MasterCompanyController::class, "newMasterCompany"]);
    Route::post("$masterCompanyPref-new-submit", [MasterCompanyController::class, "newMasterCompanySubmit"]);
    Route::get("$masterCompanyPref-detail", [MasterCompanyController::class, "detailMasterCompany"]);
    Route::post("$masterCompanyPref-detail-submit", [MasterCompanyController::class, "detailMasterCompanySubmit"]);
    Route::get("$masterCompanyPref-import-template", [MasterCompanyController::class, "downloadImportTemplate"])->middleware('can:cns.master_company.edit');
    Route::post("$masterCompanyPref-import", [MasterCompanyController::class, "importMasterCompany"])->middleware('can:cns.master_company.edit');

    $masterSupplierPref = "cns-master-supplier";
    Route::get("$masterSupplierPref", [MasterSupplierController::class, "indexMasterSupplier"]);
    Route::get("xml-$masterSupplierPref", [MasterSupplierController::class, "indexMasterSupplierXml"]);
    Route::get("$masterSupplierPref-new", [MasterSupplierController::class, "newMasterSupplier"]);
    Route::post("$masterSupplierPref-new-submit", [MasterSupplierController::class, "newMasterSupplierSubmit"]);
    Route::get("$masterSupplierPref-detail", [MasterSupplierController::class, "detailMasterSupplier"]);
    Route::post("$masterSupplierPref-detail-submit", [MasterSupplierController::class, "detailMasterSupplierSubmit"]);

    $masterConsigneePref = "cns-master-consignee";
    Route::get("$masterConsigneePref", [MasterConsigneeController::class, "indexMasterConsignee"]);
    Route::get("xml-$masterConsigneePref", [MasterConsigneeController::class, "indexMasterConsigneeXml"]);
    Route::get("$masterConsigneePref-new", [MasterConsigneeController::class, "newMasterConsignee"]);
    Route::post("$masterConsigneePref-new-submit", [MasterConsigneeController::class, "newMasterConsigneeSubmit"]);
    Route::get("$masterConsigneePref-detail", [MasterConsigneeController::class, "detailMasterConsignee"]);
    Route::post("$masterConsigneePref-detail-submit", [MasterConsigneeController::class, "detailMasterConsigneeSubmit"]);

    Route::get("cns-master-warehouses", [MasterDataController::class, 'getCnsMasterWarehouses'])->name('cns-master-warehouses');

    $masterTankPref = "cns-master-tank";
    Route::get("$masterTankPref", [MasterTankController::class, 'index'])->name($masterTankPref . '.index');
    Route::get("xml-$masterTankPref", [MasterTankController::class, 'xmlData'])->name($masterTankPref . '.xml');
    Route::get("$masterTankPref-new", [MasterTankController::class, 'newTank'])->name($masterTankPref . '.new');
    Route::get("$masterTankPref-detail", [MasterTankController::class, 'detailTank'])->name($masterTankPref . '.detail');
    Route::post("$masterTankPref-store", [MasterTankController::class, 'store'])->name($masterTankPref . '.store');
    Route::get("$masterTankPref-show/{id}", [MasterTankController::class, 'show'])->name($masterTankPref . '.show');
    Route::post("$masterTankPref-update/{id}", [MasterTankController::class, 'update'])->name($masterTankPref . '.update');
    Route::post("$masterTankPref-delete/{id}", [MasterTankController::class, 'destroy'])->name($masterTankPref . '.delete');
    Route::get("$masterTankPref-options", [MasterTankController::class, 'options'])->name($masterTankPref . '.options');
    Route::get("$masterTankPref-balances", [MasterTankController::class, 'tankBalances'])->name($masterTankPref . '.balances');
    Route::get("$masterTankPref-logs/{id}", [MasterTankController::class, 'logs'])->name($masterTankPref . '.logs');

    $masterKemasanPref = "cns-master-kemasan";
    Route::get("$masterKemasanPref", [MasterKemasanController::class, 'index'])->name($masterKemasanPref . '.index');
    Route::get("xml-$masterKemasanPref", [MasterKemasanController::class, 'xmlData'])->name($masterKemasanPref . '.xml');
    Route::post("$masterKemasanPref-store", [MasterKemasanController::class, 'store'])->name($masterKemasanPref . '.store');
    Route::post("$masterKemasanPref-update/{id}", [MasterKemasanController::class, 'update'])->name($masterKemasanPref . '.update');
    Route::post("$masterKemasanPref-delete/{id}", [MasterKemasanController::class, 'destroy'])->name($masterKemasanPref . '.delete');

    // Shipping Instructions
    $siPrefs = ["cns-export-shipping-instruction", "cns-export-shipment-instruction"];
    foreach ($siPrefs as $pref) {
        Route::group(['middleware' => 'can:cns.shipping_instruction.view'], function () use ($pref) {
            Route::get("$pref", [ShippingInstructionController::class, 'indexShippingInstruction']);
            Route::get("xml-$pref", [ShippingInstructionController::class, 'indexShippingInstructionXml']);
            Route::get("$pref-print", [ShippingInstructionController::class, 'printShippingInstruction']);
            Route::get("$pref-detail", [ShippingInstructionController::class, 'detailShippingInstruction']);
            Route::get("$pref-generate-fsi", [ShippingInstructionController::class, 'generateFinalShippingInstruction']);
            Route::post("$pref-new-get-si-no", [ShippingInstructionController::class, 'getSINo']);
            Route::post("$pref-new-get-order", [ShippingInstructionController::class, 'getOrderDetail']);
            Route::post("$pref-detail-get-order", [ShippingInstructionController::class, 'getOrderDetail']);
        });
        Route::group(['middleware' => 'can:cns.shipping_instruction.create'], function () use ($pref) {
            Route::get("$pref-new", [ShippingInstructionController::class, 'newShippingInstruction']);
            Route::post("$pref-new-submit", [ShippingInstructionController::class, 'newShippingInstructionSubmit']);
        });
        Route::group(['middleware' => 'can:cns.shipping_instruction.edit'], function () use ($pref) {
            Route::post("$pref-detail-submit", [ShippingInstructionController::class, 'detailShippingInstructionSubmit']);
        });
        Route::group(['middleware' => 'can:cns.shipping_instruction.delete'], function () use ($pref) {
            Route::post("$pref-delete", [ShippingInstructionController::class, 'deleteShippingInstruction']);
        });
        Route::group(['middleware' => 'can:cns.shipping_instruction.approve'], function () use ($pref) {
            Route::post("$pref-approve", [ShippingInstructionController::class, 'approveShippingInstruction']);
        });
    }

    // Final Shipping Instructions
    $fsiPrefs = ["cns-export-final-shipping-instruction", "cns-export-final-shipment-instruction"];
    foreach ($fsiPrefs as $pref) {
        Route::group(['middleware' => 'can:cns.final_shipping_instruction.view'], function () use ($pref) {
            Route::get("$pref", [FinalShippingInstructionController::class, 'indexFinalShippingInstruction']);
            Route::get("$pref-print", [FinalShippingInstructionController::class, 'printFinalShippingInstruction']);
            Route::get("xml-$pref", [FinalShippingInstructionController::class, 'indexFinalShippingInstructionXml']);
            Route::get("$pref-detail", [FinalShippingInstructionController::class, 'detailFinalShippingInstruction']);
            Route::post("$pref-new-get-si", [FinalShippingInstructionController::class, 'getSI']);
            Route::get("$pref-create-pl", [FinalShippingInstructionController::class, 'generatePackingList']);
            Route::get("$pref-create-ci", [FinalShippingInstructionController::class, 'generateCommercialInvoice']);
        });
        Route::group(['middleware' => 'can:cns.final_shipping_instruction.create'], function () use ($pref) {
            Route::get("$pref-new", [FinalShippingInstructionController::class, 'newFinalShippingInstruction']);
            Route::post("$pref-new-submit", [FinalShippingInstructionController::class, 'newFinalShippingInstructionSubmit']);
        });
        Route::group(['middleware' => 'can:cns.final_shipping_instruction.edit'], function () use ($pref) {
            Route::post("$pref-detail-submit", [FinalShippingInstructionController::class, 'detailFinalShippingInstructionSubmit']);
        });
        Route::group(['middleware' => 'can:cns.final_shipping_instruction.approve'], function () use ($pref) {
            Route::post("$pref-approve", [FinalShippingInstructionController::class, 'approveFinalShippingInstruction']);
        });
    }

    $packingListPref = "cns-export-packing-list";
    Route::get("$packingListPref", [CNSPackingListController::class, 'indexPackingList']);
    Route::get("xml-$packingListPref", [CNSPackingListController::class, 'indexPackingListXml']);
    Route::get("$packingListPref-print", [CNSPackingListController::class, 'printPackingList']);
    Route::get("$packingListPref-new", [CNSPackingListController::class, 'newPackingList']);
    Route::post("$packingListPref-new-get-si", [CNSPackingListController::class, 'getSI']);
    Route::post("$packingListPref-new-submit", [CNSPackingListController::class, 'newPackingListSubmit']);
    Route::get("$packingListPref-detail", [CNSPackingListController::class, 'detailPackingList']);
    Route::post("$packingListPref-detail-submit", [CNSPackingListController::class, 'detailPackingListSubmit']);
    Route::post("$packingListPref-approve", [CNSPackingListController::class, 'approvePackingList']);
    Route::post("$packingListPref-get-bc", [CNSPackingListController::class, 'getStuffingByBc'])->middleware('can:cns.packing_list.create');
    Route::get("$packingListPref-final-new", [CNSPackingListController::class, 'newFinalPackingList'])->middleware('can:cns.packing_list.create');



    $commercialInvoicePref = "cns-export-commercial-invoice";
    Route::get("$commercialInvoicePref", [CNSCommercialInvoiceController::class, 'indexCommercialInvoice']);
    Route::get("xml-$commercialInvoicePref", [CNSCommercialInvoiceController::class, 'indexCommercialInvoiceXml']);
    Route::get("$commercialInvoicePref-print", [CNSCommercialInvoiceController::class, 'printCommercialInvoice']);
    Route::get("$commercialInvoicePref-print-buyer", [CNSCommercialInvoiceController::class, 'printBuyerCommercialInvoice']);
    Route::get("$commercialInvoicePref-new", [CNSCommercialInvoiceController::class, 'newCommercialInvoice']);
    Route::post("$commercialInvoicePref-get-si", [CNSCommercialInvoiceController::class, 'getSIDetail']);
    Route::post("$commercialInvoicePref-new-submit", [CNSCommercialInvoiceController::class, 'newCommercialInvoiceSubmit']);
    Route::get("$commercialInvoicePref-detail", [CNSCommercialInvoiceController::class, 'detailCommercialInvoice']);
    Route::post("$commercialInvoicePref-detail-submit", [CNSCommercialInvoiceController::class, 'detailCommercialInvoiceSubmit']);

    $wbtPref = "cns-export-weight-bridge-ticket";
    Route::get("$wbtPref", [CNSWeightBridgeTicketController::class, 'indexWeightBridgeTicket']);
    Route::get("xml-$wbtPref", [CNSWeightBridgeTicketController::class, 'indexWeightBridgeTicketXml']);
    Route::get("$wbtPref-new", [CNSWeightBridgeTicketController::class, 'newWeightBridgeTicket']);
    Route::get("$wbtPref-print", [CNSWeightBridgeTicketController::class, 'printWeightBridgeTicket']);
    Route::post("$wbtPref-new-get-order", [CNSWeightBridgeTicketController::class, 'getSIDetail']);
    Route::post("$wbtPref-new-submit", [CNSWeightBridgeTicketController::class, 'newWeightBridgeTicketSubmit']);
    Route::get("$wbtPref-detail", [CNSWeightBridgeTicketController::class, 'detailWeightBridgeTicket']);
    Route::post("$wbtPref-detail-submit", [CNSWeightBridgeTicketController::class, 'detailWeightBridgeTicketSubmit']);

    $cooPref = "cns-export-certificate-origin";
    Route::get("$cooPref", [CNSCertificateOfOriginController::class, 'indexCertificateOfOrigin']);
    Route::get("xml-$cooPref", [CNSCertificateOfOriginController::class, 'indexCertificateOfOriginXml']);
    Route::get("$cooPref-print", [CNSCertificateOfOriginController::class, 'printCertificateOfOrigin']);
    Route::get("$cooPref-new", [CNSCertificateOfOriginController::class, 'newCertificateOfOrigin']);
    Route::post("$cooPref-new-get-wbt", [CNSCertificateOfOriginController::class, 'getCertificateOfOriginWBT']);
    Route::post("$cooPref-new-submit", [CNSCertificateOfOriginController::class, 'newCertificateOfOriginSubmit']);
    Route::get("$cooPref-detail", [CNSCertificateOfOriginController::class, 'detailCertificateOfOrigin']);
    Route::post("$cooPref-detail-submit", [CNSCertificateOfOriginController::class, 'detailCertificateOfOriginSubmit']);

    $sdPref = "cns-export-sustainability-declaration";
    Route::get("$sdPref", [CNSSustainabilityDeclarationController::class, 'indexSustainabilityDeclaration']);
    Route::get("xml-$sdPref", [CNSSustainabilityDeclarationController::class, 'indexSustainabilityDeclarationXml']);
    Route::get("$sdPref-print", [CNSSustainabilityDeclarationController::class, 'printSustainabilityDeclaration']);
    Route::get("$sdPref-new", [CNSSustainabilityDeclarationController::class, 'newSustainabilityDeclaration']);
    Route::post("$sdPref-new-submit", [CNSSustainabilityDeclarationController::class, 'newSustainabilityDeclarationSubmit']);
    Route::get("$sdPref-detail", [CNSSustainabilityDeclarationController::class, 'detailSustainabilityDeclaration']);
    Route::post("$sdPref-detail-submit", [CNSSustainabilityDeclarationController::class, 'detailSustainabilityDeclarationSubmit']);

    $dnPref = "cns-export-delivery-note";
    Route::get("$dnPref", [CNSDeliveryNoteController::class, 'indexDeliveryNote']);
    Route::get("xml-$dnPref", [CNSDeliveryNoteController::class, 'indexDeliveryNoteXml']);
    Route::get("$dnPref-print", [CNSDeliveryNoteController::class, 'printDeliveryNote']);
    Route::get("$dnPref-new", [CNSDeliveryNoteController::class, 'newDeliveryNote']);
    Route::post("$dnPref-new-submit", [CNSDeliveryNoteController::class, 'newDeliveryNoteSubmit']);
    Route::get("$dnPref-detail", [CNSDeliveryNoteController::class, 'detailDeliveryNote']);
    Route::post("$dnPref-detail-submit", [CNSDeliveryNoteController::class, 'detailDeliveryNoteSubmit']);
    Route::post("$dnPref-approve", [CNSDeliveryNoteController::class, 'approveDeliveryNote'])->middleware('can:cns.delivery_note.approve');

    $cnsInventoryPref = "cns-inventory-tracking";
    Route::get("$cnsInventoryPref-index", [UCOLogisticController::class, 'trackExportedStockIndex'])->name($cnsInventoryPref . '.index');
    Route::get("$cnsInventoryPref-create", [UCOLogisticController::class, 'trackExportedStockCreatePage'])->name($cnsInventoryPref . '.create');
    Route::get("$cnsInventoryPref-data", [UCOLogisticController::class, 'trackStoragePelindoData'])->name($cnsInventoryPref . '.data');
    Route::get("$cnsInventoryPref-data-json", [UCOLogisticController::class, 'trackExportedStockDataJSON'])->name($cnsInventoryPref . '.data-json');
    Route::get("$cnsInventoryPref-filter-options", [UCOLogisticController::class, 'getInventoryFilterOptions'])->name($cnsInventoryPref . '.filter-options');
    Route::get("$cnsInventoryPref-movements", [UCOLogisticController::class, 'getInboundMovementOptions'])->name($cnsInventoryPref . '.movements');
    Route::get("$cnsInventoryPref-movement-detail", [UCOLogisticController::class, 'getInboundMovementDetail'])->name($cnsInventoryPref . '.movement-detail');
    Route::post("$cnsInventoryPref-submit", [UCOLogisticController::class, 'submitStoragePelindo'])->name($cnsInventoryPref . '.submit');
    Route::post("$cnsInventoryPref-submit-edit", [UCOLogisticController::class, 'updateExportedStock'])->name($cnsInventoryPref . '.submit-edit');
    Route::delete("$cnsInventoryPref-delete", [UCOLogisticController::class, 'deleteExportedStock'])->name($cnsInventoryPref . '.delete');
    Route::get("xml-cns-upcoming-inbound", [UpcomingInboundController::class, 'xmlData'])->name('cns-upcoming-inbound.xml');

    $cnsFlexiPref = "cns-inventory-flexibag";
    Route::group(['middleware' => 'can:cns.inventory_non_uco.view'], function () use ($cnsFlexiPref) {
        Route::get("$cnsFlexiPref", [CNSFlexibagInventoryController::class, 'index'])->name($cnsFlexiPref . '.index');
        Route::get("xml-$cnsFlexiPref", [CNSFlexibagInventoryController::class, 'xmlData'])->name($cnsFlexiPref . '.xml');
        Route::get("$cnsFlexiPref-balance", [CNSFlexibagInventoryController::class, 'balanceJson'])->name($cnsFlexiPref . '.balance');
    });

    $cnsNonUcoPref = "cns-inventory-non-uco";
    Route::group(['middleware' => 'can:cns.inventory_non_uco.view'], function () use ($cnsNonUcoPref) {
        Route::get("$cnsNonUcoPref", [NonUcoInventoryController::class, 'index'])->name($cnsNonUcoPref . '.index');
        Route::get("xml-$cnsNonUcoPref", [NonUcoInventoryController::class, 'xmlData'])->name($cnsNonUcoPref . '.xml');
        Route::get("$cnsNonUcoPref-balance", [NonUcoInventoryController::class, 'balanceJson'])->name($cnsNonUcoPref . '.balance');
    });
    Route::group(['middleware' => 'can:cns.inventory_non_uco.create'], function () use ($cnsNonUcoPref) {
        Route::post("$cnsNonUcoPref-manual-mutation", [NonUcoInventoryController::class, 'manualMutation'])->name($cnsNonUcoPref . '.manual-mutation');
    });

    $cnsKemasanPref = "cns-inventory-kemasan";
    Route::group(['middleware' => 'can:cns.inventory_kemasan.view'], function () use ($cnsKemasanPref) {
        Route::get("$cnsKemasanPref", [KemasanInventoryController::class, 'index'])->name($cnsKemasanPref . '.index');
        Route::get("xml-$cnsKemasanPref", [KemasanInventoryController::class, 'xmlData'])->name($cnsKemasanPref . '.xml');
        Route::get("$cnsKemasanPref-balance", [KemasanInventoryController::class, 'balanceJson'])->name($cnsKemasanPref . '.balance');
    });
    Route::group(['middleware' => 'can:cns.inventory_kemasan.edit'], function () use ($cnsKemasanPref) {
        Route::post("$cnsKemasanPref-manual-mutation", [KemasanInventoryController::class, 'manualMutation'])->name($cnsKemasanPref . '.manual-mutation');
        Route::post("$cnsKemasanPref-site-limits", [KemasanInventoryController::class, 'saveSiteLimits'])->name($cnsKemasanPref . '.site-limits');
    });

    $tankDrainingPref = "cns-tank-draining";
    Route::group(['middleware' => 'can:cns.tank_draining.view'], function () use ($tankDrainingPref) {
        Route::get("$tankDrainingPref", [TankDrainingController::class, 'index'])->name($tankDrainingPref . '.index');
        Route::get("xml-$tankDrainingPref", [TankDrainingController::class, 'xmlData'])->name($tankDrainingPref . '.xml');
        Route::get("$tankDrainingPref-sludge-stock", [TankDrainingController::class, 'sludgeStockJson'])->name($tankDrainingPref . '.sludge-stock');
        Route::get("xml-$tankDrainingPref-sludge", [TankDrainingController::class, 'sludgeStockXml'])->name($tankDrainingPref . '.sludge-xml');
        Route::get("$tankDrainingPref-detail", [TankDrainingController::class, 'detailDraining'])->name($tankDrainingPref . '.detail');
        Route::get("$tankDrainingPref-generate-code", [TankDrainingController::class, 'generateCode'])->name($tankDrainingPref . '.generate-code');
        Route::get("$tankDrainingPref-tank-balance/{id}", [TankDrainingController::class, 'getTankBalance'])->name($tankDrainingPref . '.tank-balance');
        Route::get("$tankDrainingPref-bast/{id}", [TankDrainingController::class, 'bastDocument'])->name($tankDrainingPref . '.bast');
    });
    Route::group(['middleware' => 'can:cns.tank_draining.create'], function () use ($tankDrainingPref) {
        Route::get("$tankDrainingPref-new", [TankDrainingController::class, 'newDraining'])->name($tankDrainingPref . '.new');
        Route::post("$tankDrainingPref-store", [TankDrainingController::class, 'store'])->name($tankDrainingPref . '.store');
        Route::post("$tankDrainingPref-sludge-moving", [TankDrainingController::class, 'storeSludgeMovement'])->name($tankDrainingPref . '.sludge-moving');
    });
    Route::group(['middleware' => 'can:cns.tank_draining.edit'], function () use ($tankDrainingPref) {
        Route::post("$tankDrainingPref-update/{id}", [TankDrainingController::class, 'update'])->name($tankDrainingPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.tank_draining.delete'], function () use ($tankDrainingPref) {
        Route::post("$tankDrainingPref-delete/{id}", [TankDrainingController::class, 'destroy'])->name($tankDrainingPref . '.delete');
    });

    $inboundAdjustmentPref = "cns-inbound-adjustment";
    Route::group(['middleware' => 'can:cns.inbound_adjustment.view'], function () use ($inboundAdjustmentPref) {
        Route::get("$inboundAdjustmentPref", [InboundAdjustmentController::class, 'index'])->name($inboundAdjustmentPref . '.index');
        Route::get("xml-$inboundAdjustmentPref", [InboundAdjustmentController::class, 'xmlData'])->name($inboundAdjustmentPref . '.xml');
        Route::get("$inboundAdjustmentPref-detail", [InboundAdjustmentController::class, 'detailAdjustment'])->name($inboundAdjustmentPref . '.detail');
        Route::get("$inboundAdjustmentPref-generate-code", [InboundAdjustmentController::class, 'generateCode'])->name($inboundAdjustmentPref . '.generate-code');
        Route::get("$inboundAdjustmentPref-active/{kode}", [InboundAdjustmentController::class, 'getActiveAdjustmentByMovement'])->name($inboundAdjustmentPref . '.active-by-movement');
        Route::get("$inboundAdjustmentPref-document/{id}", [InboundAdjustmentController::class, 'document'])->name($inboundAdjustmentPref . '.document');
    });
    Route::group(['middleware' => 'can:cns.inbound_adjustment.create'], function () use ($inboundAdjustmentPref) {
        Route::get("$inboundAdjustmentPref-new", [InboundAdjustmentController::class, 'newAdjustment'])->name($inboundAdjustmentPref . '.new');
        Route::post("$inboundAdjustmentPref-store", [InboundAdjustmentController::class, 'store'])->name($inboundAdjustmentPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.inbound_adjustment.edit'], function () use ($inboundAdjustmentPref) {
        Route::post("$inboundAdjustmentPref-update/{id}", [InboundAdjustmentController::class, 'update'])->name($inboundAdjustmentPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.inbound_adjustment.delete'], function () use ($inboundAdjustmentPref) {
        Route::post("$inboundAdjustmentPref-delete/{id}", [InboundAdjustmentController::class, 'destroy'])->name($inboundAdjustmentPref . '.delete');
    });
    Route::group(['middleware' => 'can:cns.inbound_adjustment.approve'], function () use ($inboundAdjustmentPref) {
        Route::post("$inboundAdjustmentPref-approve/{id}", [InboundAdjustmentController::class, 'approve'])->name($inboundAdjustmentPref . '.approve');
        Route::post("$inboundAdjustmentPref-reject/{id}", [InboundAdjustmentController::class, 'reject'])->name($inboundAdjustmentPref . '.reject');
    });

    // Drain Adjustment
    $drainAdjustmentPref = "cns-drain-adjustment";
    Route::group(['middleware' => 'can:cns.drain_adjustment.view'], function () use ($drainAdjustmentPref) {
        Route::get("$drainAdjustmentPref", [DrainAdjustmentController::class, 'index'])->name($drainAdjustmentPref . '.index');
        Route::get("xml-$drainAdjustmentPref", [DrainAdjustmentController::class, 'xmlData'])->name($drainAdjustmentPref . '.xml');
        Route::get("$drainAdjustmentPref-detail", [DrainAdjustmentController::class, 'detailAdjustment'])->name($drainAdjustmentPref . '.detail');
        Route::get("$drainAdjustmentPref-generate-code", [DrainAdjustmentController::class, 'generateCode'])->name($drainAdjustmentPref . '.generate-code');
        Route::get("$drainAdjustmentPref-document/{id}", [DrainAdjustmentController::class, 'document'])->name($drainAdjustmentPref . '.document');
    });
    Route::group(['middleware' => 'can:cns.drain_adjustment.create'], function () use ($drainAdjustmentPref) {
        Route::get("$drainAdjustmentPref-new", [DrainAdjustmentController::class, 'newAdjustment'])->name($drainAdjustmentPref . '.new');
        Route::post("$drainAdjustmentPref-store", [DrainAdjustmentController::class, 'store'])->name($drainAdjustmentPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.drain_adjustment.edit'], function () use ($drainAdjustmentPref) {
        Route::post("$drainAdjustmentPref-update/{id}", [DrainAdjustmentController::class, 'update'])->name($drainAdjustmentPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.drain_adjustment.delete'], function () use ($drainAdjustmentPref) {
        Route::post("$drainAdjustmentPref-delete/{id}", [DrainAdjustmentController::class, 'destroy'])->name($drainAdjustmentPref . '.delete');
    });
    Route::group(['middleware' => 'can:cns.drain_adjustment.approve'], function () use ($drainAdjustmentPref) {
        Route::post("$drainAdjustmentPref-approve/{id}", [DrainAdjustmentController::class, 'approve'])->name($drainAdjustmentPref . '.approve');
        Route::post("$drainAdjustmentPref-reject/{id}", [DrainAdjustmentController::class, 'reject'])->name($drainAdjustmentPref . '.reject');
    });

    // Quality Control

    $cnsQualityPref = "cns-quality";
    Route::get("$cnsQualityPref-external-index", [QualityController::class, 'externalIndexPage'])->name($cnsQualityPref . '.external-index');
    Route::get("$cnsQualityPref-internal-index", [QualityController::class, 'internalIndexPage'])->name($cnsQualityPref . '.internal-index');
    Route::get("$cnsQualityPref-index", [QualityController::class, 'qualityControlIndexPage'])->name($cnsQualityPref . '.index');
    Route::get("$cnsQualityPref-create", [QualityController::class, 'insertQualityControlPage'])->name($cnsQualityPref . '.create');
    Route::get("$cnsQualityPref-data", [QualityController::class, 'getQualityControlData'])->name($cnsQualityPref . '.data');
    Route::post("$cnsQualityPref-submit", [QualityController::class, 'insertQualityControl'])->name($cnsQualityPref . '.submit');
    Route::post("$cnsQualityPref-submit-edit", [QualityController::class, 'editQualityControl'])->name($cnsQualityPref . '.submit-edit');
    Route::delete("$cnsQualityPref-delete", [QualityController::class, 'deleteQualityControl'])->name($cnsQualityPref . '.delete');
    Route::get("$cnsQualityPref-print", [QualityController::class, 'printQualityControl']);
    Route::get("$cnsQualityPref-bookings", [QualityController::class, 'bookings'])->name($cnsQualityPref . '.bookings');
    Route::get("$cnsQualityPref-monthly-stats", [QualityController::class, 'getMonthlyStats'])->name($cnsQualityPref . '.monthly-stats');

    $salesOrderCNSPref = "cns-sales-order";
    Route::get("$salesOrderCNSPref", [CNSSalesOrderController::class, 'indexSalesOrder']);
    Route::get("xml-$salesOrderCNSPref", [CNSSalesOrderController::class, 'indexSalesOrderXml']);
    Route::get("$salesOrderCNSPref-new", [CNSSalesOrderController::class, 'newSalesOrder']);
    Route::post("$salesOrderCNSPref-new-submit", [CNSSalesOrderController::class, 'newSalesOrderSubmit']);
    Route::get("$salesOrderCNSPref-detail", [CNSSalesOrderController::class, 'detailSalesOrder']);
    Route::post("$salesOrderCNSPref-detail-submit", [CNSSalesOrderController::class, 'detailSalesOrderSubmit']);
    Route::get("$salesOrderCNSPref-print", [CNSSalesOrderController::class, 'printSalesOrder']);
    Route::get("$salesOrderCNSPref-surat-jalan-print", [CNSSalesOrderController::class, 'printSuratJalan'])->middleware('can:cns.sales_order.view');
    Route::group(['middleware' => 'can:cns.sales_order.approve_gudang'], function () use ($salesOrderCNSPref) {
        Route::post("$salesOrderCNSPref-approve-gudang/{id}", [CNSSalesOrderController::class, 'approveGudang']);
    });
    Route::group(['middleware' => 'can:cns.sales_order.approve_buyer'], function () use ($salesOrderCNSPref) {
        Route::post("$salesOrderCNSPref-approve-buyer/{id}", [CNSSalesOrderController::class, 'approveBuyer']);
    });
    Route::group(['middleware' => 'can:cns.sales_order.approve_manager'], function () use ($salesOrderCNSPref) {
        Route::post("$salesOrderCNSPref-approve/{id}", [CNSSalesOrderController::class, 'approveSalesOrder']);
    });

    $procPref = "cns-procurement";

    $prPref = "$procPref-purchase-request";
    Route::get("$prPref", [CNSPurchaseRequestController::class, 'indexPurchaseRequest']);
    Route::get("xml-$prPref", [CNSPurchaseRequestController::class, 'indexPurchaseRequestXml']);
    Route::get("$prPref-print", [CNSPurchaseRequestController::class, 'printPurchaseRequest']);
    Route::get("$prPref-new", [CNSPurchaseRequestController::class, 'newPurchaseRequest']);
    Route::get("$prPref-news", [CNSPurchaseRequestController::class, 'newsPurchaseRequest']);
    Route::post("$prPref-new-submit", [CNSPurchaseRequestController::class, 'newPurchaseRequestSubmit']);
    Route::post("$prPref-new-update", [CNSPurchaseRequestController::class, 'newPurchaseRequestUpdate']);
    Route::get("$prPref-detail", [CNSPurchaseRequestController::class, 'detailPurchaseRequest']);
    Route::get("xml-$prPref-detail", [CNSPurchaseRequestController::class, 'detailPurchaseRequestXml']);
    Route::post("$prPref-detail-approve", [CNSPurchaseRequestController::class, 'detailPurchaseRequestApprove']);
    Route::post("$prPref-detail-reject", [CNSPurchaseRequestController::class, 'detailPurchaseRequestReject']);

    Route::get("$prPref-outstanding", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequest']);
    Route::get("xml-$prPref-outstanding", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequestXml']);
    Route::get("$prPref-outstanding-detail", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequestDetail']);
    Route::get("xml-$prPref-outstanding-detail", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequestDetailXml']);
    Route::post("$prPref-outstanding-detail-submit", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequestDetailSubmit']);
    Route::post("$prPref-outstanding-detail-update", [CNSPurchaseRequestController::class, 'outstandingPurchaseRequestDetailUpdate']);

    $poPref = "$procPref-purchase-order";
    Route::get("$poPref", [CNSPurchaseOrderController::class, 'indexPurchaseOrder']);
    Route::get("xml-$poPref", [CNSPurchaseOrderController::class, 'indexPurchaseOrderXml']);
    Route::get("$poPref-detail", [CNSPurchaseOrderController::class, 'detailPurchaseOrder']);
    Route::get("xml-$poPref-detail", [CNSPurchaseOrderController::class, 'detailPurchaseOrderXml']);
    Route::get("$poPref-print", [CNSPurchaseOrderController::class, 'printPurchaseOrder']);

    $grPref = "$procPref-goods-receipt";
    Route::get("$grPref", [GoodsReceiptController::class, 'index'])->name($grPref . '.index');
    Route::get("xml-$grPref", [GoodsReceiptController::class, 'xmlData'])->name($grPref . '.xml');
    Route::get("$grPref-create", [GoodsReceiptController::class, 'create'])->name($grPref . '.create');
    Route::post("$grPref-store", [GoodsReceiptController::class, 'store'])->name($grPref . '.store');
    Route::get("$grPref-po-items", [GoodsReceiptController::class, 'poItems'])->name($grPref . '.po-items');
    Route::get("$grPref-detail/{id}", [GoodsReceiptController::class, 'detail'])->name($grPref . '.detail');
    Route::post("$grPref-approve/{id}", [GoodsReceiptController::class, 'approve'])->name($grPref . '.approve');
    Route::post("$grPref-void/{id}", [GoodsReceiptController::class, 'void'])->name($grPref . '.void');
    Route::get("$grPref-print/{id}", [GoodsReceiptController::class, 'print'])->name($grPref . '.print');

    $buyerContractPref = "$procPref-buyer-contract";
    Route::get("$buyerContractPref", [BuyerContractController::class, 'indexBuyerContract']);
    Route::get("xml-$buyerContractPref", [BuyerContractController::class, 'indexBuyerContractXml']);
    Route::get("$buyerContractPref-new", [BuyerContractController::class, 'newBuyerContract']);
    Route::post("$buyerContractPref-new-submit", [BuyerContractController::class, 'newBuyerContractSubmit']);
    Route::get("$buyerContractPref-detail", [BuyerContractController::class, 'detailBuyerContract']);
    Route::post("$buyerContractPref-detail-submit", [BuyerContractController::class, 'detailBuyerContractSubmit']);
    Route::get("$buyerContractPref-file", [BuyerContractController::class, 'contractFile'])->name('cns-procurement-buyer-contract.file');
    Route::get("$buyerContractPref-booking-file", [BuyerContractController::class, 'bookingFile'])->name('cns-procurement-buyer-contract.booking-file');
    Route::post("$buyerContractPref-booking-submit", [BuyerContractController::class, 'addBooking']);
    Route::post("$buyerContractPref-booking-delete", [BuyerContractController::class, 'deleteBooking']);
    Route::get("$buyerContractPref-buyers", [BuyerContractController::class, 'buyers']);

    $nonUcoSupplierPref = "$procPref-non-uco-supplier";
    Route::get("$nonUcoSupplierPref-vendors", [NonUcoSupplierController::class, 'vendors']);
    Route::post("$nonUcoSupplierPref-new-submit", [NonUcoSupplierController::class, 'newNonUcoSupplierSubmit']);
    Route::get("$nonUcoSupplierPref-detail", [NonUcoSupplierController::class, 'detailNonUcoSupplier']);
    Route::post("$nonUcoSupplierPref-detail-submit", [NonUcoSupplierController::class, 'detailNonUcoSupplierSubmit']);

    $exportAnnexPref = "cns-export-annex";
    Route::get("$exportAnnexPref-index", [CNSAnnexVIIController::class, 'indexAnnex']);
    Route::get("xml-$exportAnnexPref", [CNSAnnexVIIController::class, 'indexAnnexXml']);
    Route::get("$exportAnnexPref-new", [CNSAnnexVIIController::class, 'newAnnex']);
    Route::post("$exportAnnexPref-new-submit", [CNSAnnexVIIController::class, 'store']);
    Route::get("$exportAnnexPref-data", [CNSAnnexVIIController::class, 'getAnnexData']);
    Route::post("$exportAnnexPref-get-si", [CNSAnnexVIIController::class, 'getSI']);
    Route::get("$exportAnnexPref-print", [CNSAnnexVIIController::class, 'printAnnex']);
    Route::get("$exportAnnexPref-print-sample", [CNSAnnexVIIController::class, 'printAnnexSample']);

    $isccTraceabilityPref = "cns-iscc-traceability";
    Route::get("$isccTraceabilityPref-index", [ISCCTraceabilityController::class, 'index'])->name($isccTraceabilityPref . '.index');
    Route::get("$isccTraceabilityPref-utama", [ISCCTraceabilityController::class, 'utama'])->name($isccTraceabilityPref . '.utama');
    Route::get("$isccTraceabilityPref-utama-detail", [ISCCTraceabilityController::class, 'utamaDetail'])->name($isccTraceabilityPref . '.utama-detail');
    Route::get("$isccTraceabilityPref-fragment-data", [ISCCTraceabilityController::class, 'fragmentData'])->name($isccTraceabilityPref . '.fragment-data');
    Route::get("$isccTraceabilityPref-delivery-data", [ISCCTraceabilityController::class, 'deliveryData'])->name($isccTraceabilityPref . '.delivery-data');
    Route::get("$isccTraceabilityPref-delivery-fragment-data", [ISCCTraceabilityController::class, 'deliveryFragmentData'])->name($isccTraceabilityPref . '.delivery-fragment-data');
    Route::get("$isccTraceabilityPref-fragment-export", [ISCCTraceabilityController::class, 'exportFragments'])->name($isccTraceabilityPref . '.fragment-export');
    Route::get("$isccTraceabilityPref-edit/{fragmentId}", [ISCCTraceabilityController::class, 'edit'])->name($isccTraceabilityPref . '.edit');
    Route::post("$isccTraceabilityPref-update", [ISCCTraceabilityController::class, 'update'])->name($isccTraceabilityPref . '.update');
    Route::post("$isccTraceabilityPref-photo-upload", [ISCCTraceabilityController::class, 'uploadPhoto'])->name($isccTraceabilityPref . '.photo-upload');
    Route::post("$isccTraceabilityPref-photo-delete", [ISCCTraceabilityController::class, 'deletePhoto'])->name($isccTraceabilityPref . '.photo-delete');
    Route::post("$isccTraceabilityPref-mark-audited", [ISCCTraceabilityController::class, 'markAudited'])->name($isccTraceabilityPref . '.mark-audited');
    Route::get("$isccTraceabilityPref-print/{fragmentId}", [ISCCTraceabilityController::class, 'printDoc'])->name($isccTraceabilityPref . '.print');

    // Offering Letter
    $offeringLetterPref = "cns-offering-letter";
    Route::group(['middleware' => 'can:cns.offering_letter.view'], function () use ($offeringLetterPref) {
        Route::get("$offeringLetterPref", [OfferingLetterController::class, 'index'])->name($offeringLetterPref . '.index');
        Route::get("xml-$offeringLetterPref", [OfferingLetterController::class, 'xmlData'])->name($offeringLetterPref . '.xml');
        Route::get("$offeringLetterPref-next-number", [OfferingLetterController::class, 'nextNumber'])->name($offeringLetterPref . '.next-number');
        Route::get("$offeringLetterPref-detail/{id}", [OfferingLetterController::class, 'detail'])->name($offeringLetterPref . '.detail');
        Route::get("$offeringLetterPref-print", [OfferingLetterController::class, 'print'])->name($offeringLetterPref . '.print-task');
        Route::get("$offeringLetterPref-print/{id}", [OfferingLetterController::class, 'print'])->name($offeringLetterPref . '.print');
    });
    Route::group(['middleware' => 'can:cns.offering_letter.create'], function () use ($offeringLetterPref) {
        Route::get("$offeringLetterPref-create", [OfferingLetterController::class, 'create'])->name($offeringLetterPref . '.create');
        Route::post("$offeringLetterPref-store", [OfferingLetterController::class, 'store'])->name($offeringLetterPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.offering_letter.edit'], function () use ($offeringLetterPref) {
        Route::post("$offeringLetterPref-update/{id}", [OfferingLetterController::class, 'update'])->name($offeringLetterPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.offering_letter.approve'], function () use ($offeringLetterPref) {
        Route::post("$offeringLetterPref-approve/{id}", [OfferingLetterController::class, 'approve'])->name($offeringLetterPref . '.approve');
    });

    // KYC
    $kycPref = "cns-customer-compliance-kyc";
    Route::group(['middleware' => 'can:cns.customer_compliance_kyc.view'], function () use ($kycPref) {
        Route::get("$kycPref", [CustomerKycController::class, 'index'])->name($kycPref . '.index');
        Route::get("xml-$kycPref", [CustomerKycController::class, 'xmlData'])->name($kycPref . '.xml');
        Route::get("$kycPref-detail/{id}", [CustomerKycController::class, 'detail'])->name($kycPref . '.detail');
        Route::get("$kycPref-download/{id}/{type}", [CustomerKycController::class, 'downloadDoc'])->name($kycPref . '.download');
        Route::get("$kycPref-print/{id}", [CustomerKycController::class, 'printPdf'])->name($kycPref . '.print');
    });
    Route::group(['middleware' => 'can:cns.customer_compliance_kyc.create'], function () use ($kycPref) {
        Route::get("$kycPref-create", [CustomerKycController::class, 'create'])->name($kycPref . '.create');
        Route::post("$kycPref-store", [CustomerKycController::class, 'store'])->name($kycPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.customer_compliance_kyc.edit'], function () use ($kycPref) {
        Route::get("$kycPref-edit/{id}", [CustomerKycController::class, 'edit'])->name($kycPref . '.edit');
        Route::post("$kycPref-update/{id}", [CustomerKycController::class, 'update'])->name($kycPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.customer_compliance_kyc.delete'], function () use ($kycPref) {
        Route::post("$kycPref-delete/{id}", [CustomerKycController::class, 'destroy'])->name($kycPref . '.delete');
    });
    Route::group(['middleware' => 'can:cns.customer_compliance_kyc.approve'], function () use ($kycPref) {
        Route::post("$kycPref-approve/{id}", [CustomerKycController::class, 'approve'])->name($kycPref . '.approve');
        Route::post("$kycPref-reject/{id}", [CustomerKycController::class, 'reject'])->name($kycPref . '.reject');
    });

    // CNS Access & User Management
    $cnsUserPref = "cns-user-management";
    Route::group(['middleware' => 'can:cns.user_management.view'], function () use ($cnsUserPref) {
        Route::get("$cnsUserPref", [CnsUserController::class, "index"])->name("$cnsUserPref.index");
        Route::get("$cnsUserPref-data", [CnsUserController::class, "userListData"])->name("$cnsUserPref.data");
    });
    Route::group(['middleware' => 'can:cns.user_management.create'], function () use ($cnsUserPref) {
        Route::post("$cnsUserPref-store", [CnsUserController::class, "createUserSubmit"])->name("$cnsUserPref.store");
    });
    Route::group(['middleware' => 'can:cns.user_management.edit'], function () use ($cnsUserPref) {
        Route::post("$cnsUserPref-update/{id?}", [CnsUserController::class, "updateUser"])->name("$cnsUserPref.update");
    });
    Route::group(['middleware' => 'can:cns.user_management.delete'], function () use ($cnsUserPref) {
        Route::post("$cnsUserPref-delete/{id?}", [CnsUserController::class, "deleteUser"])->name("$cnsUserPref.delete");
    });

    // CNS Role & RBAC Management
    $cnsRolePref = "cns-role-management";
    Route::group(['middleware' => 'can:cns.role_management.view'], function () use ($cnsRolePref) {
        Route::get("$cnsRolePref", [CnsRoleController::class, "index"])->name("$cnsRolePref.index");
        Route::get("$cnsRolePref-data", [CnsRoleController::class, "roleListData"])->name("$cnsRolePref.data");
        Route::get("$cnsRolePref-permissions", [CnsRoleController::class, "rolePermissionsData"])->name("$cnsRolePref.permissions");
        Route::post("$cnsRolePref-permissions-save", [CnsRoleController::class, "savePermissions"])->name("$cnsRolePref.permissions.save");
        Route::post("$cnsRolePref-store", [CnsRoleController::class, "createRole"])->name("$cnsRolePref.store");
        Route::post("$cnsRolePref-update/{id}", [CnsRoleController::class, "updateRole"])->name("$cnsRolePref.update");
        Route::post("$cnsRolePref-delete/{id}", [CnsRoleController::class, "deleteRole"])->name("$cnsRolePref.delete");
        Route::post("$cnsRolePref-grant-all/{id}", [CnsRoleController::class, "grantAllPermissions"])->name("$cnsRolePref.grant_all");
        Route::post("$cnsRolePref-revoke-all/{id}", [CnsRoleController::class, "revokeAllPermissions"])->name("$cnsRolePref.revoke_all");
    });

    // Export Checklist
    $exportChecklistPref = "cns-export-checklist";
    Route::group(['middleware' => 'can:cns.export_checklist.view'], function () use ($exportChecklistPref) {
        Route::get("$exportChecklistPref", [CNSExportChecklistController::class, 'index']);
        Route::get("xml-$exportChecklistPref", [CNSExportChecklistController::class, 'indexXml']);
        Route::get("$exportChecklistPref-detail", [CNSExportChecklistController::class, 'detail']);
    });
    Route::group(['middleware' => 'can:cns.export_checklist.edit'], function () use ($exportChecklistPref) {
        Route::post("$exportChecklistPref-detail-submit", [CNSExportChecklistController::class, 'saveChecklist']);
        Route::post("$exportChecklistPref-approve-payment", [CNSExportChecklistController::class, 'approvePayment']);
    });

    // Cost Allocation per Shipment
    $costAllocPref = "cns-export-cost-allocation";
    Route::group(['middleware' => 'can:cns.cost_allocation_shipment.view'], function () use ($costAllocPref) {
        Route::get("$costAllocPref", [CNSShipmentCostAllocationController::class, 'index'])->name("$costAllocPref.index");
        Route::get("$costAllocPref-edit/{id}", [CNSShipmentCostAllocationController::class, 'edit'])->name("$costAllocPref.edit");
        Route::get("$costAllocPref-export-csv", [CNSShipmentCostAllocationController::class, 'exportCsv'])->name("$costAllocPref.export-csv");
    });
    Route::group(['middleware' => 'can:cns.cost_allocation_shipment.create'], function () use ($costAllocPref) {
        Route::get("$costAllocPref-create", [CNSShipmentCostAllocationController::class, 'create'])->name("$costAllocPref.create");
        Route::post("$costAllocPref-store", [CNSShipmentCostAllocationController::class, 'store'])->name("$costAllocPref.store");
    });
    Route::group(['middleware' => 'can:cns.cost_allocation_shipment.edit'], function () use ($costAllocPref) {
        Route::post("$costAllocPref-update/{id}", [CNSShipmentCostAllocationController::class, 'update'])->name("$costAllocPref.update");
        Route::post("$costAllocPref-finalize/{id}", [CNSShipmentCostAllocationController::class, 'finalize'])->name("$costAllocPref.finalize");
        Route::post("$costAllocPref-reopen/{id}", [CNSShipmentCostAllocationController::class, 'reopen'])->name("$costAllocPref.reopen");
    });
    Route::group(['middleware' => 'can:cns.cost_allocation_shipment.delete'], function () use ($costAllocPref) {
        Route::delete("$costAllocPref-delete/{id}", [CNSShipmentCostAllocationController::class, 'destroy'])->name("$costAllocPref.delete");
    });

    // Product Allocation & Volume Planning
    $productAllocationPref = "cns-product-allocation";
    Route::group(['middleware' => 'can:cns.product_allocation.view'], function () use ($productAllocationPref) {
        Route::get("$productAllocationPref", [ProductAllocationController::class, 'index'])->name($productAllocationPref . '.index');
        Route::get("$productAllocationPref-data", [ProductAllocationController::class, 'dataAjax'])->name($productAllocationPref . '.data');
        Route::get("xml-$productAllocationPref", [ProductAllocationController::class, 'indexAllocationXml'])->name($productAllocationPref . '.xml');
        Route::get("xml-cns-upcoming-export", [ProductAllocationController::class, 'indexUpcomingXml'])->name('cns-upcoming-export.xml');
        Route::get("$productAllocationPref-excel", [ProductAllocationController::class, 'exportExcel'])->name($productAllocationPref . '.export-excel');
    });
    Route::group(['middleware' => 'can:cns.product_allocation.create'], function () use ($productAllocationPref) {
        Route::post("$productAllocationPref", [ProductAllocationController::class, 'store'])->name($productAllocationPref . '.store');
        Route::post("$productAllocationPref/monthly-quota", [ProductAllocationController::class, 'saveMonthlyQuota'])->name($productAllocationPref . '.monthly-quota');
    });
    Route::group(['middleware' => 'can:cns.product_allocation.edit'], function () use ($productAllocationPref) {
        Route::post("$productAllocationPref/{id}/update", [ProductAllocationController::class, 'update'])->name($productAllocationPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.product_allocation.delete'], function () use ($productAllocationPref) {
        Route::post("$productAllocationPref/{id}/delete", [ProductAllocationController::class, 'destroy'])->name($productAllocationPref . '.destroy');
    });

    // Sales Forecast & Pipeline Tracking
    $salesForecastPref = "cns-sales-forecast";
    Route::group(['middleware' => 'can:cns.sales_forecast.view'], function () use ($salesForecastPref) {
        Route::get("$salesForecastPref", [SalesForecastController::class, 'index'])->name($salesForecastPref . '.index');
        Route::get("$salesForecastPref-data", [SalesForecastController::class, 'dataAjax'])->name($salesForecastPref . '.data');
    });
    Route::group(['middleware' => 'can:cns.sales_forecast.create'], function () use ($salesForecastPref) {
        Route::post("$salesForecastPref", [SalesForecastController::class, 'store'])->name($salesForecastPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.sales_forecast.edit'], function () use ($salesForecastPref) {
        Route::post("$salesForecastPref/{id}/update", [SalesForecastController::class, 'update'])->name($salesForecastPref . '.update');
    });
    Route::group(['middleware' => 'can:cns.sales_forecast.delete'], function () use ($salesForecastPref) {
        Route::post("$salesForecastPref/{id}/delete", [SalesForecastController::class, 'destroy'])->name($salesForecastPref . '.destroy');
    });

    // Export Invoicing
    $exportInvoicingPref = "finance-export-invoicing";
    Route::group(['middleware' => 'can:cns.export_invoicing.view'], function () use ($exportInvoicingPref) {
        Route::get("$exportInvoicingPref", [ExportInvoicingController::class, 'index'])->name($exportInvoicingPref);
        Route::get("$exportInvoicingPref-xml", [ExportInvoicingController::class, 'indexXml'])->name($exportInvoicingPref . '-xml');
        Route::get("$exportInvoicingPref-detail/{id}", [ExportInvoicingController::class, 'detail'])->name($exportInvoicingPref . '-detail');
        Route::get("$exportInvoicingPref-file/{id}/{type}", [ExportInvoicingController::class, 'downloadFile'])->name($exportInvoicingPref . '-file');
    });
    Route::group(['middleware' => 'can:cns.export_invoicing.create'], function () use ($exportInvoicingPref) {
        Route::post("$exportInvoicingPref-submit", [ExportInvoicingController::class, 'submit'])->name($exportInvoicingPref . '-submit');
    });
    Route::group(['middleware' => 'can:cns.export_invoicing.approve'], function () use ($exportInvoicingPref) {
        Route::post("$exportInvoicingPref-approve/{id}", [ExportInvoicingController::class, 'approve'])->name($exportInvoicingPref . '-approve');
        Route::post("$exportInvoicingPref-reject/{id}", [ExportInvoicingController::class, 'reject'])->name($exportInvoicingPref . '-reject');
    });

    // Dashboard Export Volume
    $dashboardExportPref = "cns-dashboard-export-volume";
    Route::group(['middleware' => 'can:cns.export_volume.view'], function () use ($dashboardExportPref) {
        Route::get("$dashboardExportPref", [ExportVolumeDashboardController::class, 'index'])->name($dashboardExportPref . '.index');
        Route::get("$dashboardExportPref-data", [ExportVolumeDashboardController::class, 'dataAjax'])->name($dashboardExportPref . '.data');
        Route::get("$dashboardExportPref-excel", [ExportVolumeDashboardController::class, 'exportExcel'])->name($dashboardExportPref . '.export-excel');
    });

    $sustainabilityPref = "cns-sustainability";

    // OPS Stuffing & Production Planning (Read-only sync view)
    $opsPlanningPref = "cns-ops-planning";
    Route::group(['middleware' => 'can:cns.ops_planning.view'], function () use ($opsPlanningPref) {
        Route::get("$opsPlanningPref", [OpsPlanningController::class, 'index'])->name($opsPlanningPref . '.index');
        Route::get("$opsPlanningPref-data", [OpsPlanningController::class, 'dataAjax'])->name($opsPlanningPref . '.data');
        Route::get("xml-$opsPlanningPref", [OpsPlanningController::class, 'indexXml'])->name($opsPlanningPref . '.xml');
        Route::get("xml-$opsPlanningPref-quota", [OpsPlanningController::class, 'indexQuotaXml'])->name($opsPlanningPref . '.quota-xml');
    });

    // Master Parameter QC (SI00360)
    $masterQcParamPref = "cns-master-qc-parameter";
    Route::group(['middleware' => 'can:cns.qc_parameter.view'], function () use ($masterQcParamPref) {
        Route::get("$masterQcParamPref", [MasterQcParameterController::class, 'index'])->name($masterQcParamPref . '.index');
        Route::get("xml-$masterQcParamPref", [MasterQcParameterController::class, 'xmlData'])->name($masterQcParamPref . '.xml');
    });
    Route::group(['middleware' => 'can:cns.qc_parameter.create'], function () use ($masterQcParamPref) {
        Route::post("$masterQcParamPref-store", [MasterQcParameterController::class, 'store'])->name($masterQcParamPref . '.store');
    });
    Route::group(['middleware' => 'can:cns.qc_parameter.edit'], function () use ($masterQcParamPref) {
        Route::post("$masterQcParamPref-update/{id}", [MasterQcParameterController::class, 'update'])->name($masterQcParamPref . '.update');
        Route::post("$masterQcParamPref-activate/{id}", [MasterQcParameterController::class, 'activate'])->name($masterQcParamPref . '.activate');
    });
    Route::group(['middleware' => 'can:cns.qc_parameter.delete'], function () use ($masterQcParamPref) {
        Route::post("$masterQcParamPref-delete/{id}", [MasterQcParameterController::class, 'destroy'])->name($masterQcParamPref . '.delete');
    });

    // ISCC Sustainability > Recertification Audit > Document Checklist
    $isccChecklistPref = "cns-iscc-document-checklist";
    Route::group(['middleware' => 'can:cns.iscc_document_checklist.view'], function () use ($isccChecklistPref) {
        Route::get("$isccChecklistPref", [IsccDocumentChecklistController::class, 'index'])->name($isccChecklistPref . '.index');
        Route::get("xml-$isccChecklistPref", [IsccDocumentChecklistController::class, 'indexXml'])->name($isccChecklistPref . '.xml');
        Route::get("$isccChecklistPref/files/{fileId}/view", [IsccDocumentChecklistController::class, 'viewFile'])->name($isccChecklistPref . '.files.view');
        Route::get("$isccChecklistPref/files/{fileId}/download", [IsccDocumentChecklistController::class, 'downloadFile'])->name($isccChecklistPref . '.files.download');
    });
    Route::group(['middleware' => 'can:cns.iscc_document_checklist.edit'], function () use ($isccChecklistPref) {
        Route::get("$isccChecklistPref/create", [IsccDocumentChecklistController::class, 'create'])->name($isccChecklistPref . '.create');
        Route::post("$isccChecklistPref", [IsccDocumentChecklistController::class, 'store'])->name($isccChecklistPref . '.store');
        Route::post("$isccChecklistPref/{id}/update", [IsccDocumentChecklistController::class, 'update'])->name($isccChecklistPref . '.update');
        Route::post("$isccChecklistPref/{id}/upload", [IsccDocumentChecklistController::class, 'uploadFiles'])->name($isccChecklistPref . '.upload');
        Route::post("$isccChecklistPref/{id}/submit", [IsccDocumentChecklistController::class, 'submitFinal'])->name($isccChecklistPref . '.submit');
        Route::delete("$isccChecklistPref/files/{fileId}", [IsccDocumentChecklistController::class, 'deleteFile'])->name($isccChecklistPref . '.files.delete');
    });
    Route::group(['middleware' => 'can:cns.iscc_document_checklist.view'], function () use ($isccChecklistPref) {
        Route::get("$isccChecklistPref/{id}", [IsccDocumentChecklistController::class, 'show'])->name($isccChecklistPref . '.show');
    });

    // ISCC Sustainability > Recertification Audit > Audit Calendar
    $isccCalendarPref = "cns-iscc-audit-calendar";
    Route::group(['middleware' => 'can:cns.iscc_audit_calendar.view'], function () use ($isccCalendarPref) {
        Route::get("$isccCalendarPref", [IsccAuditCalendarController::class, 'index'])->name($isccCalendarPref . '.index');
        Route::get("$isccCalendarPref/events", [IsccAuditCalendarController::class, 'events'])->name($isccCalendarPref . '.events');
    });
    Route::group(['middleware' => 'can:cns.iscc_audit_calendar.edit'], function () use ($isccCalendarPref) {
        Route::post("$isccCalendarPref/settings", [IsccAuditCalendarController::class, 'updateSettings'])->name($isccCalendarPref . '.settings.update');
        Route::post("$isccCalendarPref/{id}/schedule", [IsccAuditCalendarController::class, 'updateSchedule'])->name($isccCalendarPref . '.schedule.update');
        Route::post("$isccCalendarPref/{id}/notify", [IsccAuditCalendarController::class, 'sendNotification'])->name($isccCalendarPref . '.notify');
    });

    // ISCC Sustainability > Sustainability > Supplier Sustainability Registry
    $isccSupplierRegistryPref = "cns-iscc-supplier-registry";
    Route::group(['middleware' => 'can:cns.supplier_sustainability_registry.view'], function () use ($isccSupplierRegistryPref) {
        Route::get("$isccSupplierRegistryPref", [SupplierSustainabilityRegistryController::class, 'index'])->name($isccSupplierRegistryPref . '.index');
        Route::get("xml-$isccSupplierRegistryPref", [SupplierSustainabilityRegistryController::class, 'indexXml'])->name($isccSupplierRegistryPref . '.xml');
    });

    // ISCC Sustainability > Sustainability > Geolocation Supplier Mapping
    $isccSupplierGeoPref = "cns-iscc-supplier-geolocation";
    Route::group(['middleware' => 'can:cns.geolocation_supplier_mapping.view'], function () use ($isccSupplierGeoPref) {
        Route::get("$isccSupplierGeoPref", [GeolocationSupplierMappingController::class, 'index'])->name($isccSupplierGeoPref . '.index');
        Route::get("xml-$isccSupplierGeoPref", [GeolocationSupplierMappingController::class, 'indexXml'])->name($isccSupplierGeoPref . '.xml');
        Route::get("export-$isccSupplierGeoPref", [GeolocationSupplierMappingController::class, 'exportExcel'])->name($isccSupplierGeoPref . '.export');
    });

    // ISCC Sustainability > Sustainability > Supplier Declaration Tracking
    $isccDeclarationTrackingPref = "cns-iscc-supplier-declaration-tracking";
    Route::group(['middleware' => 'can:cns.supplier_declaration_tracking.view'], function () use ($isccDeclarationTrackingPref) {
        Route::get("$isccDeclarationTrackingPref", [SupplierDeclarationTrackingController::class, 'index'])->name($isccDeclarationTrackingPref . '.index');
        Route::get("xml-$isccDeclarationTrackingPref", [SupplierDeclarationTrackingController::class, 'indexXml'])->name($isccDeclarationTrackingPref . '.xml');
        Route::get("$isccDeclarationTrackingPref/by-supplier", [SupplierDeclarationTrackingController::class, 'bySupplier'])->name($isccDeclarationTrackingPref . '.by-supplier');
        Route::get("$isccDeclarationTrackingPref/{id}/download", [SupplierDeclarationTrackingController::class, 'download'])->name($isccDeclarationTrackingPref . '.download');
        Route::get("$isccDeclarationTrackingPref/{id}", [SupplierDeclarationTrackingController::class, 'show'])->name($isccDeclarationTrackingPref . '.show');
    });

    // ISCC Sustainability > Sustainability > Sustainability Risk Assessment
    $isccRiskAssessmentPref = "cns-iscc-sustainability-risk-assessment";
    Route::group(['middleware' => 'can:cns.sustainability_risk_assessment.view'], function () use ($isccRiskAssessmentPref) {
        Route::get("$isccRiskAssessmentPref", [SustainabilityRiskAssessmentController::class, 'index'])->name($isccRiskAssessmentPref . '.index');
        Route::get("xml-$isccRiskAssessmentPref", [SustainabilityRiskAssessmentController::class, 'indexXml'])->name($isccRiskAssessmentPref . '.xml');
        Route::get("xml-$isccRiskAssessmentPref-subjects", [SustainabilityRiskAssessmentController::class, 'auditSubjectsXml'])->name($isccRiskAssessmentPref . '.subjects-xml');
    });
    Route::group(['middleware' => 'can:cns.sustainability_risk_assessment.edit'], function () use ($isccRiskAssessmentPref) {
        Route::post("$isccRiskAssessmentPref/mark-audit-subject", [SustainabilityRiskAssessmentController::class, 'markAuditSubject'])->name($isccRiskAssessmentPref . '.mark');
    });

    // ISCC Sustainability > Sustainability > Evidence File Storage
    $isccEvidenceStoragePref = "cns-iscc-evidence-file-storage";
    Route::group(['middleware' => 'can:cns.evidence_file_storage.view'], function () use ($isccEvidenceStoragePref) {
        Route::get("$isccEvidenceStoragePref", [EvidenceFileStorageController::class, 'index'])->name($isccEvidenceStoragePref . '.index');
        Route::get("xml-$isccEvidenceStoragePref", [EvidenceFileStorageController::class, 'indexXml'])->name($isccEvidenceStoragePref . '.xml');
        Route::get("$isccEvidenceStoragePref/supplier/{supplierId}/photos", [EvidenceFileStorageController::class, 'supplierPhotos'])->name($isccEvidenceStoragePref . '.supplier-photos');
    });

    // ISCC Sustainability > Sustainability > Mass Balance System
    $massBalancePref = "cns-mass-balance";
    Route::group(['middleware' => 'can:cns.mass_balance.view'], function () use ($massBalancePref) {
        Route::get("$massBalancePref", [MassBalanceController::class, 'index'])->name($massBalancePref . '.index');
        Route::get("$massBalancePref/export", [MassBalanceController::class, 'export'])->name($massBalancePref . '.export');
        Route::post("$massBalancePref/opening-stock", [MassBalanceController::class, 'saveOpeningStock'])->name($massBalancePref . '.opening-stock.save');
    });

    $hcPref = "hrd";
    Route::get("$hcPref-master-approval", [HCGAMasterApprovalController::class, 'index']);
    Route::get("xml-$hcPref-master-approval", [HCGAMasterApprovalController::class, 'indexXml']);
    Route::get("$hcPref-master-approval-detail", [HCGAMasterApprovalController::class, 'detail']);
    Route::get("$hcPref-master-approval-new", [HCGAMasterApprovalController::class, 'new']);
    Route::post("$hcPref-master-approval-detail-submit", [HCGAMasterApprovalController::class, 'detailSubmit']);
    Route::post("$hcPref-get-departments", [HCGAMasterApprovalController::class, 'getDepartmentsFromDirectorat']);
    Route::post("$hcPref-get-employee", [HCGAMasterApprovalController::class, 'getEmployeeFromDepartment']);
    Route::post("$hcPref-master-approval-new-submit", [HCGAMasterApprovalController::class, 'newSubmit']);

    Route::get("$hcPref-master-work-calendar", [HCGAMasterWorkCalendarController::class, 'index']);
    Route::get("xml-$hcPref-master-work-calendar", [HCGAMasterWorkCalendarController::class, 'indexXml']);
    Route::get("$hcPref-master-work-calendar-new", [HCGAMasterWorkCalendarController::class, 'create']);
    Route::post("$hcPref-master-work-calendar-new-submit", [HCGAMasterWorkCalendarController::class, 'store']);
    Route::get("$hcPref-master-work-calendar-edit", [HCGAMasterWorkCalendarController::class, 'edit']);
    Route::post("$hcPref-master-work-calendar-edit-submit", [HCGAMasterWorkCalendarController::class, 'update']);
    Route::get("$hcPref-master-work-calendar-detail", [HCGAMasterWorkCalendarController::class, 'detail']);
    Route::get("xml-$hcPref-master-work-calendar-detail", [HCGAMasterWorkCalendarController::class, 'detailXml']);
    Route::get("$hcPref-master-work-calendar-detail-shift", [HCGAMasterWorkCalendarController::class, 'shift']);
    Route::get("xml-$hcPref-master-work-calendar-shift", [HCGAMasterWorkCalendarController::class, 'shiftXml']);
    Route::post("master-work-calendar-detail-update", [HCGAMasterWorkCalendarController::class, 'detailUpdate']);
    Route::post("master-work-calendar-shift-update", [HCGAMasterWorkCalendarController::class, 'shiftUpdate']);
    
    // Master Shift & Roster Patterns
    Route::get("xml-$hcPref-master-shifts", [\App\Http\Controllers\HCGA\MasterShiftController::class, 'xmlShifts']);
    Route::get("xml-$hcPref-master-roster-patterns", [\App\Http\Controllers\HCGA\MasterShiftController::class, 'xmlRosterPatterns']);
    Route::post("$hcPref-master-shifts-store", [\App\Http\Controllers\HCGA\MasterShiftController::class, 'storeShift']);
    Route::post("$hcPref-master-roster-patterns-store", [\App\Http\Controllers\HCGA\MasterShiftController::class, 'storeRosterPattern']);

    // Roster Matrix Grid & Schedule Management
    Route::get("$hcPref-roster-schedule-matrix", [\App\Http\Controllers\HCGA\RosterScheduleMatrixController::class, 'index']);
    Route::post("$hcPref-roster-schedule-matrix-update", [\App\Http\Controllers\HCGA\RosterScheduleMatrixController::class, 'updateManualSchedule']);
    Route::post("$hcPref-roster-schedule-matrix-assign", [\App\Http\Controllers\HCGA\RosterScheduleMatrixController::class, 'assignPattern']);

    Route::get("$hcPref-recruitment-management", [HCGARecruitmentManagementController::class, 'index'])
        ->name('hrd-recruitment-management');
    Route::get("xml-$hcPref-recruitment-management", [HCGARecruitmentManagementController::class, 'indexXml'])
        ->name('xml-hrd-recruitment-management');
    Route::post("$hcPref-recruitment-management-columns-save", [HCGARecruitmentManagementController::class, 'saveColumns'])
        ->name('hrd-recruitment-management-columns-save');
    Route::get("xml-$hcPref-recruitment-pivot", [HCGARecruitmentManagementController::class, 'pivotXml'])
        ->name('xml-hrd-recruitment-pivot');

    Route::get("$hcPref-recruitment-dashboard", [HCGARequisitionController::class, 'dashboard'])
        ->name('hrd-recruitment-dashboard');

    Route::get("$hcPref-employee-form", function () {
        return view('humanresources.employment.employee-form');
    });
    Route::get("$hcPref-employee-form-print", [HCGAEmploymentFormController::class, 'printPerubahanStatus']);

    // === TNA (Training Need Analysis) ===
    Route::get("$hcPref-tna-index", [HCGATnaController::class, 'index']);
    Route::get("xml-$hcPref-tna-index", [HCGATnaController::class, 'indexXml']);
    Route::get("$hcPref-tna-create", [HCGATnaController::class, 'create']);
    Route::post("$hcPref-tna-store", [HCGATnaController::class, 'store']);
    Route::get("$hcPref-tna-detail", [HCGATnaController::class, 'detail']);
    Route::post("$hcPref-tna-submit-approval", [HCGATnaController::class, 'submitApproval']);

    // === Module & Program Training ===
    Route::get("$hcPref-training-program-index", [HCGATrainingProgramController::class, 'index']);
    Route::get("xml-$hcPref-training-program-index", [HCGATrainingProgramController::class, 'indexXml']);
    Route::get("$hcPref-training-program-form", [HCGATrainingProgramController::class, 'form']);
    Route::post("$hcPref-training-program-store", [HCGATrainingProgramController::class, 'store']);

    // === Master Pemateri / Trainer ===
    Route::get("$hcPref-training-trainer-index", [HCGATrainingTrainerController::class, 'index']);
    Route::get("xml-$hcPref-training-trainer-index", [HCGATrainingTrainerController::class, 'indexXml']);
    Route::get("$hcPref-training-trainer-form", [HCGATrainingTrainerController::class, 'form']);
    Route::post("$hcPref-training-trainer-store", [HCGATrainingTrainerController::class, 'store']);
    Route::post("$hcPref-training-trainer-toggle", [HCGATrainingTrainerController::class, 'toggleStatus']);

    // === Jadwal & Request Training ===
    $hcTrainingPref = "$hcPref-training";
    Route::get("$hcTrainingPref-index", [HCGATrainingController::class, 'index']);
    Route::get("xml-$hcTrainingPref-index", [HCGATrainingController::class, 'indexXml']);
    Route::get("xml-$hcTrainingPref-lists", [HCGATrainingController::class, 'indexXml']);
    Route::get("$hcTrainingPref-new", [HCGATrainingController::class, 'new']);
    Route::post("$hcTrainingPref-new-submit", [HCGATrainingController::class, 'newSubmit']);
    Route::get("$hcTrainingPref-detail", [HCGATrainingController::class, 'detail']);
    Route::post("$hcTrainingPref-detail-submit", [HCGATrainingController::class, 'detailSubmit']);
    Route::get("$hcTrainingPref-tna-payload", [HCGATrainingController::class, 'tnaPayload']);
    Route::post("$hcTrainingPref-submit-approval", [HCGATrainingController::class, 'submitApproval']);
    Route::post("$hcTrainingPref-approve", [HCGATrainingController::class, 'approve']);
    Route::post("$hcTrainingPref-close", [HCGATrainingController::class, 'close']);
    Route::get("$hcTrainingPref-approval", [HCGATrainingController::class, 'approval']);

    // === Evaluasi Training (Hasil Karyawan, Pemateri, Materi) ===
    Route::get("$hcTrainingPref-evaluation-index", [HCGATrainingEvaluationController::class, 'index']);
    Route::get("$hcTrainingPref-evaluation-score", [HCGATrainingEvaluationController::class, 'scoreForm']);
    Route::post("$hcTrainingPref-evaluation-score-save", [HCGATrainingEvaluationController::class, 'saveScores']);
    Route::get("$hcTrainingPref-evaluation-feedback", [HCGATrainingEvaluationController::class, 'feedbackForm']);
    Route::post("$hcTrainingPref-evaluation-feedback-save", [HCGATrainingEvaluationController::class, 'saveFeedback']);

    // === Summary Training & Sertifikat Digital ===
    Route::get("$hcTrainingPref-summary-index", [HCGATrainingSummaryController::class, 'index']);
    Route::get("$hcTrainingPref-summary-detail", [HCGATrainingSummaryController::class, 'detail']);
    Route::post("$hcTrainingPref-summary-issue-certificates", [HCGATrainingSummaryController::class, 'issueCertificates']);
    Route::get("$hcTrainingPref-certificate-download/{certificateId}", [HCGATrainingSummaryController::class, 'downloadCertificate']);

    // === Coaching & Training Refreshment ===
    Route::get("$hcTrainingPref-coaching-index", [HCGATrainingCoachingController::class, 'index']);
    Route::get("$hcTrainingPref-coaching-form", [HCGATrainingCoachingController::class, 'form']);
    Route::post("$hcTrainingPref-coaching-store", [HCGATrainingCoachingController::class, 'store']);
    Route::get("$hcPref-onboarding-materials", [HrgaOnboardingController::class, 'index']);
    Route::get("xml-$hcPref-onboarding-materials", [HrgaOnboardingController::class, 'onboardingData']);
    Route::get("$hcPref-onboarding-materials-create", [HrgaOnboardingController::class, 'create']);
    Route::get("$hcPref-onboarding-materials-edit", [HrgaOnboardingController::class, 'edit']);
    Route::post("$hcPref-onboarding-materials-submit", [HrgaOnboardingController::class, 'store']);
    Route::post("$hcPref-onboarding-materials-update", [HrgaOnboardingController::class, 'update']);
    Route::post("$hcPref-onboarding-materials-delete", [HrgaOnboardingController::class, 'delete']);

    Route::post("$hcPref-recruitment-document-approval-detail-submit", [HCGARecruitmentController::class, 'recruitmentDocumentApproval']);


    // === Recruitment Stage Transition Routes ===
    // Verifikasi dokumen & transisi stage
    Route::get("$hcPref-recruitment-verify-document-list", [HCGARecruitmentStageController::class, 'verifyDocumentList'])
        ->name('hrd-recruitment-verify-document-list');
    Route::get("$hcPref-recruitment-verify-document/{id}", [HCGARecruitmentStageController::class, 'verifyDocumentPage'])
        ->name('hrd-recruitment-verify-document-page');
    Route::post("$hcPref-recruitment-verify-document", [HCGARecruitmentStageController::class, 'verifyDocument'])
        ->name('hrd-recruitment-verify-document');
    Route::post("$hcPref-recruitment-reject-document", [HCGARecruitmentStageController::class, 'rejectDocument']);
    
    // Psikotest Management Routes
    Route::get("$hcPref-recruitment-psikotest", [HCGAPsikotestController::class, 'index'])
        ->name('hrd-recruitment-psikotest');
    Route::get("xml-$hcPref-recruitment-psikotest", [HCGAPsikotestController::class, 'data'])
        ->name('xml-hrd-recruitment-psikotest');
    Route::get("$hcPref-recruitment-psikotest-detail", [HCGAPsikotestController::class, 'detail'])
        ->name('hrd-recruitment-psikotest-detail');
    Route::post("$hcPref-recruitment-psikotest-detail-submit", [HCGAPsikotestController::class, 'store'])
        ->name('hrd-recruitment-psikotest-detail-submit');

    // Technical Test Management Routes
    Route::get("$hcPref-recruitment-technical-test", [HCGATechnicalTestController::class, 'index'])
        ->name('hrd-recruitment-technical-test');
    Route::get("xml-$hcPref-recruitment-technical-test", [HCGATechnicalTestController::class, 'data'])
        ->name('xml-hrd-recruitment-technical-test');
    Route::get("$hcPref-recruitment-technical-test-detail", [HCGATechnicalTestController::class, 'detail'])
        ->name('hrd-recruitment-technical-test-detail');

    // MCU Management Routes
    Route::get("$hcPref-recruitment-mcu", [HCGAMcuController::class, 'index'])
        ->name('hrd-recruitment-mcu');
    Route::get("xml-$hcPref-recruitment-mcu", [HCGAMcuController::class, 'data'])
        ->name('xml-hrd-recruitment-mcu');
    Route::get("$hcPref-recruitment-mcu-detail", [HCGAMcuController::class, 'detail'])
        ->name('hrd-recruitment-mcu-detail');

    // Offering Letter Management Routes
    Route::get("$hcPref-recruitment-offering", [HCGAOfferingController::class, 'index'])
        ->name('hrd-recruitment-offering');
    Route::get("xml-$hcPref-recruitment-offering", [HCGAOfferingController::class, 'data'])
        ->name('xml-hrd-recruitment-offering');
    Route::get("$hcPref-recruitment-offering-detail", [HCGAOfferingController::class, 'detail'])
        ->name('hrd-recruitment-offering-detail');
    Route::get("$hcPref-recruitment-offering-letter-pdf", [HCGAOfferingController::class, 'printPdf'])
        ->name('hrd-recruitment-offering-letter-pdf');
    Route::post("$hcPref-recruitment-offering-send-email", [HCGAOfferingController::class, 'sendEmail'])
        ->name('hrd-recruitment-offering-send-email');
    Route::get("$hcPref-recruitment-offering-preview-email", [HCGAOfferingController::class, 'previewEmail'])
        ->name('hrd-recruitment-offering-preview-email');
    
    Route::post("$hcPref-recruitment-approve-psikotest", [HCGARecruitmentStageController::class, 'approvePsikotest']);
    Route::post("$hcPref-recruitment-reject-psikotest", [HCGARecruitmentStageController::class, 'rejectPsikotest']);
    Route::post("$hcPref-recruitment-approve-interview-hr", [HCGARecruitmentStageController::class, 'approveInterviewHR']);
    Route::post("$hcPref-recruitment-reject-interview-hr", [HCGARecruitmentStageController::class, 'rejectInterviewHR']);
    Route::post("$hcPref-recruitment-approve-interview-user", [HCGARecruitmentStageController::class, 'approveInterviewUser']);
    Route::post("$hcPref-recruitment-reject-interview-user", [HCGARecruitmentStageController::class, 'rejectInterviewUser']);
    Route::post("$hcPref-recruitment-approve-technical-test", [HCGARecruitmentStageController::class, 'approveTechnicalTest']);
    Route::post("$hcPref-recruitment-reject-technical-test", [HCGARecruitmentStageController::class, 'rejectTechnicalTest']);
    Route::post("$hcPref-recruitment-approve-mcu", [HCGARecruitmentStageController::class, 'approveMCU']);
    Route::post("$hcPref-recruitment-reject-mcu", [HCGARecruitmentStageController::class, 'rejectMCU']);
    Route::post("$hcPref-recruitment-issue-offering-letter", [HCGARecruitmentStageController::class, 'issueOfferingLetter']);
    Route::post("$hcPref-recruitment-save-draft-offering", [HCGARecruitmentStageController::class, 'saveDraftOffering']);
    Route::post("$hcPref-recruitment-decline-offering", [HCGARecruitmentStageController::class, 'declineOffering']);
    Route::post("$hcPref-recruitment-decline-invitation", [HCGARecruitmentStageController::class, 'declineInvitation']);
    // === End Recruitment Stage Transition Routes ===

    // === End Candidate Submission Route ===

    $hcRequisitionPref = "$hcPref-requisition";
    Route::get("$hcRequisitionPref-prints", [HCGARequisitionController::class, 'print']);

    $hcProcurementPref = "$hcPref-procurement";
    Route::get("$hcProcurementPref-index", [HCGAProcurementController::class, 'index']);
    Route::get("xml-$hcProcurementPref-index", [HCGAProcurementController::class, 'indexXml']);
    Route::get("$hcProcurementPref-new", [HCGAProcurementController::class, 'new']);
    Route::post("$hcProcurementPref-new-submit", [HCGAProcurementController::class, 'newSubmit']);
    Route::post("$hcProcurementPref-new-update", [HCGAProcurementController::class, 'newUpdate']);
    Route::get("$hcProcurementPref-product", [HCGAProcurementController::class, 'product']);
    Route::get("xml-$hcProcurementPref-product", [HCGAProcurementController::class, 'productXml']);
    Route::get("$hcProcurementPref-detail", [HCGAProcurementController::class, 'detail']);
    Route::post("$hcProcurementPref-detail-submit", [HCGAProcurementController::class, 'detailSubmit']);
    Route::get("xml-$hcProcurementPref-detail", [HCGAProcurementController::class, 'detailXml']);
    Route::get("$hcProcurementPref-log", [HCGAProcurementController::class, 'log']);
    Route::get("xml-$hcProcurementPref-log", [HCGAProcurementController::class, 'logData']);
    Route::get("$hcProcurementPref-print-pr", [HCGAProcurementController::class, 'printPR']);
    Route::get("$hcProcurementPref-print-po", [HCGAProcurementController::class, 'printPO']);

    $hcProcurementApprovalPref = "$hcProcurementPref-approval";
    Route::get("$hcProcurementApprovalPref-index", [HCGAProcurementApprovalController::class, 'index']);
    Route::get("$hcProcurementApprovalPref-data", [HCGAProcurementApprovalController::class, 'data']);
    Route::get("$hcProcurementApprovalPref-detail", [HCGAProcurementApprovalController::class, 'detail']);
    Route::post("$hcProcurementApprovalPref-detail-submit", [HCGAProcurementApprovalController::class, 'approval']);

    $hcAssetMovingPref = "$hcPref-asset-moving";
    Route::get("$hcAssetMovingPref-index", [HCGAAssetMovingController::class, 'index']);
    Route::get("$hcAssetMovingPref-data", [HCGAAssetMovingController::class, 'data']);
    Route::get("$hcAssetMovingPref-create", [HCGAAssetMovingController::class, 'create']);
    Route::post("$hcAssetMovingPref-submit", [HCGAAssetMovingController::class, 'store']);
    Route::post("$hcAssetMovingPref-update", [HCGAAssetMovingController::class, 'update']);
    Route::get("$hcAssetMovingPref-detail", [HCGAAssetMovingController::class, 'detail']);
    Route::get("$hcAssetMovingPref-log", [HCGAAssetMovingController::class, 'log']);

    $hcAssetMovingApprovalPref = "$hcAssetMovingPref-approval";
    Route::get("$hcAssetMovingApprovalPref-index", [HCGAAssetMovingApprovalController::class, 'index']);
    Route::get("$hcAssetMovingApprovalPref-data", [HCGAAssetMovingApprovalController::class, 'data']);
    Route::get("$hcAssetMovingApprovalPref-detail", [HCGAAssetMovingApprovalController::class, 'detail']);
    Route::post("$hcAssetMovingApprovalPref-approval", [HCGAAssetMovingApprovalController::class, 'approval']);

    $hcAssetIncomingPref = "$hcPref-asset-incoming";
    Route::get("$hcAssetIncomingPref-index", [HCGAAssetIncomingController::class, 'index']);
    Route::get("$hcAssetIncomingPref-data", [HCGAAssetIncomingController::class, 'data']);
    Route::get("$hcAssetIncomingPref-create", [HCGAAssetIncomingController::class, 'create']);
    Route::post("$hcAssetIncomingPref-submit", [HCGAAssetIncomingController::class, 'store']);
    Route::get("$hcAssetIncomingPref-detail", [HCGAAssetIncomingController::class, 'detail']);
    Route::get("$hcAssetIncomingPref-log", [HCGAAssetIncomingController::class, 'log']);

    $hcAssetIncomingApprovalPref = "$hcAssetIncomingPref-approval";
    Route::get("$hcAssetIncomingApprovalPref-index", [HCGAAssetIncomingApprovalController::class, 'index']);
    Route::get("$hcAssetIncomingApprovalPref-data", [HCGAAssetIncomingApprovalController::class, 'data']);
    Route::get("$hcAssetIncomingApprovalPref-detail", [HCGAAssetIncomingApprovalController::class, 'detail']);
    Route::post("$hcAssetIncomingApprovalPref-submit", [HCGAAssetIncomingApprovalController::class, 'approval']);

    $hcAssetHandoverPref = "$hcPref-asset-handover";
    Route::get("$hcAssetHandoverPref-index", [HCGAAssetHandoverController::class, 'index']);
    Route::get("$hcAssetHandoverPref-data", [HCGAAssetHandoverController::class, 'data']);
    Route::get("$hcAssetHandoverPref-product", [HCGAAssetHandoverController::class, 'product']);
    Route::get("$hcAssetHandoverPref-product-data", [HCGAAssetHandoverController::class, 'productData']);
    Route::get("$hcAssetHandoverPref-new", [HCGAAssetHandoverController::class, 'new']);
    Route::post("$hcAssetHandoverPref-new-submit", [HCGAAssetHandoverController::class, 'store']);
    Route::post("$hcAssetHandoverPref-new-update", [HCGAAssetHandoverController::class, 'storeDetail']);
    Route::get("$hcAssetHandoverPref-detail", [HCGAAssetHandoverController::class, 'detail']);
    Route::get("$hcAssetHandoverPref-detail-data", [HCGAAssetHandoverController::class, 'detailData']);
    Route::post("$hcAssetHandoverPref-detail-submit", [HCGAAssetHandoverController::class, 'update']);
    Route::get("$hcAssetHandoverPref-log", [HCGAAssetHandoverController::class, 'log']);

    $hcAssetHandoverConfirmPref = "$hcAssetHandoverPref-confirmation";
    Route::get("$hcAssetHandoverConfirmPref-index", [HCGAAssetHandoverApprovalController::class, 'index']);
    Route::get("$hcAssetHandoverConfirmPref-data", [HCGAAssetHandoverApprovalController::class, 'data']);
    Route::get("$hcAssetHandoverConfirmPref-detail", [HCGAAssetHandoverApprovalController::class, 'detail']);
    Route::get("$hcAssetHandoverConfirmPref-detail-data", [HCGAAssetHandoverApprovalController::class, 'detailData']);
    Route::post("$hcAssetHandoverConfirmPref-submit", [HCGAAssetHandoverApprovalController::class, 'store']);

    $hcAssetHandoverReturnPref = "$hcAssetHandoverPref-returned";
    Route::get("$hcAssetHandoverReturnPref-index", [HCGAAssetHandoverReturnedController::class, 'index']);
    Route::get("$hcAssetHandoverReturnPref-data", [HCGAAssetHandoverReturnedController::class, 'data']);
    Route::get("$hcAssetHandoverReturnPref-detail", [HCGAAssetHandoverReturnedController::class, 'detail']);
    Route::get("$hcAssetHandoverReturnPref-detail-data", [HCGAAssetHandoverReturnedController::class, 'detailData']);
    Route::post("$hcAssetHandoverReturnPref-detail-submit", [HCGAAssetHandoverReturnedController::class, 'storeDetail']);

    $hcAssetHandoverReturnApprovePref = "$hcAssetHandoverReturnPref-approval";
    Route::get("$hcAssetHandoverReturnApprovePref-index", [HCGAAssetHandoverReturnedApprovalController::class, 'index']);
    Route::get("$hcAssetHandoverReturnApprovePref-data", [HCGAAssetHandoverReturnedApprovalController::class, 'data']);
    Route::get("$hcAssetHandoverReturnApprovePref-detail", [HCGAAssetHandoverReturnedApprovalController::class, 'detail']);
    Route::get("$hcAssetHandoverReturnApprovePref-detail-data", [HCGAAssetHandoverReturnedApprovalController::class, 'detailData']);
    Route::post("$hcAssetHandoverReturnApprovePref-submit", [HCGAAssetHandoverReturnedApprovalController::class, 'store']);

    $hcAssetDispossalPref = "$hcPref-asset-dispossal";
    Route::get("$hcAssetDispossalPref-index", [HCGAAssetDispossalController::class, 'index']);
    Route::get("$hcAssetDispossalPref-data", [HCGAAssetDispossalController::class, 'data']);
    Route::get("$hcAssetDispossalPref-new", [HCGAAssetDispossalController::class, 'new']);
    Route::post("$hcAssetDispossalPref-new-submit", [HCGAAssetDispossalController::class, 'store']);
    Route::get("$hcAssetDispossalPref-detail", [HCGAAssetDispossalController::class, 'detail']);
    Route::post("$hcAssetDispossalPref-detail-submit", [HCGAAssetDispossalController::class, 'update']);
    Route::get("$hcAssetDispossalPref-log", [HCGAAssetDispossalController::class, 'log']);

    $hcAssetFixingPref = "$hcPref-asset-fixing";
    Route::get("$hcAssetFixingPref-index", [HCGAAssetFixingController::class, 'index']);
    Route::get("$hcAssetFixingPref-data", [HCGAAssetFixingController::class, 'data']);
    Route::get("$hcAssetFixingPref-create", [HCGAAssetFixingController::class, 'create']);
    Route::post("$hcAssetFixingPref-submit", [HCGAAssetFixingController::class, 'store']);
    Route::get("$hcAssetFixingPref-detail", [HCGAAssetFixingController::class, 'detail']);

    $hcAssetFixingApprovalPref = "$hcAssetFixingPref-approval";
    Route::get("$hcAssetFixingApprovalPref-index", [HCGAAssetFixingApprovalController::class, 'index']);
    Route::get("$hcAssetFixingApprovalPref-data", [HCGAAssetFixingApprovalController::class, 'data']);
    Route::get("$hcAssetFixingApprovalPref-detail", [HCGAAssetFixingApprovalController::class, 'detail']);
    Route::post("$hcAssetFixingApprovalPref-approval", [HCGAAssetFixingApprovalController::class, 'approval']);

    $hcVmPref = "$hcPref-vehicle-maintenance";
    Route::get("$hcVmPref-index", [HCGAVehicleMaintenanceController::class, 'index']);
    Route::get("$hcVmPref-data", [HCGAVehicleMaintenanceController::class, 'data']);
    Route::get("$hcVmPref-due-pm", [HCGAVehicleMaintenanceController::class, 'duePmData']);
    Route::get("$hcVmPref-create", [HCGAVehicleMaintenanceController::class, 'create']);
    Route::post("$hcVmPref-submit", [HCGAVehicleMaintenanceController::class, 'store']);
    Route::post("$hcVmPref-submit-draft", [HCGAVehicleMaintenanceController::class, 'submitDraft']);
    Route::post("$hcVmPref-start", [HCGAVehicleMaintenanceController::class, 'startExecution']);
    Route::post("$hcVmPref-complete", [HCGAVehicleMaintenanceController::class, 'completeExecution']);
    Route::post("$hcVmPref-pm-schedule-save", [HCGAVehicleMaintenanceController::class, 'updatePmSchedule']);
    Route::get("$hcVmPref-detail", [HCGAVehicleMaintenanceController::class, 'detail']);
    Route::get("$hcVmPref-export", [HCGAVehicleMaintenanceController::class, 'exportExcel']);
    Route::get("$hcVmPref-print-spk", [HCGAVehicleMaintenanceController::class, 'printSpk']);

    // -- Vehicle Maintenance Approval --
    $hcVmAppPref = "$hcPref-vehicle-maintenance-approval";
    Route::get("$hcVmAppPref-index", [HCGAVehicleMaintenanceApprovalController::class, 'index']);
    Route::get("$hcVmAppPref-data", [HCGAVehicleMaintenanceApprovalController::class, 'data']);
    Route::get("$hcVmAppPref-detail", [HCGAVehicleMaintenanceApprovalController::class, 'detail']);
    Route::post("$hcVmAppPref-approve", [HCGAVehicleMaintenanceApprovalController::class, 'approve']);
    Route::get("$hcVmAppPref-history", [HCGAVehicleMaintenanceApprovalController::class, 'approvalHistory']);

    // -- Permit & License --
    $hcPermitLicensePref = "$hcPref-permit-license";
    Route::get("$hcPermitLicensePref-index", [HCGAPermitLicenseController::class, 'index']);
    Route::get("$hcPermitLicensePref-data", [HCGAPermitLicenseController::class, 'data']);
    Route::get("$hcPermitLicensePref-detail", [HCGAPermitLicenseController::class, 'detail']);
    Route::post("$hcPermitLicensePref-save", [HCGAPermitLicenseController::class, 'save']);
    Route::post("$hcPermitLicensePref-delete", [HCGAPermitLicenseController::class, 'delete']);
    Route::get("$hcPermitLicensePref-document", [HCGAPermitLicenseController::class, 'document']);
    Route::get("$hcPermitLicensePref-download", [HCGAPermitLicenseController::class, 'download']);
    Route::post("$hcPermitLicensePref-sync-reminder", [HCGAPermitLicenseController::class, 'syncReminder']);
    Route::get("$hcPermitLicensePref-mail-settings", [HCGAPermitLicenseController::class, 'mailSettings']);
    Route::post("$hcPermitLicensePref-mail-settings-save", [HCGAPermitLicenseController::class, 'mailSettingsSave']);
    Route::get("$hcPermitLicensePref-mail-preview", [HCGAPermitLicenseController::class, 'mailPreview']);

    // -- Position-based approval workflow --
    $hcApprovalPref = "$hcPref-approval";
    Route::get("$hcApprovalPref-inbox", [HCGAApprovalInboxController::class, 'index']);
    Route::get("$hcApprovalPref-inbox-data", [HCGAApprovalInboxController::class, 'data']);
    Route::get("$hcApprovalPref-mobile", [HCGAApprovalInboxController::class, 'mobileIndex'])->name('approval.mobile.index');
    Route::get("$hcApprovalPref-mobile-detail/{id}", [HCGAApprovalInboxController::class, 'mobileDetail'])->name('approval.mobile.detail');
    Route::get("$hcApprovalPref-detail", [HCGAApprovalInboxController::class, 'detail']);
    Route::post("$hcApprovalPref-claim", [HCGAApprovalInboxController::class, 'claim']);
    Route::post("$hcApprovalPref-act", [HCGAApprovalInboxController::class, 'act']);
    Route::post("$hcApprovalPref-release", [HCGAApprovalInboxController::class, 'release']);
    Route::post("$hcApprovalPref-self-exception", [HCGAApprovalInboxController::class, 'grantSelfException']);
    Route::post("$hcApprovalPref-add-candidate", [HCGAApprovalInboxController::class, 'addCandidate']);
    Route::get("$hcApprovalPref-candidate-options", [HCGAApprovalInboxController::class, 'candidateOptions']);
    Route::get("$hcApprovalPref-escalation", [HCGAApprovalInboxController::class, 'escalation']);
    Route::get("$hcApprovalPref-escalation-data", [HCGAApprovalInboxController::class, 'escalationData']);
    Route::post("$hcApprovalPref-force-approve", [HCGAApprovalInboxController::class, 'forceApprove']);
    Route::post("$hcApprovalPref-resync", [HCGAApprovalInboxController::class, 'resync']);
    Route::get("$hcApprovalPref-policy", [HCGAApprovalPolicyController::class, 'index']);
    Route::get("$hcApprovalPref-policy-data", [HCGAApprovalPolicyController::class, 'data']);
    Route::get("$hcApprovalPref-policy-detail", [HCGAApprovalPolicyController::class, 'detail']);
    Route::post("$hcApprovalPref-policy-save", [HCGAApprovalPolicyController::class, 'save']);
    Route::post("$hcApprovalPref-policy-step-save", [HCGAApprovalPolicyController::class, 'saveStep']);
    Route::post("$hcApprovalPref-policy-step-delete", [HCGAApprovalPolicyController::class, 'deleteStep']);
    Route::post("$hcApprovalPref-policy-toggle", [HCGAApprovalPolicyController::class, 'toggle']);
    Route::get("$hcApprovalPref-position", [HCGAApprovalPositionController::class, 'index']);
    Route::get("$hcApprovalPref-position-data", [HCGAApprovalPositionController::class, 'data']);
    Route::get("$hcApprovalPref-position-detail", [HCGAApprovalPositionController::class, 'detail']);
    Route::post("$hcApprovalPref-position-save", [HCGAApprovalPositionController::class, 'save']);
    Route::post("$hcApprovalPref-position-toggle", [HCGAApprovalPositionController::class, 'toggle']);
    Route::post("$hcApprovalPref-position-sync", [HCGAApprovalPositionController::class, 'sync']);
    Route::get("$hcApprovalPref-delegation", [HCGAApprovalDelegationController::class, 'index']);
    Route::get("$hcApprovalPref-delegation-data", [HCGAApprovalDelegationController::class, 'data']);
    Route::post("$hcApprovalPref-delegation-save", [HCGAApprovalDelegationController::class, 'save']);
    Route::post("$hcApprovalPref-delegation-revoke", [HCGAApprovalDelegationController::class, 'revoke']);

    // -- Bagan struktur organisasi --
    Route::get("$hcPref-organization-chart", [HCGAOrganizationChartController::class, 'index']);
    Route::get("$hcPref-organization-chart-data", [HCGAOrganizationChartController::class, 'data']);
    Route::post("$hcPref-organization-chart-save-parent", [HCGAOrganizationChartController::class, 'saveParent']);

    // -- Form Perubahan Status (dipakai bersama oleh menu Mutation, Promotion & Perubahan Status) --
    $hcStatusChangePref = "$hcPref-status-change";
    Route::get("$hcStatusChangePref-index", [HCGAStatusChangeController::class, 'index']);
    Route::get("$hcStatusChangePref-data", [HCGAStatusChangeController::class, 'data']);
    Route::get("$hcStatusChangePref-new", [HCGAStatusChangeController::class, 'create']);
    Route::post("$hcStatusChangePref-new-submit", [HCGAStatusChangeController::class, 'store']);
    Route::get("$hcStatusChangePref-detail", [HCGAStatusChangeController::class, 'detail']);
    Route::get("$hcStatusChangePref-edit", [HCGAStatusChangeController::class, 'edit']);
    Route::post("$hcStatusChangePref-edit-submit", [HCGAStatusChangeController::class, 'update']);
    Route::post("$hcStatusChangePref-delete", [HCGAStatusChangeController::class, 'delete']);
    Route::post("$hcStatusChangePref-submit-approval", [HCGAStatusChangeController::class, 'submitApproval']);
    Route::post("$hcStatusChangePref-action", [HCGAStatusChangeController::class, 'actApproval']);
    Route::get("$hcStatusChangePref-print", [HCGAStatusChangeController::class, 'printForm']);
    Route::get("$hcStatusChangePref-employee-search", [HCGAStatusChangeController::class, 'employeeSearch']);
    Route::get("$hcStatusChangePref-proposer-search", [HCGAStatusChangeController::class, 'proposerSearch']);

    $hcCarRentPref = "$hcPref-car-rent";
    Route::get("$hcCarRentPref-index", [HCGACarRentController::class, 'index']);
    Route::match(['GET', 'POST'], "$hcCarRentPref-data", [HCGACarRentController::class, 'data']);
    Route::get("$hcCarRentPref-new", [HCGACarRentController::class, 'create']);
    Route::post("$hcCarRentPref-new-submit", [HCGACarRentController::class, 'store']);
    Route::get("$hcCarRentPref-detail", [HCGACarRentController::class, 'detail']);
    Route::get("$hcCarRentPref-edit", [HCGACarRentController::class, 'edit']);
    Route::post("$hcCarRentPref-edit-submit", [HCGACarRentController::class, 'update']);

    $hcAssetDispossalConfirmPref = "$hcAssetDispossalPref-confirmation";
    Route::get("$hcAssetDispossalConfirmPref-index", [HCGAAssetDispossalApprovalController::class, 'index']);
    Route::get("$hcAssetDispossalConfirmPref-data", [HCGAAssetDispossalApprovalController::class, 'data']);
    Route::get("$hcAssetDispossalConfirmPref-detail", [HCGAAssetDispossalApprovalController::class, 'detail']);
    Route::post("$hcAssetDispossalConfirmPref-submit", [HCGAAssetDispossalApprovalController::class, 'store']);


    $hcSppdPref = "$hcPref-sppd";
    Route::get("$hcSppdPref-index", [HCGASppdController::class, 'index']);
    Route::get("$hcSppdPref-data", [HCGASppdController::class, 'data']);
    Route::get("$hcSppdPref-new", [HCGASppdController::class, 'create']);
    Route::post("$hcSppdPref-new-submit", [HCGASppdController::class, 'store']);
    Route::get("$hcSppdPref-matrix", [HCGASppdController::class, 'getMatrixAllowance']);
    Route::get("$hcSppdPref-route-info", [HCGASppdController::class, 'routeInfo']);
    Route::get("$hcSppdPref-detail", [HCGASppdController::class, 'detail']);
    Route::get("$hcSppdPref-print", [HCGASppdController::class, 'printPengajuan']);
    Route::get("$hcSppdPref-print-approved", [HCGASppdController::class, 'printPersetujuan']);
    Route::post("$hcSppdPref-close", [HCGASppdController::class, 'close']);
    Route::post("$hcSppdPref-create-car-rent", [HCGASppdController::class, 'createCarRent']);

    $hcSppdMasterPref = "$hcSppdPref-master";
    Route::get("$hcSppdMasterPref-index", [HCGAMasterSppdRegulationController::class, 'index']);
    Route::get("$hcSppdMasterPref-job-levels", [HCGAMasterSppdRegulationController::class, 'getJobLevels']);
    Route::post("$hcSppdMasterPref-job-level-store", [HCGAMasterSppdRegulationController::class, 'storeJobLevel']);
    Route::post("$hcSppdMasterPref-job-level-update/{id}", [HCGAMasterSppdRegulationController::class, 'updateJobLevel']);
    Route::delete("$hcSppdMasterPref-job-level-delete/{id}", [HCGAMasterSppdRegulationController::class, 'deleteJobLevel']);

    Route::get("$hcSppdMasterPref-trip-types", [HCGAMasterSppdRegulationController::class, 'getTripTypes']);
    Route::post("$hcSppdMasterPref-trip-type-store", [HCGAMasterSppdRegulationController::class, 'storeTripType']);
    Route::post("$hcSppdMasterPref-trip-type-update/{id}", [HCGAMasterSppdRegulationController::class, 'updateTripType']);
    Route::delete("$hcSppdMasterPref-trip-type-delete/{id}", [HCGAMasterSppdRegulationController::class, 'deleteTripType']);

    Route::get("$hcSppdMasterPref-allowance-components", [HCGAMasterSppdRegulationController::class, 'getAllowanceComponents']);
    Route::get("$hcSppdMasterPref-allowances", [HCGAMasterSppdRegulationController::class, 'getAllowances']);
    Route::post("$hcSppdMasterPref-allowance-save", [HCGAMasterSppdRegulationController::class, 'saveAllowance']);
    
    Route::post("$hcSppdMasterPref-component-store", [HCGAMasterSppdRegulationController::class, 'storeComponent']);
    Route::post("$hcSppdMasterPref-component-update/{id}", [HCGAMasterSppdRegulationController::class, 'updateComponent']);
    Route::delete("$hcSppdMasterPref-component-delete/{id}", [HCGAMasterSppdRegulationController::class, 'deleteComponent']);

    Route::post("$hcSppdMasterPref-sync-json", [HCGAMasterSppdRegulationController::class, 'syncFromJson']);

    $hcSppdApprovalPref = "$hcSppdPref-approval";
    Route::get("$hcSppdApprovalPref-index", [HCGASppdApprovalController::class, 'index']);
    Route::get("$hcSppdApprovalPref-data", [HCGASppdApprovalController::class, 'data']);
    Route::get("$hcSppdApprovalPref-detail", [HCGASppdApprovalController::class, 'detail']);
    Route::post("$hcSppdApprovalPref-submit", [HCGASppdApprovalController::class, 'approval']);

    // SPPD Mobile Webview & Mobile Actions (Legacy URL redirects to /mobile/sppd*)
    Route::redirect('/sppd/mobile', '/mobile/sppd');
    Route::redirect('/sppd/mobile/form', '/mobile/sppd/form');
    Route::redirect('/sppd/mobile/detail', '/mobile/sppd/detail');
    Route::redirect('/sppd/mobile/approval', '/mobile/sppd/approval');

    $hcSettlementPref = "$hcPref-settlement";
    Route::get("$hcSettlementPref-index", [HCGASettlementController::class, 'index']);
    Route::get("$hcSettlementPref-data", [HCGASettlementController::class, 'data']);
    Route::get("$hcSettlementPref-new", [HCGASettlementController::class, 'create']);
    Route::post("$hcSettlementPref-new-submit", [HCGASettlementController::class, 'store']);
    Route::get("$hcSettlementPref-detail", [HCGASettlementController::class, 'detail']);
    Route::get("$hcSettlementPref-print", [HCGASettlementController::class, 'printSettlement']);
    Route::get("$hcSettlementPref-invoice", [HCGASettlementController::class, 'getInvoice']);
    Route::post("$hcSettlementPref-close", [HCGASettlementController::class, 'close']);

    $hcSettlementApprovalPref = "$hcSettlementPref-approval";
    Route::get("$hcSettlementApprovalPref-index", [HCGASettlementApprovalController::class, 'index']);
    Route::get("$hcSettlementApprovalPref-data", [HCGASettlementApprovalController::class, 'data']);
    Route::get("$hcSettlementApprovalPref-detail", [HCGASettlementApprovalController::class, 'detail']);
    Route::post("$hcSettlementApprovalPref-submit", [HCGASettlementApprovalController::class, 'approval']);

    $hcReimbursementPref = "$hcPref-reimbursement";
    Route::get("$hcReimbursementPref-index", [HCGAReimbursementController::class, 'index']);
    Route::get("$hcReimbursementPref-data", [HCGAReimbursementController::class, 'data']);
    Route::get("$hcReimbursementPref-new", [HCGAReimbursementController::class, 'create']);
    Route::post("$hcReimbursementPref-new-submit", [HCGAReimbursementController::class, 'store']);
    Route::get("$hcReimbursementPref-detail", [HCGAReimbursementController::class, 'detail']);
    Route::get("$hcReimbursementPref-attachment", [HCGAReimbursementController::class, 'downloadAttachment']);

    $hcReimbursementApprovalPref = "$hcReimbursementPref-approval";
    Route::get("$hcReimbursementApprovalPref-index", [HCGAReimbursementApprovalController::class, 'index']);
    Route::get("$hcReimbursementApprovalPref-data", [HCGAReimbursementApprovalController::class, 'data']);
    Route::get("$hcReimbursementApprovalPref-detail", [HCGAReimbursementApprovalController::class, 'detail']);
    Route::post("$hcReimbursementApprovalPref-submit", [HCGAReimbursementApprovalController::class, 'approve']);

    // Mobile Webview Reimbursement (Legacy URL redirects to /mobile/reimbursement*)
    Route::redirect('/reimbursement/mobile', '/mobile/reimbursement');
    Route::redirect('/reimbursement/mobile/form', '/mobile/reimbursement/form');
    Route::redirect('/reimbursement/mobile/detail', '/mobile/reimbursement/detail');
    Route::redirect('/reimbursement/mobile/approval', '/mobile/reimbursement/approval');

    // Mobile Employee Self-Service & HCGA Directory (Legacy URL redirects to /mobile/profile*)
    Route::redirect('/employee/profile', '/mobile/profile');
    Route::redirect('/employee/directory', '/mobile/directory');

    // News & Announcement (CMS Web & Mobile Feed)
    $hcAnnouncementPref = "$hcPref-announcement";
    Route::get("$hcAnnouncementPref-index", [HCGAAnnouncementCmsController::class, 'index'])->name('hrd.announcement.index');
    Route::get("$hcAnnouncementPref-data", [HCGAAnnouncementCmsController::class, 'data'])->name('hrd.announcement.data');
    Route::get("$hcAnnouncementPref-create", [HCGAAnnouncementCmsController::class, 'create'])->name('hrd.announcement.create');
    Route::post("$hcAnnouncementPref-store", [HCGAAnnouncementCmsController::class, 'store'])->name('hrd.announcement.store');
    Route::get("$hcAnnouncementPref-edit", [HCGAAnnouncementCmsController::class, 'edit'])->name('hrd.announcement.edit');
    Route::post("$hcAnnouncementPref-update", [HCGAAnnouncementCmsController::class, 'update'])->name('hrd.announcement.update');
    Route::get("$hcAnnouncementPref-detail", [HCGAAnnouncementCmsController::class, 'detail'])->name('hrd.announcement.detail');
    Route::post("$hcAnnouncementPref-delete", [HCGAAnnouncementCmsController::class, 'destroy'])->name('hrd.announcement.delete');

    // Mobile News & Announcement (Legacy URL redirects to /mobile/announcement*)
    Route::redirect('/announcement/mobile', '/mobile/announcement');
    Route::redirect('/announcement/mobile/create', '/mobile/announcement/create');

    // Storage Management (Regulasi & Informasi)
    $hcStoragePref = "$hcPref-storage";
    Route::get("$hcStoragePref-regulation-index", [HCGAStorageManagementController::class, 'regulationIndex'])->name('hrd.storage.regulation.index');
    Route::get("$hcStoragePref-information-index", [HCGAStorageManagementController::class, 'informationIndex'])->name('hrd.storage.information.index');
    Route::get("$hcStoragePref-data", [HCGAStorageManagementController::class, 'data'])->name('hrd.storage.data');
    Route::get("$hcStoragePref-create", [HCGAStorageManagementController::class, 'create'])->name('hrd.storage.create');
    Route::post("$hcStoragePref-store", [HCGAStorageManagementController::class, 'store'])->name('hrd.storage.store');
    Route::get("$hcStoragePref-edit", [HCGAStorageManagementController::class, 'edit'])->name('hrd.storage.edit');
    Route::post("$hcStoragePref-update", [HCGAStorageManagementController::class, 'update'])->name('hrd.storage.update');
    Route::get("$hcStoragePref-detail", [HCGAStorageManagementController::class, 'detail'])->name('hrd.storage.detail');
    Route::get("$hcStoragePref-version-create", [HCGAStorageManagementController::class, 'createVersion'])->name('hrd.storage.version.create');
    Route::post("$hcStoragePref-version-store", [HCGAStorageManagementController::class, 'storeVersion'])->name('hrd.storage.version.store');
    Route::post("$hcStoragePref-version-visibility", [HCGAStorageManagementController::class, 'toggleVersionVisibility'])->name('hrd.storage.version.visibility');
    Route::post("$hcStoragePref-revoke", [HCGAStorageManagementController::class, 'revoke'])->name('hrd.storage.revoke');
    Route::post("$hcStoragePref-delete", [HCGAStorageManagementController::class, 'destroy'])->name('hrd.storage.delete');
    Route::get("$hcStoragePref-settings", [HCGAStorageManagementController::class, 'settingsModal'])->name('hrd.storage.settings');
    Route::post("$hcStoragePref-settings-update", [HCGAStorageManagementController::class, 'updateSettings'])->name('hrd.storage.settings.update');

    // Corporate Culture & Regulation (Visi Misi, Core Value, Peraturan Perusahaan)
    $hcGuidelinePref = "$hcPref-company-guideline";
    Route::get("$hcGuidelinePref-index", [HCGACompanyGuidelineCmsController::class, 'index'])->name('hrd.company-guideline.index');
    Route::get("$hcGuidelinePref-data", [HCGACompanyGuidelineCmsController::class, 'data'])->name('hrd.company-guideline.data');
    Route::get("$hcGuidelinePref-create", [HCGACompanyGuidelineCmsController::class, 'create'])->name('hrd.company-guideline.create');
    Route::post("$hcGuidelinePref-store", [HCGACompanyGuidelineCmsController::class, 'store'])->name('hrd.company-guideline.store');
    Route::get("$hcGuidelinePref-edit", [HCGACompanyGuidelineCmsController::class, 'edit'])->name('hrd.company-guideline.edit');
    Route::post("$hcGuidelinePref-update", [HCGACompanyGuidelineCmsController::class, 'update'])->name('hrd.company-guideline.update');
    Route::get("$hcGuidelinePref-detail", [HCGACompanyGuidelineCmsController::class, 'detail'])->name('hrd.company-guideline.detail');
    Route::post("$hcGuidelinePref-delete", [HCGACompanyGuidelineCmsController::class, 'destroy'])->name('hrd.company-guideline.delete');

    // Mobile Corporate Culture & Regulation (Legacy URL redirects to /mobile/guideline*)
    Route::redirect('/company-guideline/mobile', '/mobile/guideline');

    // Performance Management (KPI, OKR, Period, Review, Competency, PIP)
    $hcPerfPref = "$hcPref-performance";

    // 1. Master Periode & Pengaturan Kebijakan
    Route::get("$hcPerfPref-period-index", [HCGAPerformancePeriodController::class, 'index'])->name('hrd.performance.period.index');
    Route::post("$hcPerfPref-period-store", [HCGAPerformancePeriodController::class, 'store'])->name('hrd.performance.period.store');
    Route::post("$hcPerfPref-period-update-status/{id}", [HCGAPerformancePeriodController::class, 'updateStatus'])->name('hrd.performance.period.update-status');
    Route::post("$hcPerfPref-settings-update", [HCGAPerformancePeriodController::class, 'updateSettings'])->name('hrd.performance.settings.update');
    Route::post("$hcPerfPref-dept-pic-store", [HCGAPerformancePeriodController::class, 'storeDeptPic'])->name('hrd.performance.dept-pic.store');
    Route::delete("$hcPerfPref-dept-pic-delete/{id}", [HCGAPerformancePeriodController::class, 'deleteDeptPic'])->name('hrd.performance.dept-pic.delete');

    // 2. Goal Sheet (KPI & OKR)
    Route::get("$hcPerfPref-kpi-index", [HCGAPerformanceKpiController::class, 'index'])->name('hrd.performance.kpi.index');
    Route::get("$hcPerfPref-kpi-data", [HCGAPerformanceKpiController::class, 'data'])->name('hrd.performance.kpi.data');
    Route::get("$hcPerfPref-kpi-new", [HCGAPerformanceKpiController::class, 'create'])->name('hrd.performance.kpi.new');
    Route::post("$hcPerfPref-kpi-new-submit", [HCGAPerformanceKpiController::class, 'store'])->name('hrd.performance.kpi.new-submit');
    Route::get("$hcPerfPref-kpi-edit/{id}", [HCGAPerformanceKpiController::class, 'edit'])->name('hrd.performance.kpi.edit');
    Route::post("$hcPerfPref-kpi-update/{id}", [HCGAPerformanceKpiController::class, 'update'])->name('hrd.performance.kpi.update');
    Route::get("$hcPerfPref-kpi-detail/{id?}", [HCGAPerformanceKpiController::class, 'detail'])->name('hrd.performance.kpi.detail');
    Route::post("$hcPerfPref-kpi-submit-approval/{id}", [HCGAPerformanceKpiController::class, 'submitApproval'])->name('hrd.performance.kpi.submit-approval');
    Route::post("$hcPerfPref-kpi-record-progress/{id}", [HCGAPerformanceKpiController::class, 'recordProgress'])->name('hrd.performance.kpi.record-progress');
    Route::post("$hcPerfPref-kpi-reschedule/{id}", [HCGAPerformanceKpiController::class, 'rescheduleGoal'])->name('hrd.performance.kpi.reschedule');

    // 3. Performance Review & Appraisal Cycles
    Route::get("$hcPerfPref-review-index", [HCGAPerformanceReviewController::class, 'index'])->name('hrd.performance.review.index');
    Route::get("$hcPerfPref-review-data", [HCGAPerformanceReviewController::class, 'data'])->name('hrd.performance.review.data');
    Route::get("$hcPerfPref-review-cycle-new", [HCGAPerformanceReviewController::class, 'createCycle'])->name('hrd.performance.review.cycle-new');
    Route::post("$hcPerfPref-review-cycle-store", [HCGAPerformanceReviewController::class, 'storeCycle'])->name('hrd.performance.review.cycle-store');
    Route::get("$hcPerfPref-review-cycle-edit/{id}", [HCGAPerformanceReviewController::class, 'editCycle'])->name('hrd.performance.review.cycle-edit');
    Route::post("$hcPerfPref-review-cycle-update/{id}", [HCGAPerformanceReviewController::class, 'updateCycle'])->name('hrd.performance.review.cycle-update');
    Route::post("$hcPerfPref-review-cycle-reschedule/{id}", [HCGAPerformanceReviewController::class, 'rescheduleCycle'])->name('hrd.performance.review.cycle-reschedule');

    // 3b. Evaluasi Probation & Kontrak
    Route::get("$hcPerfPref-probation-index", [App\Http\Controllers\HCGA\Performance\PerformanceProbationController::class, 'index'])->name('hrd.performance.probation.index');
    Route::post("$hcPerfPref-probation-initiate/{userId}", [App\Http\Controllers\HCGA\Performance\PerformanceProbationController::class, 'initiateSingleReview'])->name('hrd.performance.probation.initiate');
    Route::post("$hcPerfPref-review-generate/{id}", [HCGAPerformanceReviewController::class, 'generateReviews'])->name('hrd.performance.review.generate');
    Route::get("$hcPerfPref-review-detail/{id?}", [HCGAPerformanceReviewController::class, 'detail'])->name('hrd.performance.review.detail');
    Route::post("$hcPerfPref-review-update-kpi/{id}", [HCGAPerformanceReviewController::class, 'updateKpiRealization'])->name('hrd.performance.review.update-kpi');
    Route::post("$hcPerfPref-review-feedback/{id}", [HCGAPerformanceReviewController::class, 'submitFeedback'])->name('hrd.performance.review.feedback');
    Route::post("$hcPerfPref-review-finalize/{id}", [HCGAPerformanceReviewController::class, 'finalize'])->name('hrd.performance.review.finalize');
    Route::get("$hcPerfPref-review-pdf/{id}", [HCGAPerformanceReviewController::class, 'exportPdf'])->name('hrd.performance.review.pdf');

    // 4. Performance Competency & Soft Skill Versioning
    Route::get("$hcPerfPref-competency-index", [HCGAPerformanceCompetencyController::class, 'index'])->name('hrd.performance.competency.index');
    Route::post("$hcPerfPref-competency-version-draft", [HCGAPerformanceCompetencyController::class, 'createDraftVersion'])->name('hrd.performance.competency.version-draft');
    Route::post("$hcPerfPref-competency-version-publish/{versionId}", [HCGAPerformanceCompetencyController::class, 'publishVersion'])->name('hrd.performance.competency.version-publish');
    Route::post("$hcPerfPref-competency-version-scale/{versionId}", [HCGAPerformanceCompetencyController::class, 'updateVersionScale'])->name('hrd.performance.competency.version-scale');
    Route::post("$hcPerfPref-competency-store", [HCGAPerformanceCompetencyController::class, 'store'])->name('hrd.performance.competency.store');
    Route::post("$hcPerfPref-competency-update/{id}", [HCGAPerformanceCompetencyController::class, 'update'])->name('hrd.performance.competency.update');
    Route::post("$hcPerfPref-competency-toggle/{id}", [HCGAPerformanceCompetencyController::class, 'toggleActive'])->name('hrd.performance.competency.toggle');
    Route::delete("$hcPerfPref-competency-delete/{id}", [HCGAPerformanceCompetencyController::class, 'destroy'])->name('hrd.performance.competency.delete');

    // 5. Performance Improvement Plan (PIP)
    Route::get("$hcPerfPref-pip-index", [HCGAPerformancePipController::class, 'index'])->name('hrd.performance.pip.index');
    Route::get("$hcPerfPref-pip-data", [HCGAPerformancePipController::class, 'data'])->name('hrd.performance.pip.data');
    Route::get("$hcPerfPref-pip-new", [HCGAPerformancePipController::class, 'create'])->name('hrd.performance.pip.new');
    Route::post("$hcPerfPref-pip-store", [HCGAPerformancePipController::class, 'store'])->name('hrd.performance.pip.store');
    Route::get("$hcPerfPref-pip-detail/{id?}", [HCGAPerformancePipController::class, 'detail'])->name('hrd.performance.pip.detail');
    Route::post("$hcPerfPref-pip-action-store/{id}", [HCGAPerformancePipController::class, 'storeAction'])->name('hrd.performance.pip.action-store');
    Route::post("$hcPerfPref-pip-action-status/{actionId}", [HCGAPerformancePipController::class, 'updateActionStatus'])->name('hrd.performance.pip.action-status');
    Route::post("$hcPerfPref-pip-checkin/{id}", [HCGAPerformancePipController::class, 'recordCheckin'])->name('hrd.performance.pip.checkin');
    Route::post("$hcPerfPref-pip-training/{id}", [HCGAPerformancePipController::class, 'assignTraining'])->name('hrd.performance.pip.training');
    Route::post("$hcPerfPref-pip-evaluate/{id}", [HCGAPerformancePipController::class, 'evaluate'])->name('hrd.performance.pip.evaluate');

    $hcAssetPref = "$hcPref-asset";
    Route::get("$hcAssetPref-lists", [HCGAAssetListController::class, 'index']);
    Route::get("$hcAssetPref-lists-data", [HCGAAssetListController::class, 'data']);
    Route::get("$hcAssetPref-lists-new", [HCGAAssetListController::class, 'create']);
    Route::post("$hcAssetPref-lists-new-submit", [HCGAAssetListController::class, 'store']);
    Route::get("$hcAssetPref-lists-detail", [HCGAAssetListController::class, 'detail']);
    Route::post("$hcAssetPref-lists-detail-submit", [HCGAAssetListController::class, 'update']);
    Route::post("$hcAssetPref-lists-stnk-update", [HCGAAssetListController::class, 'updateStnk']);
    Route::post("$hcAssetPref-lists-kir-update", [HCGAAssetListController::class, 'updateKeur']);
    Route::post("$hcAssetPref-lists-photo-upload", [HCGAAssetListController::class, 'uploadPhoto']);
    Route::post("$hcAssetPref-lists-photo-delete", [HCGAAssetListController::class, 'deletePhoto']);
    Route::get("$hcAssetPref-lists-sub-category", [HCGAAssetListController::class, 'subCategory']);
    Route::get("$hcAssetPref-lists-sub-sub-category", [HCGAAssetListController::class, 'subSubCategory']);
    Route::post("$hcAssetPref-lists-new-from-po", [HCGAAssetListController::class, 'getDataFromPO']);
    Route::post("$hcAssetPref-lists-new-get-wh", [HCGAAssetListController::class, 'getDataFromWH']);
    Route::get("$hcAssetPref-lists-qr-image", [HCGAAssetListController::class, 'qrImage']);
    Route::match(['get', 'post'], "$hcAssetPref-lists-qr-print", [HCGAAssetListController::class, 'qrPrint']);

    // Vehicle Management: Master Kendaraan + Reminder STNK & KEUR + Pajak
    $hcVehMgmtPref = "$hcPref-vehicle-management";
    Route::get("$hcVehMgmtPref-index", [HCGAVehicleManagementController::class, 'index']);
    Route::get("$hcVehMgmtPref-data", [HCGAVehicleManagementController::class, 'data']);
    Route::get("$hcVehMgmtPref-reminders", [HCGAVehicleManagementController::class, 'reminders']);
    Route::post("$hcVehMgmtPref-sync-reminders", [HCGAVehicleManagementController::class, 'syncReminders']);
    Route::get("$hcVehMgmtPref-email-preview", [HCGAVehicleManagementController::class, 'previewEmailReminder']);
    Route::post("$hcVehMgmtPref-send-email-reminders", [HCGAVehicleManagementController::class, 'sendEmailReminders']);
    Route::get("$hcVehMgmtPref-tax-requests", [HCGAVehicleManagementController::class, 'taxRequests']);
    Route::post("$hcVehMgmtPref-tax-store", [HCGAVehicleManagementController::class, 'storeTaxRequest']);
    Route::post("$hcVehMgmtPref-tax-approval", [HCGAVehicleManagementController::class, 'approveTaxRequest']);
    Route::post("$hcVehMgmtPref-tax-force-approve", [HCGAVehicleManagementController::class, 'forceApproveTaxRequest']);
    Route::post("$hcVehMgmtPref-tax-resubmit", [HCGAVehicleManagementController::class, 'resubmitTaxRequest']);
    Route::post("$hcVehMgmtPref-tax-pay", [HCGAVehicleManagementController::class, 'payTaxRequest']);
    Route::get("$hcVehMgmtPref-tax-voucher", [HCGAVehicleManagementController::class, 'printTaxVoucher']);
    Route::post("$hcVehMgmtPref-fleet-approval", [HCGAVehicleManagementController::class, 'approveFleetVehicle']);

    // Asset Maintenance Schedule (Perawatan Aset)
    $hcMaintSchedPref = "$hcPref-asset-fixing-schedule";
    Route::get("$hcMaintSchedPref", [HCGAAssetMaintenanceScheduleController::class, 'index']);
    Route::post("$hcMaintSchedPref-store", [HCGAAssetMaintenanceScheduleController::class, 'store']);
    Route::post("$hcMaintSchedPref-approval", [HCGAAssetMaintenanceScheduleController::class, 'approval']);
    Route::post("$hcMaintSchedPref-resubmit", [HCGAAssetMaintenanceScheduleController::class, 'resubmit']);
    Route::post("$hcMaintSchedPref-confirm", [HCGAAssetMaintenanceScheduleController::class, 'confirmSchedule']);
    Route::post("$hcMaintSchedPref-start", [HCGAAssetMaintenanceScheduleController::class, 'startExecution']);
    Route::post("$hcMaintSchedPref-complete", [HCGAAssetMaintenanceScheduleController::class, 'completeExecution']);

    // Unified Asset Ticketing & Lifecycle Hub (Kerusakan, Pengadaan, Pemindahan, Pemusnahan)
    $hcAssetTicketPref = "$hcPref-asset-ticketing";
    Route::get("$hcAssetTicketPref-index", [HCGAAssetTicketingController::class, 'index']);
    Route::get("$hcAssetTicketPref-data", [HCGAAssetTicketingController::class, 'data']);
    Route::post("$hcAssetTicketPref-store", [HCGAAssetTicketingController::class, 'store']);
    Route::post("$hcAssetTicketPref-escalate", [HCGAAssetTicketingController::class, 'escalate']);
    Route::get("$hcAssetTicketPref-detail", [HCGAAssetTicketingController::class, 'detail']);

    // Finance Approval & Voucher (Human Resources & GA)
    Route::get('finance-hr-approval-index', [FinanceApprovalController::class, 'index']);
    Route::get('finance-hr-approval-data', [FinanceApprovalController::class, 'data']);
    Route::get('finance-hr-approval-detail', [FinanceApprovalController::class, 'detail']);
    Route::get('finance-hr-approval-workflow-detail', [FinanceApprovalController::class, 'workflowDetail']);
    Route::post('finance-hr-approval-workflow-act', [FinanceApprovalController::class, 'actWorkflow']);
    Route::post('finance-hr-approval-maintenance-confirm', [FinanceApprovalController::class, 'confirmMaintenanceVoucher']);
    Route::post('finance-hr-approval-tax-pay', [FinanceApprovalController::class, 'payVehicleTaxVoucher']);
    Route::post('finance-hr-approval-ga-pay', [FinanceApprovalController::class, 'payGaVoucher']);

    // Vehicle Operations: Logbook & Fuel Tracking (Controller based)
    $vehOpsPref = "$hcPref-vehicle-operations";
    Route::get("$vehOpsPref", [HCGAVehicleOperationsController::class, 'index']);
    Route::get("$vehOpsPref-logbook-data", [HCGAVehicleOperationsController::class, 'logbookData']);
    Route::get("$vehOpsPref-fuel-data", [HCGAVehicleOperationsController::class, 'fuelData']);
    Route::get("$vehOpsPref-kpi-data", [HCGAVehicleOperationsController::class, 'kpiData']);
    Route::get("$vehOpsPref-vehicle-info", [HCGAVehicleOperationsController::class, 'vehicleInfo']);
    Route::post("$vehOpsPref-logbook-submit", [HCGAVehicleOperationsController::class, 'storeLogbook']);
    Route::post("$vehOpsPref-logbook-finish", [HCGAVehicleOperationsController::class, 'finishLogbook']);
    Route::post("$vehOpsPref-logbook-approval", [HCGAVehicleOperationsController::class, 'approveLogbook']);
    Route::post("$vehOpsPref-logbook-delete", [HCGAVehicleOperationsController::class, 'deleteLogbook']);
    Route::post("$vehOpsPref-fuel-submit", [HCGAVehicleOperationsController::class, 'storeFuel']);
    Route::post("$vehOpsPref-fuel-delete", [HCGAVehicleOperationsController::class, 'deleteFuel']);
    Route::get("$vehOpsPref-export-logbook", [HCGAVehicleOperationsController::class, 'exportLogbook']);
    Route::get("$vehOpsPref-export-fuel", [HCGAVehicleOperationsController::class, 'exportFuel']);
    Route::get("/xml-vehicle-logbook", [HCGAVehicleOperationsController::class, 'logbookData']);
    Route::get("/xml-vehicle-fuel", [HCGAVehicleOperationsController::class, 'fuelData']);

    // -- General Affairs: Ticketing & Work Orders --
    $gaPref = "$hcPref-ga";
    Route::get("$gaPref-ticket-index", [HCGAGaTicketController::class, 'index']);
    Route::get("$gaPref-ticket-data", [HCGAGaTicketController::class, 'data']);
    Route::get("$gaPref-ticket-create", [HCGAGaTicketController::class, 'create']);
    Route::post("$gaPref-ticket-submit", [HCGAGaTicketController::class, 'store']);
    Route::get("$gaPref-ticket-detail", [HCGAGaTicketController::class, 'detail']);
    Route::post("$gaPref-ticket-triage", [HCGAGaTicketController::class, 'triage']);
    Route::post("$gaPref-ticket-assign", [HCGAGaTicketController::class, 'assign']);
    Route::post("$gaPref-ticket-status", [HCGAGaTicketController::class, 'transition']);
    Route::post("$gaPref-ticket-comment", [HCGAGaTicketController::class, 'comment']);
    Route::get("$gaPref-ticket-options", [HCGAGaTicketController::class, 'categoryOptionsJson']);
    Route::get("$gaPref-my-assignment-index", [HCGAGaTicketController::class, 'myAssignments']);
    Route::get("$gaPref-my-assignment-data", [HCGAGaTicketController::class, 'myAssignmentData']);
    Route::get("$gaPref-ticket-qr", [HCGAGaTicketController::class, 'qr']);
    Route::post("$gaPref-ticket-sla-scan", [HCGAGaTicketController::class, 'slaScan']);
    Route::post("$gaPref-ticket-verify", [HCGAGaTicketController::class, 'verifyGa']);
    Route::post("$gaPref-ticket-resubmit-dept", [HCGAGaTicketController::class, 'resubmitDeptHead']);
    Route::post("$gaPref-ticket-approval-sync", [HCGAGaTicketController::class, 'syncApproval']);
    Route::post("$gaPref-ticket-voucher-create", [HCGAGaTicketController::class, 'createVoucher']);
    Route::get("$gaPref-ticket-voucher-print", [HCGAGaTicketController::class, 'printVoucher']);
    Route::get("$gaPref-ticket-attachment", [HCGAGaTicketController::class, 'downloadAttachment']);

    // -- IT Support & Helpdesk (Preventive & Corrective Ticketing) --
    $itPref = "$hcPref-it";
    Route::get("$itPref-ticket-index", [HCGAGaItTicketController::class, 'index']);
    Route::get("$itPref-ticket-data", [HCGAGaItTicketController::class, 'data']);
    Route::get("$itPref-ticket-summary", [HCGAGaItTicketController::class, 'summary']);
    Route::get("$itPref-ticket-create", [HCGAGaItTicketController::class, 'create']);
    Route::post("$itPref-ticket-submit", [HCGAGaItTicketController::class, 'store']);
    Route::get("$itPref-ticket-detail", [HCGAGaItTicketController::class, 'detail']);
    Route::post("$itPref-ticket-status", [HCGAGaItTicketController::class, 'transition']);
    Route::post("$itPref-ticket-assign", [HCGAGaItTicketController::class, 'assign']);
    Route::post("$itPref-ticket-comment", [HCGAGaItTicketController::class, 'comment']);
    Route::post("$itPref-ticket-escalate", [HCGAGaItTicketController::class, 'escalate']);
    Route::post("$itPref-ticket-feedback", [HCGAGaItTicketController::class, 'feedback']);
    Route::post("$itPref-ticket-device-handover", [HCGAGaItTicketController::class, 'handoverDevice']);
    Route::post("$itPref-ticket-device-pr", [HCGAGaItTicketController::class, 'escalateDevicePr']);
    Route::post("$itPref-ticket-approval-sync", [HCGAGaItTicketController::class, 'syncApproval']);
    Route::get("$itPref-ticket-kb-search", [HCGAGaItTicketController::class, 'kbSearch']);
    Route::get("$itPref-ticket-attachment", [HCGAGaItTicketController::class, 'downloadAttachment']);
    Route::get("$itPref-my-assignment-index", [HCGAGaItTicketController::class, 'myAssignments']);
    Route::get("$itPref-my-assignment-data", [HCGAGaItTicketController::class, 'myAssignmentData']);
    Route::get("$itPref-category-index", [HCGAGaItTicketCategoryController::class, 'index']);
    Route::get("$itPref-category-data", [HCGAGaItTicketCategoryController::class, 'categoryData']);
    Route::get("$itPref-subcategory-data", [HCGAGaItTicketCategoryController::class, 'subcategoryData']);
    Route::post("$itPref-category-save", [HCGAGaItTicketCategoryController::class, 'saveCategory']);
    Route::post("$itPref-subcategory-save", [HCGAGaItTicketCategoryController::class, 'saveSubcategory']);
    Route::post("$itPref-category-deactivate", [HCGAGaItTicketCategoryController::class, 'deactivate']);
    Route::get("$itPref-category-options", [HCGAGaItTicketCategoryController::class, 'options']);

    // -- IT Maintenance Plans, Work Orders, Spare Parts & Notification Settings --
    Route::get("$itPref-maintenance-plan-data", [HCGAGaItMaintenanceController::class, 'planData']);
    Route::get("$itPref-maintenance-plan-create", [HCGAGaItMaintenanceController::class, 'planCreate']);
    Route::get("$itPref-maintenance-plan-detail", [HCGAGaItMaintenanceController::class, 'planDetail']);
    Route::post("$itPref-maintenance-plan-save", [HCGAGaItMaintenanceController::class, 'planSave']);
    Route::post("$itPref-maintenance-plan-run", [HCGAGaItMaintenanceController::class, 'planRun']);
    Route::get("$itPref-supervisor-options", [HCGAGaItMaintenanceController::class, 'supervisorOptions']);
    Route::get("$itPref-wo-data", [HCGAGaItMaintenanceController::class, 'woData']);
    Route::get("$itPref-wo-create", [HCGAGaItMaintenanceController::class, 'woCreate']);
    Route::post("$itPref-wo-store", [HCGAGaItMaintenanceController::class, 'woStore']);
    Route::get("$itPref-wo-detail", [HCGAGaItMaintenanceController::class, 'woDetail']);
    Route::post("$itPref-wo-transition", [HCGAGaItMaintenanceController::class, 'woTransition']);
    Route::post("$itPref-wo-checklist-save", [HCGAGaItMaintenanceController::class, 'woChecklistSave']);
    Route::post("$itPref-wo-verify", [HCGAGaItMaintenanceController::class, 'woVerify']);
    Route::get("$itPref-wo-supplies-search", [HCGAGaItMaintenanceController::class, 'suppliesSearch']);
    Route::get("$itPref-product-code-search", [HCGAGaItMaintenanceController::class, 'productCodeSearch']);
    Route::post("$itPref-wo-sparepart-consume", [HCGAGaItMaintenanceController::class, 'sparepartConsume']);
    Route::post("$itPref-wo-sparepart-pr", [HCGAGaItMaintenanceController::class, 'sparepartPr']);
    Route::post("$itPref-wo-sparepart-receive", [HCGAGaItMaintenanceController::class, 'sparepartReceive']);
    Route::get("$itPref-asset-history-data", [HCGAGaItMaintenanceController::class, 'assetHistoryData']);
    Route::get("$itPref-wo-evidence-download", [HCGAGaItMaintenanceController::class, 'downloadEvidence']);
    Route::get("$itPref-notify-settings-get", [HCGAGaItMaintenanceController::class, 'notifySettingsGet']);
    Route::post("$itPref-notify-settings-save", [HCGAGaItMaintenanceController::class, 'notifySettingsSave']);
    Route::post("$itPref-notify-settings-test", [HCGAGaItMaintenanceController::class, 'notifySettingsTest']);

    Route::get("$gaPref-work-order-index", [HCGAGaWorkOrderController::class, 'index']);
    Route::get("$gaPref-work-order-data", [HCGAGaWorkOrderController::class, 'data']);
    Route::get("$gaPref-work-order-create", [HCGAGaWorkOrderController::class, 'create']);
    Route::post("$gaPref-work-order-submit", [HCGAGaWorkOrderController::class, 'store']);
    Route::get("$gaPref-work-order-detail", [HCGAGaWorkOrderController::class, 'detail']);
    Route::post("$gaPref-work-order-status", [HCGAGaWorkOrderController::class, 'transition']);
    Route::post("$gaPref-work-order-approval-submit", [HCGAGaWorkOrderController::class, 'submitApproval']);
    Route::post("$gaPref-work-order-approval-sync", [HCGAGaWorkOrderController::class, 'syncApproval']);
    Route::post("$gaPref-work-order-cost-add", [HCGAGaWorkOrderController::class, 'addCost']);
    Route::post("$gaPref-work-order-voucher-create", [HCGAGaWorkOrderController::class, 'createVoucher']);

    Route::get("$gaPref-ticket-master-index", [HCGAGaTicketMasterController::class, 'index']);
    Route::get("$gaPref-ticket-master-category-data", [HCGAGaTicketMasterController::class, 'categoryData']);
    Route::post("$gaPref-ticket-master-category-save", [HCGAGaTicketMasterController::class, 'saveCategory']);
    Route::post("$gaPref-ticket-master-category-delete", [HCGAGaTicketMasterController::class, 'deleteCategory']);
    Route::get("$gaPref-ticket-master-sla-data", [HCGAGaTicketMasterController::class, 'slaData']);
    Route::post("$gaPref-ticket-master-sla-save", [HCGAGaTicketMasterController::class, 'saveSla']);
    Route::get("$gaPref-ticket-master-team-data", [HCGAGaTicketMasterController::class, 'teamData']);
    Route::post("$gaPref-ticket-master-team-save", [HCGAGaTicketMasterController::class, 'saveTeam']);
    Route::get("$gaPref-ticket-master-member-data", [HCGAGaTicketMasterController::class, 'memberData']);
    Route::post("$gaPref-ticket-master-member-save", [HCGAGaTicketMasterController::class, 'saveMember']);
    Route::post("$gaPref-ticket-master-member-delete", [HCGAGaTicketMasterController::class, 'deleteMember']);
    Route::get("$gaPref-ticket-master-routing-data", [HCGAGaTicketMasterController::class, 'routingData']);
    Route::post("$gaPref-ticket-master-routing-save", [HCGAGaTicketMasterController::class, 'saveRouting']);
    Route::get("$gaPref-ticket-master-options", [HCGAGaTicketMasterController::class, 'options']);

    Route::get("$gaPref-qr-point-index", [HCGAGaQrPointController::class, 'index']);
    Route::get("$gaPref-qr-point-data", [HCGAGaQrPointController::class, 'data']);
    Route::post("$gaPref-qr-point-save", [HCGAGaQrPointController::class, 'save']);
    Route::post("$gaPref-qr-point-delete", [HCGAGaQrPointController::class, 'delete']);
    Route::get("$gaPref-qr-point-image", [HCGAGaQrPointController::class, 'image']);
    Route::get("$gaPref-qr-point-print", [HCGAGaQrPointController::class, 'printSheet']);

    // -- General Affairs: Inventory Phase 1 --
    Route::get("$gaPref-inventory-low-stock", [HCGAGaInventoryController::class, 'lowStockIndex']);
    Route::get("$gaPref-inventory-low-stock-data", [HCGAGaInventoryController::class, 'lowStockData']);
    Route::get("$gaPref-inventory-minimum-stock", [HCGAGaInventoryController::class, 'minimumStockIndex']);
    Route::get("$gaPref-inventory-minimum-stock-data", [HCGAGaInventoryController::class, 'minimumStockData']);
    Route::post("$gaPref-inventory-minimum-stock-save", [HCGAGaInventoryController::class, 'saveMinimumStock']);
    Route::get("$gaPref-inventory-ledger", [HCGAGaInventoryController::class, 'ledgerIndex']);
    Route::get("$gaPref-inventory-ledger-data", [HCGAGaInventoryController::class, 'ledgerData']);
    Route::post("$gaPref-inventory-opening-backfill", [HCGAGaInventoryController::class, 'backfillOpening']);
    Route::get("$gaPref-inventory-cutoff", [HCGAGaInventoryController::class, 'cutoffIndex']);
    Route::get("$gaPref-inventory-cutoff-data", [HCGAGaInventoryController::class, 'cutoffData']);
    Route::get("$gaPref-inventory-ytd", [HCGAGaInventoryController::class, 'ytdIndex']);
    Route::get("$gaPref-inventory-ytd-data", [HCGAGaInventoryController::class, 'ytdData']);
    Route::post("$gaPref-inventory-request-reversal", [HCGAGaInventoryController::class, 'reverseStockRequest']);
    Route::post("$gaPref-inventory-request-handover", [HCGAGaInventoryController::class, 'confirmHandover']);
    Route::get("$gaPref-inventory-transfer-stock", [HCGAGaInventoryController::class, 'transferStockIndex']);
    Route::post("$gaPref-inventory-transfer-stock-save", [HCGAGaInventoryController::class, 'transferStockSave']);
    Route::get("$gaPref-inventory-reusable", [HCGAGaInventoryController::class, 'reusableIndex']);
    Route::get("$gaPref-inventory-reusable-unit-data", [HCGAGaInventoryController::class, 'reusableUnitData']);
    Route::get("$gaPref-inventory-reusable-loan-data", [HCGAGaInventoryController::class, 'reusableLoanData']);
    Route::post("$gaPref-inventory-reusable-unit-save", [HCGAGaInventoryController::class, 'reusableSaveUnit']);
    Route::post("$gaPref-inventory-reusable-loan-save", [HCGAGaInventoryController::class, 'reusableSaveLoan']);
    Route::post("$gaPref-inventory-reusable-return-save", [HCGAGaInventoryController::class, 'reusableSaveReturn']);
    Route::get("$gaPref-inventory-adjustment", [HCGAGaInventoryController::class, 'adjustmentIndex']);
    Route::get("$gaPref-inventory-adjustment-data", [HCGAGaInventoryController::class, 'adjustmentData']);
    Route::post("$gaPref-inventory-adjustment-save", [HCGAGaInventoryController::class, 'saveAdjustment']);
    Route::post("$gaPref-inventory-generate-pr", [HCGAGaInventoryController::class, 'generatePurchaseRequestFromLowStock']);

    // -- General Affairs: Room Booking --
    Route::get("$gaPref-room-booking-index", [HCGAGaRoomBookingController::class, 'index']);
    Route::get("$gaPref-room-data", [HCGAGaRoomBookingController::class, 'roomData']);
    Route::get("$gaPref-room-booking-data", [HCGAGaRoomBookingController::class, 'bookingData']);
    Route::post("$gaPref-room-save", [HCGAGaRoomBookingController::class, 'saveRoom']);
    Route::post("$gaPref-room-booking-save", [HCGAGaRoomBookingController::class, 'saveBooking']);
    Route::post("$gaPref-room-booking-cancel", [HCGAGaRoomBookingController::class, 'cancelBooking']);

    // -- General Affairs: Security & Visitor Management --
    Route::get("$gaPref-security-index", [HCGAGaSecurityController::class, 'index']);
    Route::get("$gaPref-security-visitor-data", [HCGAGaSecurityController::class, 'visitorData']);
    Route::post("$gaPref-security-visitor-entry", [HCGAGaSecurityController::class, 'saveVisitorEntry']);
    Route::post("$gaPref-security-visitor-exit", [HCGAGaSecurityController::class, 'saveVisitorExit']);
    Route::get("$gaPref-security-incident-data", [HCGAGaSecurityController::class, 'incidentData']);
    Route::post("$gaPref-security-incident-save", [HCGAGaSecurityController::class, 'saveIncident']);
    Route::post("$gaPref-security-incident-resolve", [HCGAGaSecurityController::class, 'resolveIncident']);
    Route::post("$gaPref-security-incident-ticket", [HCGAGaSecurityController::class, 'createFollowUpTicket']);

    // -- General Affairs: Cleaning Management --
    Route::get("$gaPref-cleaning-index", [HCGAGaCleaningController::class, 'index']);
    Route::get("$gaPref-cleaning-area-data", [HCGAGaCleaningController::class, 'areaData']);
    Route::post("$gaPref-cleaning-area-save", [HCGAGaCleaningController::class, 'saveArea']);
    Route::get("$gaPref-cleaning-schedule-data", [HCGAGaCleaningController::class, 'scheduleData']);
    Route::post("$gaPref-cleaning-schedule-save", [HCGAGaCleaningController::class, 'saveSchedule']);
    Route::post("$gaPref-cleaning-generate-tasks", [HCGAGaCleaningController::class, 'generateTasks']);
    Route::get("$gaPref-cleaning-task-data", [HCGAGaCleaningController::class, 'taskData']);
    Route::get("$gaPref-cleaning-task-checklist-template", [HCGAGaCleaningController::class, 'taskChecklistTemplate']);
    Route::post("$gaPref-cleaning-task-start", [HCGAGaCleaningController::class, 'startTask']);
    Route::post("$gaPref-cleaning-task-complete", [HCGAGaCleaningController::class, 'completeTask']);
    Route::get("$gaPref-cleaning-inspection-data", [HCGAGaCleaningController::class, 'inspectionData']);
    Route::get("$gaPref-cleaning-inspection-detail", [HCGAGaCleaningController::class, 'inspectionDetail']);
    Route::post("$gaPref-cleaning-inspection-save", [HCGAGaCleaningController::class, 'saveInspection']);
    Route::post("$gaPref-cleaning-reinspection-save", [HCGAGaCleaningController::class, 'saveReinspection']);
    Route::get("$gaPref-cleaning-area-qr-image", [HCGAGaCleaningController::class, 'areaQrImage']);
    Route::get("$gaPref-cleaning-area-print-qr", [HCGAGaCleaningController::class, 'printAreaQr']);

//             // Tambahkan rute ini di routes/web.php
//         Route::get('/purchase-request-list', function () {
//             return view('procurement.purchase-request-list');
//         });

//     Route::get('/xml-purchase-request-list', function () {
//     return response()->view('procurement.xml.purchase-request-list-xml', [], 200)
//                      ->header('Content-Type', 'text/xml');
// });

Route::get('/procurement-dashboard', [ProcurementController::class, 'dashboardProcurement']);

// Halaman Utama Master Product List
Route::get('/product-list', [ProcurementController::class, 'productList']);
Route::post('procurement-generate-po', [ProcurementController::class, 'generatePO']);

// Endpoint XML untuk DHTMLX Grid Master Produk
Route::get('/xml-product-list', [ProcurementController::class, 'xmlProductList']);
Route::post('/product-store', [ProcurementController::class, 'storeProduct']);
Route::get('/product-export-excel', [ProcurementController::class, 'exportProductExcel']);
// Mengambil detail produk untuk form Edit (AJAX)
Route::get('/product-edit/{id}', [ProcurementController::class, 'editProduct']);

// Menyimpan perubahan data produk (Update)
Route::post('/product-update/{id}', [ProcurementController::class, 'updateProduct']);

// Route untuk memproses penyimpanan Quotation / Penawaran Vendor
Route::post('qtn-store', [ProcurementController::class, 'storeQuotation']);
Route::get('vendor-comparison-matrix', [ProcurementController::class, 'vendorComparisonMatrix']);

Route::get('rfq-print', [ProcurementController::class, 'printRFQ']);


// ==================== MASTER SUPPLIER ====================
Route::get('/supplier-list', [SupplierController::class, 'supplierList']);
Route::get('/xml-supplier-list', [SupplierController::class, 'xmlSupplierList']);
Route::post('/supplier-store', [SupplierController::class, 'storeSupplier']);
Route::get('/supplier-edit/{id}', [SupplierController::class, 'editSupplier']);
Route::post('/supplier-update/{id}', [SupplierController::class, 'updateSupplier']);


    // 1. Route List PR
Route::get('/purchase-request-list', function () {
    return view('humanresources.procurement.purchase-request-list');
});

// 2. Route XML List PR
Route::get('/xml-purchase-request-list', function () {
    return response()->view('humanresources.procurement.xml.purchase-request-list-xml', [], 200)
                     ->header('Content-Type', 'text/xml');
});

// Detail PR Pending (Dimuat via AJAX LoadM ke dalam PRDiv)
Route::get('/purchase-request-detail', [ProcurementController::class, 'detailPR']);

Route::get('/purchase-request-detail-pending', [ProcurementController::class, 'detailPRPending']);
Route::post('/purchase-request-update', [ProcurementController::class, 'updatePR']);

// Proses Update Status Approval (Approve / Reject)
Route::post('/purchase-request-approve', [ProcurementController::class, 'approvePR']);
// Detail PR Approved
Route::get('/purchase-request-detail-approved', [ProcurementController::class, 'detailPRApproved']);


Route::middleware(['auth'])->group(function () {
    Route::get('/approval-purchase-request', [ProcurementController::class, 'approvalPRInbox'])
        ->name('procurement.pr.approval.inbox');

    Route::get('/approval-purchase-request/detail/{taskId}', [ProcurementController::class, 'getApprovalPRDetail'])
        ->name('procurement.pr.approval.detail');

    Route::post('/approval-purchase-request/action', [ProcurementController::class, 'processPRApprovalAction'])
        ->name('procurement.pr.approval.action');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/approval-purchase-order', [ProcurementController::class, 'approvalPOInbox'])
        ->name('procurement.po.approval.inbox');

    Route::get('/approval-purchase-order/detail/{taskId}', [ProcurementController::class, 'getApprovalPODetail'])
        ->name('procurement.po.approval.detail');

    Route::post('/approval-purchase-order/action', [ProcurementController::class, 'processPOApprovalAction'])
        ->name('procurement.po.approval.action');
});



// Proses Lanjut ke RFQ dari PR Approved

Route::post('purchase-request-to-rfq', [App\Http\Controllers\ProcurementController::class, 'convertToRFQ']);

// Menggunakan Controller untuk Form, AJAX, dan Store
Route::get('/purchase-request-create', [ProcurementController::class, 'createPR']);
Route::get('/get-material-detail', [ProcurementController::class, 'getMaterialDetail']);
Route::post('/purchase-request-store', [ProcurementController::class, 'storePR']);

// Halaman & Data Outstanding PO
Route::get('po-outstanding-list', [ProcurementController::class, 'outstandingPOIndex']);
Route::get('xml-outstanding-po-list', [ProcurementController::class, 'xmlOutstandingPO']);
Route::post('generate-split-po', [ProcurementController::class, 'generateSplitPO']);
Route::post('cancel-po', [ProcurementController::class, 'cancelPO']);

Route::post('po-approve', [ProcurementController::class, 'approvePO']);
Route::post('po-delivery', [ProcurementController::class, 'deliveryPO']);
Route::post('po-receive', [ProcurementController::class, 'receivePO']);

Route::get('po-detail', [ProcurementController::class, 'detailPO']);
Route::get('po-print', [ProcurementController::class, 'printPO']);
Route::get('print-pr', [ProcurementController::class, 'printPR']);

Route::get('goods-received-list', [ProcurementController::class, 'goodsReceivedIndex']);
Route::get('xml-goods-received-list', [ProcurementController::class, 'xmlGoodsReceivedList']);
Route::get('goods-received-detail', [ProcurementController::class, 'detailGoodsReceived']);

Route::post('/approval-purchase-request/grant-exception', [ProcurementController::class, 'grantSelfApprovalException'])
    ->name('procurement.pr.approval.grant_exception');




    // -- General email settings (SMTP, sender, recipients, test, log) --
    $creEmailSettingsPref = "credential-email-settings";
    Route::get("$creEmailSettingsPref-index", [HCGAEmailSettingsController::class, 'index']);
    Route::post("$creEmailSettingsPref-save", [HCGAEmailSettingsController::class, 'save']);
    Route::post("$creEmailSettingsPref-recipient-save", [HCGAEmailSettingsController::class, 'recipientSave']);
    Route::post("$creEmailSettingsPref-recipient-toggle", [HCGAEmailSettingsController::class, 'recipientToggle']);
    Route::post("$creEmailSettingsPref-recipient-delete", [HCGAEmailSettingsController::class, 'recipientDelete']);
    Route::post("$creEmailSettingsPref-test", [HCGAEmailSettingsController::class, 'test']);

    // -- HCGA Exit Clearance & Resignation Workflow --
    Route::get("$hcPref-exit-clearance-index", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'index'])->name('hrd-exit-clearance-index');
    Route::get("$hcPref-exit-clearance-resignation-create", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'createResignation'])->name('hrd-exit-clearance-resignation-create');
    Route::post("$hcPref-exit-clearance-resignation-store", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'storeResignation'])->name('hrd-exit-clearance-resignation-store');
    Route::post("$hcPref-exit-clearance-resignation/{id}/approve", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'approveResignation'])->name('hrd-exit-clearance-resignation-approve');
    Route::post("$hcPref-exit-clearance-resignation/{id}/reject", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'rejectResignation'])->name('hrd-exit-clearance-resignation-reject');
    Route::get("$hcPref-exit-clearance-form/{id}", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'formClearance'])->name('hrd-exit-clearance-form');
    Route::post("$hcPref-exit-clearance-form/{id}/submit", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'submitClearance'])->name('hrd-exit-clearance-form-submit');
    Route::get("$hcPref-exit-clearance-view/{id}", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'viewClearance'])->name('hrd-exit-clearance-view');
    Route::post("$hcPref-exit-clearance-interview/{id}/save", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'recordInterview'])->name('hrd-exit-clearance-interview-save');
    Route::post("$hcPref-exit-clearance-manager/{id}/approve", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'approveByManager'])->name('hrd-exit-clearance-manager-approve');
    Route::post("$hcPref-exit-clearance-hcga/{id}/verify", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'verifyHcga'])->name('hrd-exit-clearance-hcga-verify');
    Route::get("$hcPref-exit-clearance-pdf/{id}", [\App\Http\Controllers\HCGA\ExitClearanceController::class, 'downloadPdf'])->name('hrd-exit-clearance-download-pdf');

    // ==========================================
    // MODUL SURAT PERINGATAN (DISCIPLINARY SANCTION - FR/HCGA/10-00)
    // ==========================================
    Route::get("$hcPref-disciplinary-sanction-index", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'index'])->name('hrd-disciplinary-sanction-index');
    Route::get("$hcPref-disciplinary-sanction-create", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'create'])->name('hrd-disciplinary-sanction-create');
    Route::post("$hcPref-disciplinary-sanction-store", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'store'])->name('hrd-disciplinary-sanction-store');
    Route::get("$hcPref-disciplinary-sanction-detail/{id}", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'detail'])->name('hrd-disciplinary-sanction-detail');
    Route::get("$hcPref-disciplinary-sanction-review/{id}", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'review'])->name('hrd-disciplinary-sanction-review');
    Route::post("$hcPref-disciplinary-sanction-review/{id}/process", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'processReview'])->name('hrd-disciplinary-sanction-review-process');
    Route::post("$hcPref-disciplinary-sanction-commitment/{id}/sign", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'signCommitment'])->name('hrd-disciplinary-sanction-commitment-sign');
    Route::post("$hcPref-disciplinary-sanction-document/{id}/upload", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'uploadDocument'])->name('hrd-disciplinary-sanction-document-upload');
    Route::get("$hcPref-disciplinary-sanction-pdf/{id}", [\App\Http\Controllers\HCGA\DisciplinarySanctionController::class, 'downloadPdf'])->name('hrd-disciplinary-sanction-download-pdf');

    // ==========================================
    // MOBILE PORTAL LANDING PAGE, DASHBOARD & SANCTUM SESSION MANAGER
    // ==========================================
    Route::prefix('mobile')->middleware(['active.user', 'mobile.security'])->group(function () {
        Route::get('/', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'dashboard'])->name('mobile.home');
        Route::get('/dashboard', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'dashboard'])->name('mobile.dashboard');
        Route::get('/ess', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'ess'])->name('mobile.ess');
        Route::get('/ess/correction', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'essCorrection'])->name('mobile.ess.correction');
        Route::get('/ess/overtime', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'essOvertime'])->name('mobile.ess.overtime');
        Route::get('/ess/shift-exchange', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'essShiftExchange'])->name('mobile.ess.shift-exchange');
        Route::get('/sessions', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'sessions'])->name('mobile.sessions');
        Route::post('/sessions/{id}/revoke', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'revokeSession'])->name('mobile.sessions.revoke');
        Route::post('/sessions/revoke-all', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'revokeAllSessions'])->name('mobile.sessions.revoke-all');
        Route::post('/logout', [\App\Http\Controllers\HCGA\MobilePortalController::class, 'logout'])->name('mobile.logout');

    //     Route::get('/mobile/procurement', [\App\Http\Controllers\ProcurementController::class, 'outstandingPOIndex'])
    // ->name('procurement.mobile.index');




    // ==========================================
        //Khusus Mobile Procurement

    // ==========================================
            Route::get('/procurement', function () {
            $user = \Illuminate\Support\Facades\Auth::user();
            return view('humanresources.procurement.mobile-index', compact('user'));
        })->name('procurement.mobile.index');

            Route::get('/mobile-pr-create', [\App\Http\Controllers\ProcurementController::class, 'mobileCreatePR'])
    ->name('procurement.mobile.pr.create');

    Route::get('/procurement/pr/edit', [\App\Http\Controllers\ProcurementController::class, 'mobileEditPRList'])
    ->name('procurement.mobile.pr.edit.list');

Route::get('/procurement/pr/{id}/edit', [\App\Http\Controllers\ProcurementController::class, 'mobileEditPR'])
    ->where('id', '[0-9]+')
    ->name('procurement.mobile.pr.edit');

    Route::get('/procurement/pr/approval', [\App\Http\Controllers\ProcurementController::class, 'mobileApprovalPR'])
    ->name('procurement.mobile.pr.approval');

    Route::get('/procurement/pr/tracking', [\App\Http\Controllers\ProcurementController::class, 'mobileTrackingPR'])
    ->name('procurement.mobile.pr.tracking');


    Route::get('/procurement/po/good-received', [\App\Http\Controllers\ProcurementController::class, 'mobileGoodReceivedPO'])
    ->name('procurement.po.good-received');

    //===============================================

        // Unified /mobile/* Module Routes
        Route::get('/approval', [HCGAApprovalInboxController::class, 'mobileIndex'])->name('approval.mobile.index');
        Route::get('/approval/{id}', [HCGAApprovalInboxController::class, 'mobileDetail'])
            ->where('id', '[0-9]+')
            ->name('approval.mobile.detail');

        Route::prefix('attendance')->group(function () {
            Route::get('/', [\App\Http\Controllers\HCGA\AttendancesController::class, 'mobileIndex'])->name('attendance.mobile.index');
            Route::get('/location', [\App\Http\Controllers\HCGA\AttendancesController::class, 'mobileLocation'])->name('attendance.mobile.location');
            Route::get('/selfie', [\App\Http\Controllers\HCGA\AttendancesController::class, 'mobileSelfie'])->name('attendance.mobile.selfie');
            Route::get('/timesheet', [\App\Http\Controllers\HCGA\AttendancesController::class, 'mobileTimesheet'])->name('attendance.mobile.timesheet');
            Route::get('/leave', [\App\Http\Controllers\HCGA\AttendancesController::class, 'mobileLeaveForm'])->name('attendance.mobile.leave');
            Route::post('/clock-in', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiClockIn'])->name('attendance.mobile.clockin');
            Route::post('/clock-out', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiClockOut'])->name('attendance.mobile.clockout');
            Route::post('/request/leave', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiSubmitLeave'])->name('attendance.mobile.submitleave');
            Route::post('/request/correction', [\App\Http\Controllers\HCGA\AttendancesController::class, 'apiSubmitCorrection'])->name('attendance.mobile.submitcorrection');
        });

        Route::prefix('sppd')->group(function () {
            Route::get('/', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'mobileIndex'])->name('sppd.mobile.index');
            Route::get('/form', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'mobileForm'])->name('sppd.mobile.form');
            Route::get('/detail', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'mobileDetail'])->name('sppd.mobile.detail');
            Route::get('/approval', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'mobileApproval'])->name('sppd.mobile.approval');
            Route::post('/submit', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'apiSubmit'])->name('sppd.mobile.api.submit');
            Route::post('/approve', [\App\Http\Controllers\HCGA\SppdMobileController::class, 'apiProcessApproval'])->name('sppd.mobile.api.approval');
        });

        Route::prefix('reimbursement')->group(function () {
            Route::get('/', [\App\Http\Controllers\HCGA\ReimbursementMobileController::class, 'mobileIndex'])->name('reimbursement.mobile.index');
            Route::get('/form', [\App\Http\Controllers\HCGA\ReimbursementMobileController::class, 'mobileForm'])->name('reimbursement.mobile.form');
            Route::get('/detail', [\App\Http\Controllers\HCGA\ReimbursementMobileController::class, 'mobileDetail'])->name('reimbursement.mobile.detail');
            Route::get('/approval', [\App\Http\Controllers\HCGA\ReimbursementMobileController::class, 'mobileApproval'])->name('reimbursement.mobile.approval');
        });

        Route::get('/profile', [\App\Http\Controllers\HCGA\EmployeeMobileController::class, 'myProfile'])->name('employee.mobile.my-profile');
        Route::get('/directory', [\App\Http\Controllers\HCGA\EmployeeMobileController::class, 'directory'])->name('employee.mobile.directory');
        Route::get('/profile/tab-content', [\App\Http\Controllers\HCGA\EmployeeMobileController::class, 'loadTabContent'])->name('employee.mobile.tab-content');
        Route::post('/profile/submit-update', [\App\Http\Controllers\HCGA\EmployeeMobileController::class, 'submitUpdate'])->name('employee.mobile.submit-update');
        Route::post('/profile/request-approval/{id}', [\App\Http\Controllers\HCGA\EmployeeMobileController::class, 'approveRequest'])->name('employee.mobile.approve-request');

        Route::prefix('announcement')->group(function () {
            Route::get('/', [HCGAAnnouncementMobileController::class, 'mobileIndex'])->name('announcement.mobile.index');
            Route::get('/create', [HCGAAnnouncementMobileController::class, 'mobileForm'])->name('announcement.mobile.create');
            Route::get('/edit/{id}', [HCGAAnnouncementMobileController::class, 'mobileForm'])->name('announcement.mobile.edit');
            Route::get('/detail/{id}', [HCGAAnnouncementMobileController::class, 'mobileDetail'])->name('announcement.mobile.detail');
            Route::post('/submit', [HCGAAnnouncementMobileController::class, 'mobileSubmit'])->name('announcement.mobile.submit');
            Route::post('/delete/{id}', [HCGAAnnouncementMobileController::class, 'mobileDelete'])->name('announcement.mobile.delete');
            Route::post('/{id}/acknowledge', [HCGAAnnouncementMobileController::class, 'mobileAcknowledge'])->name('announcement.mobile.acknowledge');
        });

        Route::prefix('guideline')->group(function () {
            Route::get('/', [HCGACompanyGuidelineMobileController::class, 'mobileIndex'])->name('company-guideline.mobile.index');
            Route::get('/detail/{id}', [HCGACompanyGuidelineMobileController::class, 'mobileDetail'])->name('company-guideline.mobile.detail');
        });

        // Mobile Payslip (Slip Gaji Karyawan & Slip THR)
        Route::prefix('payslip')->group(function () {
            Route::get('/', [\App\Http\Controllers\HCGA\MobilePayslipController::class, 'index'])->name('payslip.mobile.index');
            Route::get('/detail', [\App\Http\Controllers\HCGA\MobilePayslipController::class, 'detail'])->name('payslip.mobile.detail');
            Route::get('/pdf', [\App\Http\Controllers\HCGA\MobilePayslipController::class, 'pdf'])->name('payslip.mobile.pdf');
            Route::get('/thr/detail', [\App\Http\Controllers\HCGA\MobilePayslipController::class, 'thrDetail'])->name('payslip.mobile.thr.detail');
            Route::get('/thr/pdf', [\App\Http\Controllers\HCGA\MobilePayslipController::class, 'thrPdf'])->name('payslip.mobile.thr.pdf');
        });
    });
});
