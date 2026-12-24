<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankController;
use App\Http\Controllers\Api\BillingNoticeController;
use App\Http\Controllers\Api\BusinessBillingController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\CatalogOrderController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ClientItemHistoryController;
use App\Http\Controllers\Api\ClientVisitController;
use App\Http\Controllers\Api\CreditController;
use App\Http\Controllers\Api\InventoryMovementHistoryController;
use App\Http\Controllers\Api\Dental\ClinicalHistoryController;
use App\Http\Controllers\Api\Dental\DentalChartController;
use App\Http\Controllers\Api\Dental\ConsentController;
use App\Http\Controllers\Api\Dental\EndoAnnexController;
use App\Http\Controllers\Api\Dental\PerioAnnexController;
use App\Http\Controllers\Api\Dental\PeriodontogramController;
use App\Http\Controllers\Api\Dental\BiofilmRecordController;
use App\Http\Controllers\Api\Dental\BudgetController;
use App\Http\Controllers\Api\Clinical\IntakeController as ClinicalIntakeController;
use App\Http\Controllers\Api\Clinical\SessionNoteController;
use App\Http\Controllers\Api\Clinical\TreatmentPlanController;
use App\Http\Controllers\Api\Clinical\InformedConsentController;
use App\Http\Controllers\Api\Clinical\AssessmentController;
use App\Http\Controllers\Api\Clinical\AuditController as ClinicalAuditController;
use App\Http\Controllers\Api\Clinical\FollowUpController as ClinicalFollowUpController;
use App\Http\Controllers\Api\Clinical\ReportController as ClinicalReportController;
use App\Http\Controllers\Api\Clinical\CaseController as ClinicalCaseController;
use App\Http\Controllers\Api\Clinical\CaseRecordsController;
use App\Http\Controllers\Api\Clinical\AttachmentController as ClinicalAttachmentController;
use App\Http\Controllers\Api\Clinical\DiagramController as ClinicalDiagramController;
use App\Http\Controllers\Api\Clinical\ProgramController as ClinicalProgramController;
use App\Http\Controllers\Api\EmployeeCommissionController;
use App\Http\Controllers\Api\EmployeeDocumentController;
use App\Http\Controllers\Api\EmployeePaymentController;
use App\Http\Controllers\Api\EmployeeScheduleController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FinancialSummaryController;

use App\Http\Controllers\Api\GiftCardController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\PosHeldSaleController;
use App\Http\Controllers\Api\PublicBookingController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\PushSubscriptionController;

use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductSalesHistoryController;
use App\Http\Controllers\Api\ProductVariantController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PurchaseInvoiceController;
use App\Http\Controllers\Api\QzController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\RequirementController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ServiceHistoryController;
use App\Http\Controllers\Api\WhatsAppController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\Staffing\StaffingCompanyController;
use App\Http\Controllers\Api\Staffing\StaffingProjectController;
use App\Http\Controllers\Api\Staffing\StaffingCompanyPaymentController;
use App\Http\Controllers\Api\Staffing\StaffingCompanyRateController;
use App\Http\Controllers\Api\Staffing\StaffingInvoiceController;
use App\Http\Controllers\Api\Staffing\StaffingManualIncomeController;
use App\Http\Controllers\Api\Staffing\EmployeeAssetController;
use App\Http\Controllers\Api\Staffing\StaffingRecruiterCommissionController;
use App\Http\Controllers\Api\Staffing\StaffingRecruitmentController;
use App\Http\Controllers\Api\Staffing\StaffingReportController;
use App\Http\Controllers\Api\Staffing\StaffingIncidentController;
use App\Http\Controllers\Api\Staffing\StaffingSpreadsheetController;
use App\Http\Controllers\Api\Staffing\StaffingTaxEntityController;
use App\Http\Controllers\Api\Staffing\StaffingTaxEntryController;
use App\Http\Controllers\Api\Staffing\StaffingTimesheetController;
use App\Http\Controllers\Api\Staffing\StaffingApproverController;
use App\Http\Controllers\Api\Staffing\StaffingWeeklyExpenseController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\SupplierPaymentController;
use App\Http\Controllers\Api\SuperadminController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\DailyReportController;

use Illuminate\Support\Facades\Route;

// Broadcasting auth (rate limited)
Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
    try {
        return \Illuminate\Support\Facades\Broadcast::auth($request);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('Broadcasting auth failed: ' . $e->getMessage(), [
            'channel' => $request->input('channel_name'),
            'socket_id' => $request->input('socket_id'),
        ]);
        return response()->json(['message' => 'Broadcasting auth temporarily unavailable'], 503);
    }
})->middleware('auth:sanctum', 'throttle:broadcasting');

// Auth (public — stricter rate limit)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth');

// Public Booking (no auth required)
Route::prefix('public')->group(function () {
    Route::get('/business/{slug}', [PublicBookingController::class, 'business']);
    Route::get('/business/{slug}/employee/{employeeId}', [PublicBookingController::class, 'employee']);
    Route::get('/business/{slug}/employees', [PublicBookingController::class, 'employees']);
    Route::get('/business/{slug}/services', [PublicBookingController::class, 'services']);
    Route::get('/business/{slug}/calendar/{employeeId}', [PublicBookingController::class, 'calendar']);
    Route::post('/business/{slug}/request', [PublicBookingController::class, 'request']);

    // Public Retail Catalog (tienda)
    Route::get('/catalog/{slug}', [PublicCatalogController::class, 'show']);
    Route::post('/catalog/{slug}/orders', [PublicCatalogController::class, 'storeOrder'])->middleware('throttle:30,1');
    Route::get('/catalog/{slug}/media/{type}', [PublicCatalogController::class, 'catalogMedia'])
        ->where('type', 'logo|banner');
    Route::get('/products/{id}/image', [PublicCatalogController::class, 'productImage']);
});

