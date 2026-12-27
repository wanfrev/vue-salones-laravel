<?php

// PHP mirror of client/src/config/features.ts + client/src/config/niches/registry.ts.
// Keep both in sync manually — there is no shared source between the two stacks.
// This file only carries the flag/capability layer; per-niche client-profile field
// configs (NicheFields.vue) are a client-only UI concern and stay in the TS registry.

return [

    // When false, EnsureBusinessFeature logs what it WOULD have blocked (gate.would_deny) and
    // lets every request through. Flip to true only after reviewing those logs for a while —
    // this is the single switch protecting the live businesses from an unexpected 403 caused
    // by a feature the middleware discovers is actually in use but not flagged on.
    'enforce' => (bool) env('FEATURE_GATE_ENFORCE', false),

    'default_features' => [
        'pos' => true,
        'inventario' => true,
        'productos' => true,
        'proveedores' => true,
        // Added for the `tienda` niche (retail-only businesses turn these off via feature_defaults).
        // Default true so the 8 live businesses — none of which have these keys in the DB — resolve
        // to exactly today's behaviour.
        'agenda' => true,
        'calendario' => true,
        'servicios' => true,
        'multi_branch' => false,
        'employees_create_clients' => true,
        'employees_see_clients' => true,
        'gift_cards' => true,
        'disable_manager_inventory_edit' => false,
        'encargados_change_exchange_rate' => false,
        'encargados_change_employee_rate' => false,
        'disable_employee_commission_edit' => false,
        'encargado_product_commission_enabled' => false,
        // Default true to match client/src/config/features.ts — preserves today's unrestricted
        // behaviour for the 8 live businesses; only an explicit opt-out changes anything.
        'encargados_edit_clients' => true,
        'encargados_view_financial_summary' => false,
        'courtesy_charge_enabled' => false,
        'discount_enabled' => false,
        'pos_backdate_enabled' => false,
        'manual_reports' => false,
        'daily_report_autofill_from_pos' => false,
        'pos_direct_service_sale' => false,
        'enable_public_booking' => true,
        'hide_client_phone_from_employees' => false,
        'employees_recibo_only' => false,
        'whatsapp_available' => false,
        'whatsapp_reminders_enabled' => true,
        'reminder_24h_enabled' => true,
        'payroll_locked_exchange_rate' => false,
        'payroll_currency_breakdown_enabled' => false,
        'payroll_day_average_rate_enabled' => false,
        // Explicit opt-in for giving a non-tienda business full tienda-style retail treatment.
        // Deliberately separate from pos/productos — those default `true` for every niche purely
        // for nav visibility, so they can't signal that a business actually wants this experience.
        'retail_module_enabled' => false,
        // Staffing extras — each one is opt-in per business (superadmin toggles it), off by
        // default so no existing staffing business sees or does anything differently.
        'staffing_receivables' => false,
        'staffing_invoice_email' => false,
        'staffing_pay_stubs' => false,
        'staffing_doc_expiry' => false,
        'staffing_commissions' => false,
        'staffing_profitability' => false,
        'staffing_assignment_history' => false,
        'staffing_approval_stamp' => false,
        // Real product variants (structured attributes like Talla/Color) instead of the old
        // free-text-only product_variants.name. Default true — additive, no existing behaviour
        // depends on this being off.
        'product_variants_v2' => true,
    ],

    'niches' => [
        'salon' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'barberia' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'spa' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'mixto' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'dog_spa' => [
            'status' => 'creatable',
            'capabilities' => ['clients.pets'],
            'feature_defaults' => [],
        ],
        // No client-profile fields existed for these three before the registry (getNicheConfig()
        // returned null for all of them) — preserved here with no capabilities beyond vet's pets.
        'vet' => [
            'status' => 'creatable',
            'capabilities' => ['clients.pets', 'clients.medical'],
            'feature_defaults' => [],
        ],
        'nail_bar' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'centro_estetico' => [
            'status' => 'creatable',
            'capabilities' => ['pos.standalone_tips'],
            'feature_defaults' => [],
        ],
        'tienda' => [
            'status' => 'creatable',
            'capabilities' => ['catalog.products', 'commerce.pos', 'commerce.tax', 'commerce.catalog'],
            'feature_defaults' => [
                'agenda' => false,
                'calendario' => false,
                'servicios' => false,
                'gift_cards' => false,
                'pos' => true,
                'inventario' => true,
                'productos' => true,
                'proveedores' => true,
            ],
            'feature_locks' => [
                'agenda' => false,
                'calendario' => false,
                'servicios' => false,
            ],
        ],
        'odontologia' => [
            'status' => 'creatable',
            'capabilities' => ['dental.odontogram', 'dental.clinical_history', 'dental.endo_annex', 'dental.perio_annex', 'dental.periodontogram', 'dental.consent', 'dental.biofilm', 'dental.budget'],
            'feature_defaults' => [],
        ],
        // Consultorio psicológico — primera vertical del módulo clínico compartido (clinical.*).
        // Sin inventario/proveedores/gift cards por defecto (el superadmin puede reactivarlos: el
        // valor guardado gana sobre feature_defaults). `productos` se deja en su default porque el
        // POS lee el catálogo de productos — apagarlo rompería el cobro si se activa el gate.
        'psicologia' => [
            'status' => 'creatable',
            'capabilities' => ['clinical.intake', 'clinical.session_notes', 'clinical.treatment_plan', 'clinical.consent', 'clinical.assessments', 'clinical.reports', 'clinical.followup', 'clinical.audit', 'clinical.cases', 'clinical.attachments', 'clinical.diagrams', 'clinical.programs'],
            'feature_defaults' => [
                'gift_cards' => false,
                'inventario' => false,
                'proveedores' => false,
            ],
        ],
        'staffing' => [
            'status' => 'creatable',
            'capabilities' => ['staffing.timesheets', 'staffing.billing', 'staffing.crm', 'staffing.reports', 'staffing.spreadsheet', 'staffing.incidents'],
            'feature_defaults' => [
                'agenda' => false,
                'calendario' => false,
                'servicios' => false,
                'gift_cards' => false,
                'inventario' => false,
                'productos' => false,
                'proveedores' => false,
                'pos' => false,
            ],
            'feature_locks' => [
                'pos' => false,
                'inventario' => false,
                'productos' => false,
                'proveedores' => false,
            ],
            'locale' => 'en',
            'currency_mode' => 'single',
        ],
    ],

];
