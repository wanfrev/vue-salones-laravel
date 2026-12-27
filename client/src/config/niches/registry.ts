import type { NicheDefinition } from './types'
import {
  HAIR_TYPE_OPTIONS, BEARD_STYLE_OPTIONS, FADE_OPTIONS, HAIR_LENGTH_OPTIONS,
  SKIN_TYPE_OPTIONS, MASSAGE_OPTIONS, PET_FIELDS, YES_NO_OPTIONS,
} from './fieldOptions'

export const NICHES: Record<string, NicheDefinition> = {
  salon: {
    id: 'salon',
    label: 'Salón de belleza',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Perfil capilar',
      fields: [
        { key: 'hair_type', label: 'Tipo de cabello', type: 'select', options: HAIR_TYPE_OPTIONS },
        { key: 'hair_length', label: 'Largo del cabello', type: 'select', options: HAIR_LENGTH_OPTIONS },
        { key: 'chemical_history', label: 'Historial de químicos', type: 'textarea', placeholder: 'Tintes, alisados, decoloraciones recientes...' },
      ],
    },
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  barberia: {
    id: 'barberia',
    label: 'Barbería',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Perfil de Cabello',
      fields: [
        { key: 'hair_type', label: 'Tipo de cabello', type: 'select', options: HAIR_TYPE_OPTIONS },
        { key: 'products_used', label: 'Productos que usa', type: 'input', placeholder: 'Ej: Pomada, cera, aceite' },
        {
          key: 'beard_style', label: 'Estilo de barba', type: 'select', options: BEARD_STYLE_OPTIONS,
          collapsibleGroup: 'barber_extra', collapsibleGroupLabel: 'Agregar estilo de barba y fade',
        },
        {
          key: 'fade_preference', label: 'Preferencia de fade', type: 'select', options: FADE_OPTIONS,
          collapsibleGroup: 'barber_extra',
        },
        { key: 'notes', label: 'Preferencias del Cliente', type: 'textarea', placeholder: 'Indicaciones específicas del corte...' },
      ],
    },
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  spa: {
    id: 'spa',
    label: 'Spa',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Perfil de bienestar',
      fields: [
        { key: 'skin_type', label: 'Tipo de piel', type: 'select', options: SKIN_TYPE_OPTIONS },
        { key: 'massage_preference', label: 'Preferencia de masaje', type: 'select', options: MASSAGE_OPTIONS },
        { key: 'allergies', label: 'Alergias o contraindicaciones', type: 'textarea', placeholder: 'Aceites esenciales, fragancias, condiciones médicas...' },
      ],
    },
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  mixto: {
    id: 'mixto',
    label: 'Mixto (Barbería + Salón + Spa)',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Perfil del Cliente',
      fields: [
        { key: 'hair_type', label: 'Tipo de cabello', type: 'select', options: HAIR_TYPE_OPTIONS },
        { key: 'hair_length', label: 'Largo del cabello', type: 'select', options: HAIR_LENGTH_OPTIONS },
        { key: 'products_used', label: 'Productos que usa', type: 'input', placeholder: 'Ej: Pomada, cera, aceite, shampoo' },
        {
          key: 'beard_style', label: 'Estilo de barba', type: 'select', options: BEARD_STYLE_OPTIONS,
          collapsibleGroup: 'barber_extra', collapsibleGroupLabel: 'Agregar estilo de barba y fade',
        },
        {
          key: 'fade_preference', label: 'Preferencia de fade', type: 'select', options: FADE_OPTIONS,
          collapsibleGroup: 'barber_extra',
        },
        { key: 'chemical_history', label: 'Historial de químicos', type: 'textarea', placeholder: 'Tintes, alisados, decoloraciones recientes...' },
        { key: 'skin_type', label: 'Tipo de piel', type: 'select', options: SKIN_TYPE_OPTIONS },
        { key: 'massage_preference', label: 'Preferencia de masaje', type: 'select', options: MASSAGE_OPTIONS },
        { key: 'allergies', label: 'Alergias o contraindicaciones', type: 'textarea', placeholder: 'Aceites esenciales, fragancias, condiciones médicas...' },
        { key: 'notes', label: 'Preferencias del Cliente', type: 'textarea', placeholder: 'Indicaciones específicas del corte, peinado o tratamiento...' },
      ],
    },
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  dog_spa: {
    id: 'dog_spa',
    label: 'Spa canino / Veterinaria',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Mascotas',
      fields: [...PET_FIELDS],
      listType: 'petList',
    },
    capabilities: ['clients.pets'],
    featureDefaults: {},
  },
  // No NICHE_FIELDS entry existed for these three before the registry — clientProfile: null
  // preserves that (getNicheConfig() returned null, so no niche section rendered).
  vet: {
    id: 'vet',
    label: 'Veterinaria',
    status: 'creatable',
    clientProfile: null,
    capabilities: ['clients.pets', 'clients.medical'],
    featureDefaults: {},
  },
  nail_bar: {
    id: 'nail_bar',
    label: 'Barra de uñas',
    status: 'creatable',
    clientProfile: null,
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  centro_estetico: {
    id: 'centro_estetico',
    label: 'Centro estético',
    status: 'creatable',
    clientProfile: null,
    capabilities: ['pos.standalone_tips'],
    featureDefaults: {},
  },
  tienda: {
    id: 'tienda',
    label: 'Tienda',
    status: 'creatable',
    clientProfile: null,
    capabilities: ['catalog.products', 'commerce.pos', 'catalog.requirements', 'commerce.tax', 'commerce.catalog'],
    featureDefaults: {
      agenda: false,
      calendario: false,
      servicios: false,
      gift_cards: false,
      pos: true,
      inventario: true,
      productos: true,
      proveedores: true,
    },
    featureLocks: {
      agenda: false,
      calendario: false,
      servicios: false,
    },
  },
  odontologia: {
    id: 'odontologia',
    label: 'Consultorio odontológico',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Antecedentes clínicos',
      fields: [
        { key: 'allergies_medications', label: 'Alergias y medicamentos', type: 'textarea', placeholder: 'Alergias a medicamentos/anestesia, medicamentos actuales...' },
        { key: 'medical_conditions', label: 'Condiciones médicas relevantes', type: 'textarea', placeholder: 'Diabetes, hipertensión, embarazo, marcapasos, trastornos de coagulación...' },
        { key: 'dental_insurance', label: 'Seguro dental / HCM', type: 'input', placeholder: 'Aseguradora y número de póliza (opcional)' },
      ],
    },
    capabilities: ['dental.odontogram', 'dental.clinical_history', 'dental.endo_annex', 'dental.perio_annex', 'dental.periodontogram', 'dental.consent', 'dental.biofilm', 'dental.budget'],
    featureDefaults: {},
    terminologyDefaults: {
      client: 'Paciente',
      clientPlural: 'Pacientes',
      appointment: 'Consulta',
      appointmentPlural: 'Consultas',
      service: 'Tratamiento',
      servicePlural: 'Tratamientos',
      employee: 'Odontólogo',
      employeePlural: 'Odontólogos',
      history: 'Historia clínica',
      historyPlural: 'Historias clínicas',
      professional: 'Odontólogo',
      professionalPlural: 'Odontólogos',
    },
    copy: {
      serviceNamePlaceholder: 'Ej: Limpieza dental, Extracción, Resina, Endodoncia',
      serviceDescriptionPlaceholder: 'Detalles del tratamiento...',
    },
  },
  psicologia: {
    id: 'psicologia',
    label: 'Consultorio psicológico',
    status: 'creatable',
    clientProfile: {
      sectionTitle: 'Antecedentes clínicos',
      fields: [
        { key: 'referred_by', label: 'Referido por', type: 'input', placeholder: 'Médico, familiar, institución... (opcional)' },
        { key: 'previous_therapy', label: '¿Ha recibido terapia antes?', type: 'select', options: YES_NO_OPTIONS },
        { key: 'current_medications', label: 'Medicación actual', type: 'textarea', placeholder: 'Medicamentos que toma actualmente, si aplica...' },
        // Menores de edad: tutor o representante legal. Colapsado para quien atiende solo adultos.
        {
          key: 'guardian_name', label: 'Nombre del tutor', type: 'input', placeholder: 'Madre, padre o representante legal',
          collapsibleGroup: 'guardian', collapsibleGroupLabel: 'Agregar datos del tutor (menores de edad)',
        },
        { key: 'guardian_relationship', label: 'Parentesco', type: 'input', placeholder: 'Ej: Madre, padre, tutor legal', collapsibleGroup: 'guardian' },
        { key: 'guardian_document', label: 'Documento del tutor', type: 'input', placeholder: 'Cédula o pasaporte', collapsibleGroup: 'guardian' },
        { key: 'guardian_phone', label: 'Teléfono del tutor', type: 'input', placeholder: '0414-0000000', collapsibleGroup: 'guardian' },
        { key: 'guardian_share_info', label: '¿Se puede entregar información al tutor?', type: 'select', options: YES_NO_OPTIONS, collapsibleGroup: 'guardian' },
      ],
    },
    capabilities: ['clinical.intake', 'clinical.session_notes', 'clinical.treatment_plan', 'clinical.consent', 'clinical.assessments', 'clinical.reports', 'clinical.followup', 'clinical.audit', 'clinical.cases', 'clinical.attachments', 'clinical.diagrams', 'clinical.programs'],
    // Mirror of config/niches.php. Sin inventario/proveedores/gift cards por defecto; `productos`
    // se deja prendido porque el POS lee el catálogo. El valor guardado por superadmin gana.
    featureDefaults: {
      gift_cards: false,
      inventario: false,
      proveedores: false,
    },
    terminologyDefaults: {
      client: 'Paciente',
      clientPlural: 'Pacientes',
      appointment: 'Sesión',
      appointmentPlural: 'Sesiones',
      service: 'Tipo de sesión',
      servicePlural: 'Tipos de sesión',
      employee: 'Psicólogo',
      employeePlural: 'Psicólogos',
      history: 'Historia clínica',
      historyPlural: 'Historias clínicas',
      professional: 'Psicólogo',
      professionalPlural: 'Psicólogos',
    },
    copy: {
      serviceNamePlaceholder: 'Ej: Psicoterapia individual, Terapia de pareja, Evaluación inicial',
      serviceDescriptionPlaceholder: 'Detalles de la modalidad de sesión...',
    },
  },
  staffing: {
    id: 'staffing',
    label: 'Staffing',
    status: 'creatable',
    clientProfile: null,
    capabilities: ['staffing.timesheets', 'staffing.billing', 'staffing.crm', 'staffing.reports', 'staffing.spreadsheet', 'staffing.incidents'],
    featureDefaults: {
      agenda: false,
      calendario: false,
      servicios: false,
      gift_cards: false,
      inventario: false,
      productos: false,
      proveedores: false,
      pos: false,
    },
    featureLocks: {
      pos: false,
      inventario: false,
      productos: false,
      proveedores: false,
    },
    locale: 'en',
    currencyMode: 'single',
  },
}

export const UNKNOWN_NICHE: NicheDefinition = {
  id: '__unknown__',
  label: 'Sin configurar',
  status: 'legacy',
  clientProfile: null,
  capabilities: [],
  featureDefaults: {},
}

/** Never throws, never returns null/undefined — an unregistered id resolves to zero capabilities and zero defaults, i.e. today's behaviour for free-text niches. */
export function getNiche(nicheType?: string | null): NicheDefinition {
  if (!nicheType) return UNKNOWN_NICHE
  return NICHES[nicheType] ?? UNKNOWN_NICHE
}

export function creatableNiches(): NicheDefinition[] {
  return Object.values(NICHES).filter(n => n.status === 'creatable')
}

export function creatableIds(): string[] {
  return creatableNiches().map(n => n.id)
}