// Protected routes
// 'business-context' (SetBusinessContext) must run AFTER auth:sanctum, not as global api
// middleware — it reads $request->user(), which isn't resolved yet at the point the global
// 'api' middleware group runs (that group wraps the whole file, sanctum auth is applied here,
// nested inside it). Running it globally left BusinessContext permanently unbound for every
// request; harmless for feature:/perm: (which fail OPEN when context is missing) but a hard
// 403 for capability: (which fails closed on purpose — see EnsureNicheCapability's docblock).
Route::middleware(['auth:sanctum', 'business-context'])->group(function () {
    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/session', [AuthController::class, 'session']);
    Route::get('/auth/linked-businesses', [AuthController::class, 'linkedBusinesses']);
    Route::post('/auth/switch-business', [AuthController::class, 'switchBusiness']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Businesses
    Route::get('/businesses/{id}', [BusinessController::class, 'show']);
    Route::put('/businesses/{id}', [BusinessController::class, 'update']);
    Route::post('/businesses/{id}/catalog-media/{type}', [BusinessController::class, 'uploadCatalogMedia'])
        ->where('type', 'logo|banner');
    Route::delete('/businesses/{id}/catalog-media/{type}', [BusinessController::class, 'deleteCatalogMedia'])
        ->where('type', 'logo|banner');

    // Branches
    Route::get('/branches', [BranchController::class, 'index']);
    Route::get('/branches/{id}', [BranchController::class, 'show']);
    Route::post('/branches', [BranchController::class, 'store']);
    Route::put('/branches/{id}', [BranchController::class, 'update']);
    Route::delete('/branches/{id}', [BranchController::class, 'destroy']);

    // Bancos (cuentas para pagos en bolivares - pago movil/transferencia/punto de venta). index()
    // queda abierto a cualquiera que llegue a Punto de Venta (necesita la lista para elegir uno
    // al cobrar); gestionar la lista (store/update/destroy) esta restringido a admin/superadmin
    // dentro del propio controller, no a nivel de ruta -- un encargado no debe poder tocarla.
    Route::get('/banks', [BankController::class, 'index']);
    Route::post('/banks', [BankController::class, 'store']);
    Route::put('/banks/{id}', [BankController::class, 'update']);
    Route::delete('/banks/{id}', [BankController::class, 'destroy']);

    // Profiles / Employees
    Route::get('/profiles', [ProfileController::class, 'index']);
    Route::get('/profiles/{id}', [ProfileController::class, 'show']);
    Route::middleware('admin-panel')->group(function () {
        Route::post('/profiles', [ProfileController::class, 'store']);
        Route::put('/profiles/{id}', [ProfileController::class, 'update']);
        Route::delete('/profiles/{id}', [ProfileController::class, 'destroy']);
    });

    // QZ Tray (local print bridge) — signs/certifies print requests so it prints silently
    // instead of popping a "trust this app?" prompt on every ticket. See QzCertificateService.
    Route::get('/qz/certificate', [QzController::class, 'certificate']);
    Route::post('/qz/sign', [QzController::class, 'sign']);

    // Employee payments
    Route::get('/employee-payments', [EmployeePaymentController::class, 'index']);
    Route::post('/employee-payments', [EmployeePaymentController::class, 'store']);
    Route::put('/employee-payments/{id}', [EmployeePaymentController::class, 'update']);
    Route::delete('/employee-payments/{id}', [EmployeePaymentController::class, 'destroy']);

    // Employee commissions
    Route::get('/employee-commissions', [EmployeeCommissionController::class, 'index']);
    Route::get('/employee-debt', [EmployeeCommissionController::class, 'debt']);
    Route::get('/employee-balance/{employeeId}', [EmployeeCommissionController::class, 'balance']);
    Route::get('/employee-history/{employeeId}', [EmployeeCommissionController::class, 'history']);

    // Employee schedules
    Route::get('/employee-schedules', [EmployeeScheduleController::class, 'index']);
    Route::post('/employee-schedules', [EmployeeScheduleController::class, 'store']);
    Route::put('/employee-schedules/{id}', [EmployeeScheduleController::class, 'update']);
    Route::delete('/employee-schedules/{id}', [EmployeeScheduleController::class, 'destroy']);

    // Employee documents — scanned IDs, work letters, etc. attached to a profile. Staffing-only
    // for now (that's the only niche that asked for it) and admin-only in every direction
    // (including download): personal documents, never surfaced on the employee's own dashboard.
    Route::middleware(['capability:staffing.timesheets', 'admin-panel'])->group(function () {
        Route::get('/employee-documents', [EmployeeDocumentController::class, 'index']);
        Route::post('/employee-documents', [EmployeeDocumentController::class, 'store']);
        Route::delete('/employee-documents/{id}', [EmployeeDocumentController::class, 'destroy']);
        Route::get('/employee-documents/{id}/download', [EmployeeDocumentController::class, 'download']);
    });

    // Services
    Route::middleware('feature:servicios')->group(function () {
        Route::get('/services', [ServiceController::class, 'index']);
        Route::post('/services', [ServiceController::class, 'store']);
        // Historial de servicios por servicio: lista clientas con teléfono, así que solo administración y encargadas.
        // Va ANTES de /services/{id}, que si no tomaría «history» por un id.
        Route::middleware('admin-panel')->group(function () {
            Route::get('/services/history', [ServiceHistoryController::class, 'index']);
            Route::get('/services/history/client/{clientId}', [ServiceHistoryController::class, 'clientServices']);
        });
        Route::get('/services/{id}', [ServiceController::class, 'show']);
        Route::post('/services/categories/rename', [ServiceController::class, 'renameCategory']);
        Route::delete('/services/categories', [ServiceController::class, 'deleteCategory']);
        Route::put('/services/{id}', [ServiceController::class, 'update']);
        Route::delete('/services/{id}', [ServiceController::class, 'destroy']);
    });

    // Clients
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::put('/clients/{id}', [ClientController::class, 'update']);
    Route::delete('/clients/{id}', [ClientController::class, 'destroy']);
    Route::get('/clients/search', [ClientController::class, 'search']);
    Route::get('/clients/stats', [ClientController::class, 'stats']);
    // Qué clientas compraron o se hicieron algo (filtro del directorio). Solo administración y encargadas.
    // Va ANTES de /clients/{id}, que si no tomaría «by-item» por un id.
    Route::get('/clients/by-item', [ClientItemHistoryController::class, 'index'])->middleware('admin-panel');
    Route::post('/clients/find-or-create-by-phone', [ClientController::class, 'findOrCreateByPhone']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
        Route::get('/clients/{id}/history', [ClientController::class, 'history']);
        Route::get('/clients/{clientId}/visits', [ClientVisitController::class, 'index']);
        Route::get('/clients/{clientId}/pets', [ClientController::class, 'pets']);
        Route::get('/clients/{clientId}/pets/{petId}/history', [AppointmentController::class, 'petHistory']);

        // Global Pets (Consultorio)
        Route::get('/pets', [PetController::class, 'index']);

        // Odontograma (nicho odontologia)
        Route::middleware(['capability:dental.odontogram'])->group(function () {
            Route::get('/clients/{clientId}/dental-chart', [DentalChartController::class, 'show']);
            Route::put('/clients/{clientId}/dental-chart', [DentalChartController::class, 'update']);
        });

        // Historia clínica (nicho odontologia)
        Route::middleware(['capability:dental.clinical_history'])->group(function () {
            Route::get('/clients/{clientId}/clinical-histories', [ClinicalHistoryController::class, 'index']);
            Route::get('/clients/{clientId}/clinical-histories/{id}', [ClinicalHistoryController::class, 'show']);
            Route::post('/clients/{clientId}/clinical-histories', [ClinicalHistoryController::class, 'store']);
            Route::put('/clients/{clientId}/clinical-histories/{id}', [ClinicalHistoryController::class, 'update']);
        });

        // Anexo de endodoncia (nicho odontologia)
        Route::middleware(['capability:dental.endo_annex'])->group(function () {
            Route::get('/clients/{clientId}/endo-annexes', [EndoAnnexController::class, 'index']);
            Route::get('/clients/{clientId}/endo-annexes/{id}', [EndoAnnexController::class, 'show']);
            Route::post('/clients/{clientId}/endo-annexes', [EndoAnnexController::class, 'store']);
            Route::put('/clients/{clientId}/endo-annexes/{id}', [EndoAnnexController::class, 'update']);
        });

        // Anexo de periodoncia (nicho odontologia)
        Route::middleware(['capability:dental.perio_annex'])->group(function () {
            Route::get('/clients/{clientId}/perio-annexes', [PerioAnnexController::class, 'index']);
            Route::get('/clients/{clientId}/perio-annexes/{id}', [PerioAnnexController::class, 'show']);
            Route::post('/clients/{clientId}/perio-annexes', [PerioAnnexController::class, 'store']);
            Route::put('/clients/{clientId}/perio-annexes/{id}', [PerioAnnexController::class, 'update']);
        });

        // Periodontograma (nicho odontologia)
        Route::middleware(['capability:dental.periodontogram'])->group(function () {
            Route::get('/clients/{clientId}/periodontograms', [PeriodontogramController::class, 'index']);
            Route::get('/clients/{clientId}/periodontograms/{id}', [PeriodontogramController::class, 'show']);
            Route::post('/clients/{clientId}/periodontograms', [PeriodontogramController::class, 'store']);
            Route::put('/clients/{clientId}/periodontograms/{id}', [PeriodontogramController::class, 'update']);
        });

        // Biopelícula / índice de placa bacteriana (nicho odontologia)
        Route::middleware(['capability:dental.biofilm'])->group(function () {
            Route::get('/clients/{clientId}/biofilm-records', [BiofilmRecordController::class, 'index']);
            Route::get('/clients/{clientId}/biofilm-records/{id}', [BiofilmRecordController::class, 'show']);
            Route::post('/clients/{clientId}/biofilm-records', [BiofilmRecordController::class, 'store']);
            Route::put('/clients/{clientId}/biofilm-records/{id}', [BiofilmRecordController::class, 'update']);
        });

        // Presupuesto de tratamiento (nicho odontologia)
        Route::middleware(['capability:dental.budget'])->group(function () {
            Route::get('/clients/{clientId}/budgets', [BudgetController::class, 'index']);
            Route::get('/clients/{clientId}/budgets/{id}', [BudgetController::class, 'show']);
            Route::post('/clients/{clientId}/budgets', [BudgetController::class, 'store']);
            Route::put('/clients/{clientId}/budgets/{id}', [BudgetController::class, 'update']);
        });

        // Consentimiento informado (nicho odontologia) — inmutable una vez firmado, sin update.
        Route::middleware(['capability:dental.consent'])->group(function () {
            Route::get('/clients/{clientId}/consents', [ConsentController::class, 'index']);
            Route::get('/clients/{clientId}/consents/{id}', [ConsentController::class, 'show']);
            Route::post('/clients/{clientId}/consents', [ConsentController::class, 'store']);
        });

        // ── Módulo clínico compartido (nicho psicologia) ──────────────────────────────────────
        // Datos confidenciales: además de la capability, cada controller impone en el servidor el
        // permiso de expediente clínico (ver Clinical\Concerns\ClinicalRecordAccess).

        // Historia clínica psicológica — una viva por paciente (GET devuelve 204 si aún no existe).
        Route::middleware(['capability:clinical.intake'])->group(function () {
            Route::get('/clients/{clientId}/clinical-intake', [ClinicalIntakeController::class, 'show']);
            Route::put('/clients/{clientId}/clinical-intake', [ClinicalIntakeController::class, 'upsert']);
        });

        // Notas de sesión (SOAP)
        Route::middleware(['capability:clinical.session_notes'])->group(function () {
            Route::get('/clients/{clientId}/session-notes', [SessionNoteController::class, 'index']);
            Route::get('/clients/{clientId}/session-notes/appointments', [SessionNoteController::class, 'appointments']);
            Route::get('/clients/{clientId}/session-notes/{id}', [SessionNoteController::class, 'show']);
            Route::post('/clients/{clientId}/session-notes', [SessionNoteController::class, 'store']);
            Route::put('/clients/{clientId}/session-notes/{id}', [SessionNoteController::class, 'update']);
        });

        // Plan terapéutico
        Route::middleware(['capability:clinical.treatment_plan'])->group(function () {
            Route::get('/clients/{clientId}/treatment-plans', [TreatmentPlanController::class, 'index']);
            Route::get('/clients/{clientId}/treatment-plans/{id}', [TreatmentPlanController::class, 'show']);
            Route::post('/clients/{clientId}/treatment-plans', [TreatmentPlanController::class, 'store']);
            Route::put('/clients/{clientId}/treatment-plans/{id}', [TreatmentPlanController::class, 'update']);
        });

        // Consentimiento informado de terapia — inmutable una vez firmado, sin update.
        Route::middleware(['capability:clinical.consent'])->group(function () {
            Route::get('/clients/{clientId}/informed-consents', [InformedConsentController::class, 'index']);
            Route::get('/clients/{clientId}/informed-consents/{id}', [InformedConsentController::class, 'show']);
            Route::post('/clients/{clientId}/informed-consents', [InformedConsentController::class, 'store']);
        });

        // Cuestionarios estandarizados (PHQ-9, GAD-7) — el puntaje lo calcula el servidor.
        Route::middleware(['capability:clinical.assessments'])->group(function () {
            Route::get('/clients/{clientId}/assessments', [AssessmentController::class, 'index']);
            Route::post('/clients/{clientId}/assessments', [AssessmentController::class, 'store']);
        });

        // Informes imprimibles (constancia, informe psicológico, derivación): el documento se arma
        // en el navegador; el servidor solo anota en la bitácora que se imprimió.
        Route::middleware(['capability:clinical.reports'])->group(function () {
            Route::get('/clients/{clientId}/clinical-reports/attendance', [ClinicalReportController::class, 'attendance']);
            Route::post('/clients/{clientId}/clinical-reports/audit', [ClinicalReportController::class, 'printed']);
        });

        // Casos: pareja, familia o grupo en tratamiento conjunto. Las notas y planes conjuntos
        // cuelgan del caso; en la ficha de cada integrante se leen (solo lectura) por /joint-*.
        Route::middleware(['capability:clinical.cases'])->group(function () {
            Route::get('/clinical/patients/search', [ClinicalCaseController::class, 'searchPatients']);
            Route::get('/clinical-cases', [ClinicalCaseController::class, 'index']);
            Route::post('/clinical-cases', [ClinicalCaseController::class, 'store']);
            Route::get('/clinical-cases/{caseId}', [ClinicalCaseController::class, 'show']);
            Route::put('/clinical-cases/{caseId}', [ClinicalCaseController::class, 'update']);
            Route::post('/clinical-cases/{caseId}/members', [ClinicalCaseController::class, 'addMember']);
            Route::delete('/clinical-cases/{caseId}/members/{clientId}', [ClinicalCaseController::class, 'removeMember']);
            Route::put('/clinical-cases/{caseId}/appointments/{appointmentId}', [ClinicalCaseController::class, 'linkAppointment']);
            Route::delete('/clinical-cases/{caseId}/appointments/{appointmentId}', [ClinicalCaseController::class, 'unlinkAppointment']);
            Route::get('/clinical-cases/{caseId}/appointments', [CaseRecordsController::class, 'appointments']);

            Route::get('/clinical-cases/{caseId}/session-notes', [CaseRecordsController::class, 'notesIndex']);
            Route::post('/clinical-cases/{caseId}/session-notes', [CaseRecordsController::class, 'notesStore']);
            Route::put('/clinical-cases/{caseId}/session-notes/{id}', [CaseRecordsController::class, 'notesUpdate']);
            Route::get('/clinical-cases/{caseId}/treatment-plans', [CaseRecordsController::class, 'plansIndex']);
            Route::post('/clinical-cases/{caseId}/treatment-plans', [CaseRecordsController::class, 'plansStore']);
            Route::put('/clinical-cases/{caseId}/treatment-plans/{id}', [CaseRecordsController::class, 'plansUpdate']);

            Route::get('/clients/{clientId}/clinical-cases', [ClinicalCaseController::class, 'forClient']);
            Route::get('/clients/{clientId}/joint-session-notes', [CaseRecordsController::class, 'jointNotesForClient']);
            Route::get('/clients/{clientId}/joint-treatment-plans', [CaseRecordsController::class, 'jointPlansForClient']);
            Route::get('/clinical/appointments/{appointmentId}/case', [ClinicalCaseController::class, 'forAppointment']);
        });

        // Adjuntos del expediente — cifrados en reposo; descargar y borrar quedan en la auditoría.
        Route::middleware(['capability:clinical.attachments'])->group(function () {
            Route::get('/clients/{clientId}/attachments', [ClinicalAttachmentController::class, 'index']);
            Route::post('/clients/{clientId}/attachments', [ClinicalAttachmentController::class, 'store']);
            Route::get('/clients/{clientId}/attachments/{id}/download', [ClinicalAttachmentController::class, 'download']);
            Route::delete('/clients/{clientId}/attachments/{id}', [ClinicalAttachmentController::class, 'destroy']);
        });

        // Genograma y línea de vida (de un paciente o de un caso). GET → 204 si aún no existe.
        Route::middleware(['capability:clinical.diagrams'])->group(function () {
            Route::get('/clients/{clientId}/diagrams/{type}', [ClinicalDiagramController::class, 'showForClient']);
            Route::put('/clients/{clientId}/diagrams/{type}', [ClinicalDiagramController::class, 'saveForClient']);
            Route::get('/clinical-cases/{caseId}/diagrams/{type}', [ClinicalDiagramController::class, 'showForCase']);
            Route::put('/clinical-cases/{caseId}/diagrams/{type}', [ClinicalDiagramController::class, 'saveForCase']);
        });

        // Programas de sesiones (paquetes que se cobran juntos) e inscripciones. Sin permiso de expediente:
        // lo opera recepción; lo que altera lo vendido lo restringe el controller a administración.
        Route::middleware(['capability:clinical.programs'])->group(function () {
            Route::get('/clinical/programs', [ClinicalProgramController::class, 'index']);
            Route::post('/clinical/programs', [ClinicalProgramController::class, 'store']);
            Route::put('/clinical/programs/{id}', [ClinicalProgramController::class, 'update']);
            Route::delete('/clinical/programs/{id}', [ClinicalProgramController::class, 'destroy']);
            Route::get('/clients/{clientId}/clinical-enrollments', [ClinicalProgramController::class, 'forClient']);
            Route::post('/clients/{clientId}/clinical-enrollments', [ClinicalProgramController::class, 'enroll']);
            Route::post('/clinical/enrollments/check', [ClinicalProgramController::class, 'checkConflicts']);
            Route::put('/clinical/enrollments/{id}', [ClinicalProgramController::class, 'updateEnrollment']);
            Route::delete('/clinical/enrollments/{id}', [ClinicalProgramController::class, 'cancelEnrollment']);
            Route::put('/clinical/enrollments/{id}/sessions/{appointmentId}', [ClinicalProgramController::class, 'setSessionConsumes']);
            Route::get('/clinical/appointments/{appointmentId}/program', [ClinicalProgramController::class, 'forAppointment']);
        });

        // Seguimiento: notas pendientes, riesgo sin seguimiento y posibles abandonos.
        Route::middleware(['capability:clinical.followup'])->group(function () {
            Route::get('/clinical/follow-up', [ClinicalFollowUpController::class, 'index']);
        });

        // Auditoría de accesos al expediente — solo la consulta el administrador (lo impone el controller).
        Route::middleware(['capability:clinical.audit'])->group(function () {
            Route::get('/clinical/audit', [ClinicalAuditController::class, 'index']);
        });

        // Appointments
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::get('/appointments/{id}', [AppointmentController::class, 'show']);
    // Viewing and creating stay open — "Puede agendar citas" off only takes away the ability to
    // change an EXISTING appointment (status, time, any field, or delete it), per its own toggle.
    Route::middleware('appointments-edit')->group(function () {
        Route::put('/appointments/{id}', [AppointmentController::class, 'update']);
        Route::delete('/appointments/{id}', [AppointmentController::class, 'destroy']);
        Route::patch('/appointments/{id}/status', [AppointmentController::class, 'updateStatus']);
        Route::patch('/appointments/{id}/time', [AppointmentController::class, 'updateTime']);

        // Odontología-only "en sala de espera" toggle (checked_in_at) — gated so no other niche
        // can even call it, on top of the appointments-edit permission above.
        Route::middleware('capability:dental.clinical_history')->group(function () {
            Route::patch('/appointments/{id}/check-in', [AppointmentController::class, 'checkIn']);
        });
    });

    // Products — read needs perm:inventory (tienda employee "acceso a inventario"),
    // write additionally needs perm:inventory-edit (disable_inventory_edit governs this).
    Route::middleware('feature:productos')->group(function () {
        Route::middleware('perm:inventory')->group(function () {
            Route::get('/products', [ProductController::class, 'index']);
            // Historial de compras por producto (antes de cualquier /products/{id}).
            Route::get('/products/sales-history', [ProductSalesHistoryController::class, 'index']);
            Route::get('/products/sales-history/client/{clientId}', [ProductSalesHistoryController::class, 'clientSales']);
            Route::get('/products/categories', [ProductCategoryController::class, 'index']);
            Route::get('/product-categories', [ProductCategoryController::class, 'index']);
        });
        Route::middleware('perm:inventory-edit')->group(function () {
            Route::patch('/products/catalog-visibility', [ProductController::class, 'bulkCatalogVisibility']);
            Route::post('/products', [ProductController::class, 'store']);
            Route::put('/products/{id}', [ProductController::class, 'update']);
            Route::delete('/products/{id}', [ProductController::class, 'destroy']);
            Route::post('/products/{id}/image', [ProductController::class, 'uploadImage']);
            Route::delete('/products/{id}/image', [ProductController::class, 'deleteImage']);
            Route::post('/products/categories', [ProductCategoryController::class, 'store']);
            Route::post('/product-categories', [ProductCategoryController::class, 'store']);
            Route::put('/products/categories/{id}', [ProductCategoryController::class, 'update']);
            Route::put('/product-categories/{id}', [ProductCategoryController::class, 'update']);
            Route::delete('/products/categories/{id}', [ProductCategoryController::class, 'destroy']);
            Route::delete('/product-categories/{id}', [ProductCategoryController::class, 'destroy']);
        });

        Route::middleware('feature:product_variants_v2')->group(function () {
            Route::middleware('perm:inventory')->group(function () {
                Route::get('/product-attributes', [ProductVariantController::class, 'attributes']);
            });
            Route::middleware('perm:inventory-edit')->group(function () {
                Route::post('/product-attributes', [ProductVariantController::class, 'storeAttribute']);
                Route::post('/product-attributes/{attributeId}/values', [ProductVariantController::class, 'storeAttributeValue']);
                Route::post('/product-variants', [ProductVariantController::class, 'store']);
                Route::put('/product-variants/{id}', [ProductVariantController::class, 'update']);
                Route::delete('/product-variants/{id}', [ProductVariantController::class, 'destroy']);
            });
        });
    });

    // Inventory (with dashes aliases for frontend compat) — same read/write split as Products.
    Route::middleware('feature:inventario')->group(function () {
        Route::middleware('perm:inventory')->group(function () {
            Route::get('/inventory', [InventoryController::class, 'index']);
            Route::get('/inventory-stock', [InventoryController::class, 'index']);
            Route::get('/inventory/movements', [InventoryController::class, 'movements']);
            Route::get('/inventory-movements', [InventoryController::class, 'movements']);
            Route::get('/inventory/movement-history', [InventoryMovementHistoryController::class, 'index']);
            Route::get('/inventory/movement-history/{id}', [InventoryMovementHistoryController::class, 'show']);
            Route::get('/inventory-locations', [InventoryController::class, 'locations']);
            Route::get('/product-variants', [ProductVariantController::class, 'index']);
        });
        Route::middleware('perm:inventory-edit')->group(function () {
            Route::post('/inventory-stock', [InventoryController::class, 'storeStock']);
            Route::put('/inventory-stock/{id}', [InventoryController::class, 'updateStock']);
            Route::delete('/inventory-stock/{id}', [InventoryController::class, 'deleteStock']);
            Route::post('/inventory-movements', [InventoryController::class, 'storeMovement']);
            Route::delete('/inventory-movements/{id}', [InventoryController::class, 'destroyMovement']);
            Route::post('/inventory/adjust', [InventoryController::class, 'adjust']);
            Route::post('/inventory/transfer', [InventoryController::class, 'transfer']);
            Route::post('/inventory/sell', [InventoryController::class, 'sell']);
            Route::post('/inventory-locations', [InventoryController::class, 'storeLocation']);
        });
        Route::middleware('perm:inventory')->group(function () {
            Route::get('/purchase-invoices', [PurchaseInvoiceController::class, 'index']);
            Route::get('/purchase-invoices/{id}', [PurchaseInvoiceController::class, 'show']);
        });
        // Separate, admin-granted permission — an employee can have inventory-edit without this.
        Route::middleware('perm:purchase-invoice')->group(function () {
            Route::post('/purchase-invoices', [PurchaseInvoiceController::class, 'store']);
        });
    });

    // Requirements (Fallas/Faltantes)
    Route::middleware('perm:requirements')->group(function () {
        Route::get('/requirements', [RequirementController::class, 'index']);
        Route::post('/requirements', [RequirementController::class, 'store']);
        Route::put('/requirements/{id}', [RequirementController::class, 'update']);
        Route::patch('/requirements/{id}/status', [RequirementController::class, 'updateStatus']);
        Route::delete('/requirements/{id}', [RequirementController::class, 'destroy']);
    });

    // Suppliers — whole module gated on a single perm (no separate view/edit split requested).
    Route::middleware(['feature:proveedores', 'perm:suppliers'])->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index']);
        Route::post('/suppliers', [SupplierController::class, 'store']);
        Route::put('/suppliers/{id}', [SupplierController::class, 'update']);
        Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy']);
        Route::get('/suppliers/balance/{id}', [SupplierController::class, 'balance']);

        // Supplier payments
        Route::get('/supplier-payments', [SupplierPaymentController::class, 'index']);
        Route::post('/supplier-payments', [SupplierPaymentController::class, 'store']);
        Route::delete('/supplier-payments/{id}', [SupplierPaymentController::class, 'destroy']);
    });

    // Staffing — client companies and their per-role rate card.
    // `capability:` (unlike feature:/perm:) blocks for real regardless of FEATURE_GATE_ENFORCE,
    // so these endpoints are unreachable from any niche other than staffing. `admin-panel`
    // keeps them out of employee hands — staffing workers have no login at all.
    Route::middleware(['capability:staffing.timesheets', 'admin-panel'])->group(function () {
        Route::get('/staffing-companies', [StaffingCompanyController::class, 'index']);
        Route::post('/staffing-companies', [StaffingCompanyController::class, 'store']);
        Route::put('/staffing-companies/{id}', [StaffingCompanyController::class, 'update']);
        Route::delete('/staffing-companies/{id}', [StaffingCompanyController::class, 'destroy']);

        Route::get('/staffing-companies/{companyId}/projects', [StaffingProjectController::class, 'index']);
        Route::post('/staffing-companies/{companyId}/projects', [StaffingProjectController::class, 'store']);
        Route::put('/staffing-companies/{companyId}/projects/{id}', [StaffingProjectController::class, 'update']);
        Route::delete('/staffing-companies/{companyId}/projects/{id}', [StaffingProjectController::class, 'destroy']);
        
        Route::get('/staffing-projects', [StaffingProjectController::class, 'allForBusiness']);

        Route::get('/staffing-company-rates', [StaffingCompanyRateController::class, 'index']);
        Route::post('/staffing-company-rates', [StaffingCompanyRateController::class, 'store']);
        Route::put('/staffing-company-rates/{id}', [StaffingCompanyRateController::class, 'update']);
        Route::delete('/staffing-company-rates/{id}', [StaffingCompanyRateController::class, 'destroy']);

        Route::get('/staffing-companies/{companyId}/employees', [StaffingTimesheetController::class, 'employeesForCompany']);
        Route::patch('/staffing-company-employees/{assignmentId}/active', [StaffingTimesheetController::class, 'setEmployeeActive']);
        // Year-wide weekly headcount matrix for the Empresas status tabs — must be registered
        // before {companyId} routes would otherwise be ambiguous; it isn't (different shapes),
        // but keeping it next to them documents the relationship.
        Route::get('/staffing-companies/headcount-matrix', [StaffingReportController::class, 'headcountMatrix']);
        Route::get('/staffing-timesheets', [StaffingTimesheetController::class, 'index']);
        Route::post('/staffing-timesheets', [StaffingTimesheetController::class, 'store']);
        Route::post('/staffing-timesheets/{id}/approve', [StaffingTimesheetController::class, 'approve']);
        Route::post('/staffing-timesheets/verify-approval', [StaffingTimesheetController::class, 'verifyApproval'])
            ->middleware('feature:staffing_approval_stamp');
        // Approvers (firmantes): the bosses who share the admin login and sign with a PIN.
        Route::middleware('feature:staffing_approval_stamp')->group(function () {
            Route::get('/staffing-approvers', [StaffingApproverController::class, 'index']);
            Route::post('/staffing-approvers', [StaffingApproverController::class, 'store']);
            Route::put('/staffing-approvers/{id}', [StaffingApproverController::class, 'update']);
            Route::delete('/staffing-approvers/{id}', [StaffingApproverController::class, 'destroy']);
        });
        Route::post('/staffing-timesheets/{id}/mark-paid', [StaffingTimesheetController::class, 'markPaid']);
        Route::delete('/staffing-timesheets/{id}', [StaffingTimesheetController::class, 'destroy']);
        Route::get('/staffing-timesheets/{id}/download-xlsx', [StaffingTimesheetController::class, 'downloadXlsx']);
    });

    // Staffing — invoices billed to client companies and the payments (abonos) against them.
    Route::middleware(['capability:staffing.billing', 'admin-panel'])->group(function () {
        Route::get('/staffing-invoices', [StaffingInvoiceController::class, 'index']);
        Route::get('/staffing-invoices/{id}', [StaffingInvoiceController::class, 'show']);
        Route::post('/staffing-invoices/generate', [StaffingInvoiceController::class, 'generate']);
        Route::put('/staffing-invoices/{id}', [StaffingInvoiceController::class, 'update']);
        Route::delete('/staffing-invoices/{id}', [StaffingInvoiceController::class, 'destroy']);
        Route::get('/staffing-invoices/{id}/download-xlsx', [StaffingInvoiceController::class, 'downloadXlsx']);
        Route::get('/staffing-companies/{companyId}/balance', [StaffingInvoiceController::class, 'balance']);
        // Opt-in (`staffing_receivables`): purely a new read-only report, nothing above changes.
        Route::get('/staffing-receivables/aging', [StaffingInvoiceController::class, 'receivablesAging'])
            ->middleware('feature:staffing_receivables');

        Route::get('/staffing-company-payments', [StaffingCompanyPaymentController::class, 'index']);
        Route::post('/staffing-company-payments', [StaffingCompanyPaymentController::class, 'store']);
        Route::delete('/staffing-company-payments/{id}', [StaffingCompanyPaymentController::class, 'destroy']);
    });

    // Staffing — the reports module (distinct from the salon-side daily-report module): monthly
    // and weekly financial summaries across all of a business's client companies.
    Route::middleware(['capability:staffing.reports', 'admin-panel'])->group(function () {
        Route::get('/staffing-reports/monthly-payroll', [StaffingReportController::class, 'monthlyPayroll']);
        Route::get('/staffing-reports/weekly', [StaffingReportController::class, 'weeklyReport']);
        // The "lista de depósitos" — every direct-deposit payout due for an approved/paid week,
        // across every client company, to guide the bank run.
        Route::get('/staffing-reports/deposit-list', [StaffingReportController::class, 'depositList']);
        Route::get('/staffing-reports/employee-hours', [StaffingReportController::class, 'employeeHours']);
        Route::get('/staffing-reports/company-hours', [StaffingReportController::class, 'companyHours']);
        Route::post('/staffing-weekly-expenses', [StaffingWeeklyExpenseController::class, 'store']);

        // Finanzas > Resumen for staffing: invoiced-hours/employer-cost/margin summary, plus the
        // manual income entries that sit alongside it.
        Route::get('/staffing-reports/finance-summary', [StaffingReportController::class, 'financeSummary']);
        Route::get('/staffing-reports/profitability', [StaffingReportController::class, 'profitability'])
            ->middleware('feature:staffing_profitability');
        Route::get('/staffing-manual-incomes', [StaffingManualIncomeController::class, 'index']);
        Route::post('/staffing-manual-incomes', [StaffingManualIncomeController::class, 'store']);
        Route::delete('/staffing-manual-incomes/{id}', [StaffingManualIncomeController::class, 'destroy']);

        Route::get('/staffing-reports/annual-tax', [StaffingReportController::class, 'annualTaxReport']);
        Route::get('/staffing-tax-entities', [StaffingTaxEntityController::class, 'index']);
        Route::post('/staffing-tax-entities', [StaffingTaxEntityController::class, 'store']);
        Route::put('/staffing-tax-entities/{id}', [StaffingTaxEntityController::class, 'update']);
        Route::delete('/staffing-tax-entities/{id}', [StaffingTaxEntityController::class, 'destroy']);

        Route::get('/staffing-tax-entries', [StaffingTaxEntryController::class, 'index']);
        // Multipart upsert — see StaffingTaxEntryController::store(). Kept as POST-only rather
        // than also exposing PUT: the (employee, entity, year) key already makes this idempotent.
        Route::post('/staffing-tax-entries', [StaffingTaxEntryController::class, 'store']);
        Route::delete('/staffing-tax-entries/{id}', [StaffingTaxEntryController::class, 'destroy']);
        // Never served from a public disk/URL — see the controller docblock.
        Route::get('/staffing-tax-entries/{id}/download', [StaffingTaxEntryController::class, 'download']);
        Route::delete('/staffing-tax-entries/{id}/file', [StaffingTaxEntryController::class, 'destroyFile']);

        // Annual Taxes (Global state & file per employee/year)
        Route::post('/staffing-annual-taxes', [\App\Http\Controllers\Api\Staffing\StaffingAnnualTaxController::class, 'store']);
        Route::get('/staffing-annual-taxes/employee/{employeeId}/download', [\App\Http\Controllers\Api\Staffing\StaffingAnnualTaxController::class, 'download']);
        Route::delete('/staffing-annual-taxes/employee/{employeeId}', [\App\Http\Controllers\Api\Staffing\StaffingAnnualTaxController::class, 'destroyFile']);
        Route::put('/staffing-annual-taxes/employee/{employeeId}', [\App\Http\Controllers\Api\Staffing\StaffingAnnualTaxController::class, 'updateEmployee']);
    });

    // Staffing CRM — leads registered by sales reps. No `admin-panel` here on purpose: a plain
    // 'empleado' (the vendedora) must reach these routes, unlike every other staffing group
    // above which is admin-only. Privacy (a vendedora sees only her own leads) is enforced in
    // LeadService, not by keeping non-admins out of the route.
    Route::middleware(['capability:staffing.crm'])->group(function () {
        Route::get('/leads', [LeadController::class, 'index']);
        Route::post('/leads', [LeadController::class, 'store']);
        Route::put('/leads/{id}', [LeadController::class, 'update']);
        Route::delete('/leads/{id}', [LeadController::class, 'destroy']);
        // Admin-only sidebar roster — checked inside the controller, same pattern as index().
        Route::get('/leads/vendedoras', [LeadController::class, 'vendedoras']);

        // Staffing CRM — Recruiters & recruited employees. Same access pattern as /leads:
        // logged-in recruiters see/register only their own recruits; admin sees/manages all.
        Route::get('/staffing-recruitments', [StaffingRecruitmentController::class, 'index']);
        Route::get('/staffing-recruitments/recruiters', [StaffingRecruitmentController::class, 'recruiters']);
        Route::get('/staffing-recruitments/workers', [StaffingRecruitmentController::class, 'workers']);
        Route::get('/staffing-recruitments/companies', [StaffingRecruitmentController::class, 'companies']);
        Route::get('/staffing-recruitments/my-commissions', [StaffingRecruitmentController::class, 'myCommissions']);
        Route::post('/staffing-recruitments', [StaffingRecruitmentController::class, 'store']);
        Route::put('/staffing-recruitments/{id}', [StaffingRecruitmentController::class, 'update']);
        Route::delete('/staffing-recruitments/{id}', [StaffingRecruitmentController::class, 'destroy']);
    });

    // Staffing Nómina — weekly recruiter commission calculations & payout tracking (admin-only).
    Route::middleware(['capability:staffing.timesheets', 'admin-panel'])->group(function () {
        Route::get('/staffing-recruiter-commissions', [StaffingRecruiterCommissionController::class, 'index']);
        Route::post('/staffing-recruiter-commissions/mark-paid', [StaffingRecruiterCommissionController::class, 'markPaid']);
        Route::delete('/staffing-recruiter-commissions/payouts/{id}', [StaffingRecruiterCommissionController::class, 'undoPayout']);
    });

    // Staffing Spreadsheet — a vendedora with can_access_spreadsheet generates a client-facing
    // bill-rate sheet. Same reasoning as CRM above: no `admin-panel`, access is checked inside
    // StaffingSpreadsheetController per-method instead (vendedoras() is admin-only, the other two
    // also allow a flagged-in vendedora).
    Route::middleware(['capability:staffing.spreadsheet'])->group(function () {
        Route::get('/staffing-spreadsheet/vendedoras', [StaffingSpreadsheetController::class, 'vendedoras']);
        Route::get('/staffing-spreadsheet/companies', [StaffingSpreadsheetController::class, 'companies']);
        Route::get('/staffing-spreadsheet/companies/{companyId}/rates', [StaffingSpreadsheetController::class, 'companyEmployeeRates']);
    });

    // Staffing Incidents — workplace incident tracking (injuries, complaints), admin-only.
    Route::middleware(['capability:staffing.incidents', 'admin-panel'])->group(function () {
        Route::get('/staffing-incidents', [StaffingIncidentController::class, 'index']);
        Route::post('/staffing-incidents', [StaffingIncidentController::class, 'store']);
        Route::put('/staffing-incidents/{id}', [StaffingIncidentController::class, 'update']);
        Route::delete('/staffing-incidents/{id}', [StaffingIncidentController::class, 'destroy']);
        Route::post('/staffing-incidents/{id}/files/{field}', [StaffingIncidentController::class, 'uploadSingleFile'])
            ->where('field', 'reporte|relief_form');
        Route::get('/staffing-incidents/{id}/files/{field}/download', [StaffingIncidentController::class, 'downloadSingleFile'])
            ->where('field', 'reporte|relief_form');
        Route::delete('/staffing-incidents/{id}/files/{field}', [StaffingIncidentController::class, 'destroySingleFile'])
            ->where('field', 'reporte|relief_form');
        Route::post('/staffing-incidents/{id}/attachments', [StaffingIncidentController::class, 'addFile']);
        Route::get('/staffing-incident-files/{fileId}/download', [StaffingIncidentController::class, 'downloadFile']);
        Route::delete('/staffing-incident-files/{fileId}', [StaffingIncidentController::class, 'destroyFile']);
    });

    // Staffing CRM — admin-only vendedor management: the material assets (vehicle, phone, etc.)
    // assigned to them. Unlike the /leads group above, this IS admin-panel-gated — a vendedor
    // manages her own leads but shouldn't reassign her own gear.
    Route::middleware(['capability:staffing.crm', 'admin-panel'])->group(function () {
        Route::get('/employee-assets', [EmployeeAssetController::class, 'index']);
        Route::post('/employee-assets', [EmployeeAssetController::class, 'store']);
        Route::put('/employee-assets/{id}', [EmployeeAssetController::class, 'update']);
        Route::delete('/employee-assets/{id}', [EmployeeAssetController::class, 'destroy']);
    });

    // Finanzas
    Route::get('/finanzas/summary', [FinancialSummaryController::class, 'summary']);
    Route::get('/finanzas/transactions', [FinancialSummaryController::class, 'transactions']);
    Route::get('/finanzas/product-sales', [FinancialSummaryController::class, 'productSales']);

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::put('/transactions/{id}', [TransactionController::class, 'update']);
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy']);
    Route::get('/transaction-audit-logs', [TransactionController::class, 'auditLogs']);

    Route::get('/credits', [CreditController::class, 'index']);
    Route::get('/credits/{id}/payments', [CreditController::class, 'payments']);
    Route::post('/credits/{id}/pay', [CreditController::class, 'pay']);
    Route::put('/credits/{id}', [CreditController::class, 'update']);
    Route::post('/credits/{id}/close', [CreditController::class, 'close']);
    Route::delete('/credits/{id}', [CreditController::class, 'destroy']);

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);

    // Daily Reports
    Route::get('/daily-reports', [DailyReportController::class, 'index']);
    // Antes de la ruta con {id} no hace falta cuidado: no colisionan, pero se
    // deja agrupada con el resto del recurso.
    Route::get('/daily-reports/pos-summary', [DailyReportController::class, 'posSummary']);
    Route::get('/daily-reports/dashboard-summary', [DailyReportController::class, 'dashboardSummary']);
    Route::post('/daily-reports', [DailyReportController::class, 'store']);
    Route::put('/daily-reports/{id}', [DailyReportController::class, 'update']);
    Route::delete('/daily-reports/{id}', [DailyReportController::class, 'destroy']);

    // POS
    Route::middleware(['feature:pos', 'perm:pos'])->group(function () {
        Route::get('/pos/pending', [PosController::class, 'pendingAppointments']);
        Route::get('/pos/products', [PosController::class, 'saleableProducts']);
        Route::get('/pos/products/{productId}/suggestions', [PosController::class, 'frequentlyBoughtTogether']);
        Route::post('/pos/sale', [PosController::class, 'recordSale']);
        Route::post('/pos/direct-sale', [PosController::class, 'directSale']);
        Route::post('/pos/direct-service-sale', [PosController::class, 'directServiceSale']);
        Route::get('/pos/transactions/{id}/refunds', [RefundController::class, 'index']);
        Route::post('/pos/transactions/{id}/refunds', [RefundController::class, 'store']);
        Route::get('/pos/transactions/{id}/exchanges', [ExchangeController::class, 'index']);
        Route::post('/pos/transactions/{id}/exchanges', [ExchangeController::class, 'store']);

        Route::middleware(['capability:commerce.catalog'])->group(function () {
            Route::get('/catalog-orders', [CatalogOrderController::class, 'index']);
            Route::get('/catalog-orders/pending-count', [CatalogOrderController::class, 'pendingCount']);
            Route::get('/catalog-orders/{id}', [CatalogOrderController::class, 'show']);
            Route::post('/catalog-orders/{id}/confirm', [CatalogOrderController::class, 'confirm']);
            Route::post('/catalog-orders/{id}/ready', [CatalogOrderController::class, 'markReady']);
            Route::post('/catalog-orders/{id}/cancel', [CatalogOrderController::class, 'cancel']);
        });

        Route::middleware(['capability:pos.standalone_tips'])->group(function () {
            Route::post('/pos/standalone-tip', [PosController::class, 'standaloneTip']);
        });

        // Compras en espera (tienda) — park an in-progress retail cart, resume or cancel it later.
        Route::get('/pos/held-sales', [PosHeldSaleController::class, 'index']);
        Route::post('/pos/held-sales', [PosHeldSaleController::class, 'store']);
        Route::post('/pos/held-sales/{id}/resume', [PosHeldSaleController::class, 'resume']);
        Route::delete('/pos/held-sales/{id}', [PosHeldSaleController::class, 'cancel']);
    });

    // Gift Cards
    Route::middleware('feature:gift_cards')->group(function () {
        Route::get('/gift-cards', [GiftCardController::class, 'index']);
        Route::post('/gift-cards', [GiftCardController::class, 'store']);
        Route::put('/gift-cards/{id}', [GiftCardController::class, 'update']);
        Route::put('/gift-cards/{id}/payment', [GiftCardController::class, 'savePayment']);
        Route::delete('/gift-cards/{id}/payment', [GiftCardController::class, 'removePayment']);
        Route::delete('/gift-cards/{id}', [GiftCardController::class, 'destroy']);
    });

    // Push subscriptions
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'dismiss']);

    // Aviso de cobro del servicio (solo el admin del negocio lo recibe; el resto 204)
    Route::get('/billing/notice', [BillingNoticeController::class, 'show']);

    // Reminders (admin-only manual trigger for testing)
    Route::post('/reminders/trigger', [ReminderController::class, 'trigger']);

    // WhatsApp — conecta/desconecta el numero del negocio y gestiona plantillas, admin-only
    // (un empleado normal no debe poder desconectar el canal ni tocar las plantillas).
    Route::middleware('admin-panel')->group(function () {
        Route::get('/whatsapp/instances', [WhatsAppController::class, 'instances']);
        Route::get('/whatsapp/config', [WhatsAppController::class, 'config']);
        Route::put('/whatsapp/config', [WhatsAppController::class, 'updateConfig']);
        Route::post('/whatsapp/instance', [WhatsAppController::class, 'createInstance']);
        Route::get('/whatsapp/qr', [WhatsAppController::class, 'qrCode']);
        Route::get('/whatsapp/status', [WhatsAppController::class, 'status']);
        Route::post('/whatsapp/disconnect', [WhatsAppController::class, 'disconnect']);
        Route::post('/whatsapp/test', [WhatsAppController::class, 'sendTest']);
        Route::get('/whatsapp/templates', [WhatsAppController::class, 'templates']);
        Route::post('/whatsapp/templates', [WhatsAppController::class, 'saveTemplate']);
        Route::delete('/whatsapp/templates/{id}', [WhatsAppController::class, 'deleteTemplate']);
    });
    Route::get('/whatsapp/variables', [WhatsAppController::class, 'variables']);

    // Superadmin only
    Route::middleware('superadmin')->prefix('admin')->group(function () {
        Route::get('/businesses', [SuperadminController::class, 'businesses']);
        Route::post('/businesses', [SuperadminController::class, 'store']);
        Route::put('/businesses/{id}', [SuperadminController::class, 'update']);
        Route::delete('/businesses/{id}', [SuperadminController::class, 'destroy']);
        Route::post('/businesses/{id}/suspend', [SuperadminController::class, 'suspend']);
        Route::post('/businesses/{id}/resume', [SuperadminController::class, 'resume']);
        Route::post('/businesses/{id}/restore', [SuperadminController::class, 'restore']);
        Route::post('/businesses/{id}/purge', [SuperadminController::class, 'purge']);
        Route::get('/businesses/{id}/admins', [SuperadminController::class, 'admins']);
        Route::put('/businesses/{id}/admins/{profileId}/password', [SuperadminController::class, 'resetAdminPassword']);
        Route::post('/businesses/{id}/admins/{profileId}/impersonate', [SuperadminController::class, 'impersonate']);
        Route::post('/owner-links', [SuperadminController::class, 'linkOwner']);
        Route::delete('/owner-links/{userId}', [SuperadminController::class, 'unlinkOwner']);
        Route::get('/businesses/{id}/audit-logs', [SuperadminController::class, 'auditLogs']);
        Route::get('/audit-logs', [SuperadminController::class, 'globalAuditLogs']);
        Route::get('/superadmins', [SuperadminController::class, 'superadmins']);
        Route::post('/superadmins', [SuperadminController::class, 'storeSuperadmin']);
        Route::post('/superadmins/{id}/revoke', [SuperadminController::class, 'revokeSuperadmin']);
        Route::post('/superadmins/{id}/restore', [SuperadminController::class, 'restoreSuperadmin']);
        Route::get('/features-matrix', [SuperadminController::class, 'featuresMatrix']);
        // Cobro del servicio de Luma por negocio (plan, avisos e historial de pagos)
        Route::get('/businesses/{id}/billing', [BusinessBillingController::class, 'show']);
        Route::put('/businesses/{id}/billing', [BusinessBillingController::class, 'update']);
        Route::post('/businesses/{id}/billing/payments', [BusinessBillingController::class, 'storePayment']);
        Route::delete('/businesses/{id}/billing/payments/{paymentId}', [BusinessBillingController::class, 'destroyPayment']);
    });
});
