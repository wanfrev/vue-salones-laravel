import { describe, it, expect } from 'vitest'
import { resolveNavigation, type NavContext, type NavTarget } from './navigationGuard'
import type { AuthProfile } from '../types/auth'

function makeProfile(overrides: Partial<AuthProfile> = {}): AuthProfile {
  return {
    id: 'p1',
    business_id: 'b1',
    branch_id: null,
    full_name: 'Test',
    role: 'empleado',
    phone: null,
    avatar_url: null,
    ...overrides,
  }
}

function makeCtx(overrides: Partial<NavContext> = {}): NavContext {
  return {
    loading: false,
    isAuthenticated: true,
    isCajeroProfile: false as boolean,
    role: 'empleado',
    profile: makeProfile(),
    // Every feature defaults "on" here except employees_recibo_only, which is a restrictive
    // flag (default false in production) — leaving it true by default would make every
    // /dashboard/* test below look like the "empleados solo ven su recibo" mode is active.
    hasFeature: (key) => key !== 'employees_recibo_only',
    // Same for staffing.timesheets: a salon/general fixture should not look like a staffing niche.
    hasCapability: (c) => c !== 'staffing.timesheets',
    ...overrides,
  }
}

function target(path: string, meta: NavTarget['meta'] = {}): NavTarget {
  return { path, meta }
}

describe('resolveNavigation — loading', () => {
  it('allows a public route while auth is still loading', () => {
    expect(resolveNavigation(target('/', { public: true }), makeCtx({ loading: true }))).toBeUndefined()
  })

  it('sends everything else to / while auth is loading', () => {
    expect(resolveNavigation(target('/admin', { adminOnly: true }), makeCtx({ loading: true }))).toBe('/')
  })
})

describe('resolveNavigation — public routes', () => {
  it('lets an unauthenticated user reach a public route', () => {
    expect(resolveNavigation(target('/', { public: true }), makeCtx({ isAuthenticated: false }))).toBeUndefined()
  })

  it('bounces an authenticated non-cajero away from a public route to their role home', () => {
    const result = resolveNavigation(target('/', { public: true }), makeCtx({ role: 'admin' }))
    expect(result).toBe('/admin')
  })

  it('bounces an authenticated cajero away from a public route to /admin/pos', () => {
    const result = resolveNavigation(target('/', { public: true }), makeCtx({ isCajeroProfile: true, role: 'cajero' }))
    expect(result).toBe('/admin/pos')
  })
})

describe('resolveNavigation — requiresAuth', () => {
  it('redirects an unauthenticated user to / on a requiresAuth route', () => {
    expect(resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), makeCtx({ isAuthenticated: false }))).toBe('/')
  })

  it('allows an authenticated user through', () => {
    expect(resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), makeCtx())).toBeUndefined()
  })
})

describe('resolveNavigation — superadminOnly', () => {
  it('bounces a non-superadmin away', () => {
    const result = resolveNavigation(target('/superadmin', { superadminOnly: true }), makeCtx({ role: 'admin' }))
    expect(result).toBe('/admin')
  })

  it('allows a superadmin through', () => {
    expect(resolveNavigation(target('/superadmin', { superadminOnly: true }), makeCtx({ role: 'superadmin' }))).toBeUndefined()
  })
})

describe('resolveNavigation — cajero allowlist', () => {
  const cajeroCtx = makeCtx({ isCajeroProfile: true, role: 'cajero' })

  it('redirects any /dashboard/* route to /admin/pos', () => {
    expect(resolveNavigation(target('/dashboard/historial', { requiresAuth: true }), cajeroCtx)).toBe('/admin/pos')
  })

  it('redirects a superadminOnly route to /admin/pos instead of the normal role-home bounce', () => {
    expect(resolveNavigation(target('/superadmin', { superadminOnly: true }), cajeroCtx)).toBe('/admin/pos')
  })

  it('redirects any other /admin/* route to /admin/pos', () => {
    expect(resolveNavigation(target('/admin/inventario', { adminOnly: true }), cajeroCtx)).toBe('/admin/pos')
  })

  it('allows /admin/pos itself', () => {
    expect(resolveNavigation(target('/admin/pos', { adminOnly: true }), cajeroCtx)).toBeUndefined()
  })

  it('allows /admin/configuracion for cajero', () => {
    expect(resolveNavigation(target('/admin/configuracion', { adminOnly: true }), cajeroCtx)).toBeUndefined()
  })

  it('is not subject to the adminOnly role check at all (it returns before that branch)', () => {
    // A cajero role literal fails isAdminPanelRole, but the cajero block must intercept
    // /admin/pos and /admin/configuracion before that check is ever reached.
    expect(resolveNavigation(target('/admin/pos', { adminOnly: true }), cajeroCtx)).toBeUndefined()
    expect(resolveNavigation(target('/admin/configuracion', { adminOnly: true }), cajeroCtx)).toBeUndefined()
  })

  it('the synthetic cajero encoding (empleado + disable_agenda + disable_inventory_edit) behaves identically once isCajeroProfile is derived', () => {
    const syntheticCtx = makeCtx({
      isCajeroProfile: true,
      role: 'cajero',
      profile: makeProfile({ role: 'empleado', disable_agenda: true, disable_inventory_edit: true }),
    })
    expect(resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), syntheticCtx)).toBe('/admin/pos')
    expect(resolveNavigation(target('/admin/configuracion', { adminOnly: true }), syntheticCtx)).toBeUndefined()
  })
})

describe('resolveNavigation — adminOnly', () => {
  it('bounces empleado away from an adminOnly route', () => {
    const result = resolveNavigation(target('/admin/inventario', { adminOnly: true }), makeCtx({ role: 'empleado' }))
    expect(result).toBe('/dashboard/agenda')
  })

  it('allows empleado through /admin/configuracion despite adminOnly meta', () => {
    expect(resolveNavigation(target('/admin/configuracion', { adminOnly: true }), makeCtx({ role: 'empleado' }))).toBeUndefined()
  })

  for (const role of ['admin', 'superadmin', 'encargado'] as const) {
    it(`allows ${role} through an adminOnly route`, () => {
      expect(resolveNavigation(target('/admin/inventario', { adminOnly: true }), makeCtx({ role }))).toBeUndefined()
    })
  }
})

describe('resolveNavigation — admin-panel roles bounced out of /dashboard/*', () => {
  for (const role of ['admin', 'superadmin', 'encargado'] as const) {
    it(`redirects ${role} away from /dashboard/* to their role home`, () => {
      const result = resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), makeCtx({ role }))
      expect(result).not.toBeUndefined()
      expect(result).not.toBe('/dashboard/agenda')
    })
  }

  it('allows empleado to stay on /dashboard/*', () => {
    expect(resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), makeCtx({ role: 'empleado' }))).toBeUndefined()
  })

  for (const path of ['/dashboard/comisiones', '/dashboard/recibo', '/dashboard/pagos']) {
    it(`allows encargado through ${path} (their own commission/salary report)`, () => {
      expect(resolveNavigation(target(path, { requiresAuth: true }), makeCtx({ role: 'encargado' }))).toBeUndefined()
    })
  }

  for (const role of ['admin', 'superadmin'] as const) {
    it(`still redirects ${role} away from /dashboard/comisiones`, () => {
      const result = resolveNavigation(target('/dashboard/comisiones', { requiresAuth: true }), makeCtx({ role }))
      expect(result).not.toBeUndefined()
    })
  }
})

describe('resolveNavigation — employees_recibo_only business setting', () => {
  const withFlag = (overrides: Partial<NavContext> = {}) => makeCtx({
    role: 'empleado',
    hasFeature: (key) => key === 'employees_recibo_only',
    ...overrides,
  })

  it('allows an empleado through /dashboard/recibo', () => {
    expect(resolveNavigation(target('/dashboard/recibo', { requiresAuth: true }), withFlag())).toBeUndefined()
  })

  it('allows an empleado with employees_recibo_only through /admin/configuracion', () => {
    expect(resolveNavigation(target('/admin/configuracion', { adminOnly: true }), withFlag())).toBeUndefined()
  })

  for (const path of ['/dashboard/agenda', '/dashboard/historial', '/dashboard/comisiones', '/dashboard/clientes']) {
    it(`redirects an empleado away from ${path} to /dashboard/recibo`, () => {
      expect(resolveNavigation(target(path, { requiresAuth: true }), withFlag())).toBe('/dashboard/recibo')
    })
  }

  it('does not affect encargado/admin — only the empleado role', () => {
    const result = resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), withFlag({ role: 'encargado' }))
    expect(result).not.toBe('/dashboard/recibo')
  })

  it('leaves empleado navigation alone when the flag is off', () => {
    expect(resolveNavigation(target('/dashboard/agenda', { requiresAuth: true }), makeCtx({ role: 'empleado' }))).toBeUndefined()
  })
})

describe('resolveNavigation — meta.gate: hideIfAgendaDisabled', () => {
  const gateTarget = target('/dashboard/agenda', { requiresAuth: true, gate: { feature: 'agenda' as any, hideIfAgendaDisabled: true } })

  it('redirects when disable_agenda is true', () => {
    const result = resolveNavigation(gateTarget, makeCtx({ profile: makeProfile({ disable_agenda: true }) }))
    expect(result).toBe('/dashboard/historial')
  })

  it('allows when disable_agenda is false', () => {
    expect(resolveNavigation(gateTarget, makeCtx({ profile: makeProfile({ disable_agenda: false }) }))).toBeUndefined()
  })

  it('allows when disable_agenda is undefined (default)', () => {
    expect(resolveNavigation(gateTarget, makeCtx({ profile: makeProfile() }))).toBeUndefined()
  })
})

describe('resolveNavigation — meta.gate: capability (replaces the /consultorio path-string check)', () => {
  const adminConsultorio = target('/admin/consultorio', { adminOnly: true, gate: { capability: 'clients.pets' as any } })
  const employeeConsultorio = target('/dashboard/consultorio', { requiresAuth: true, gate: { capability: 'clients.pets' as any, profileFlag: 'can_access_consultorio' } })

  it('blocks admin access when the niche lacks the pets capability', () => {
    const result = resolveNavigation(adminConsultorio, makeCtx({ role: 'admin', hasCapability: () => false }))
    expect(result).toBe('/admin')
  })

  it('allows admin access when the niche has the pets capability, regardless of can_access_consultorio', () => {
    // Mirrors the original: the admin-side route never checked can_access_consultorio at all.
    const result = resolveNavigation(adminConsultorio, makeCtx({
      role: 'admin',
      hasCapability: () => true,
      profile: makeProfile({ role: 'admin', can_access_consultorio: false }),
    }))
    expect(result).toBeUndefined()
  })

  it('blocks an employee when the niche lacks the pets capability', () => {
    const result = resolveNavigation(employeeConsultorio, makeCtx({ hasCapability: () => false }))
    expect(result).toBe('/dashboard/agenda')
  })

  it('blocks an employee with can_access_consultorio explicitly false', () => {
    const result = resolveNavigation(employeeConsultorio, makeCtx({
      hasCapability: (c) => c === 'clients.pets',
      profile: makeProfile({ can_access_consultorio: false }),
    }))
    expect(result).toBe('/dashboard/agenda')
  })

  it('allows an employee with can_access_consultorio defaulted (undefined)', () => {
    const result = resolveNavigation(employeeConsultorio, makeCtx({
      hasCapability: () => true,
      profile: makeProfile(),
    }))
    expect(result).toBeUndefined()
  })
})

describe('resolveNavigation — meta.gate: feature (replaces the /dashboard/clientes employees_see_clients check)', () => {
  const clientesTarget = target('/dashboard/clientes', { requiresAuth: true, gate: { feature: 'employees_see_clients' as any } })

  it('blocks when the feature is off', () => {
    // Stub only the feature under test — a blanket `() => false` would also turn `agenda`
    // off, and the role home then correctly becomes /dashboard/historial rather than
    // /dashboard/agenda, which is a different assertion than this test intends to make.
    const result = resolveNavigation(clientesTarget, makeCtx({ hasFeature: (k) => k !== 'employees_see_clients' && k !== 'employees_recibo_only' }))
    expect(result).toBe('/dashboard/agenda')
  })

  it('allows when the feature is on', () => {
    expect(resolveNavigation(clientesTarget, makeCtx({ hasFeature: (k) => k !== 'employees_recibo_only' }))).toBeUndefined()
  })

  it('bounces to recibo, not agenda, when the blocked employee also has no agenda/servicios feature', () => {
    // Guards against a redirect loop: /dashboard/agenda is itself gated on `agenda`, so
    // sending an agenda-less employee there would bounce a second time. Recibo (not historial)
    // because historial is a service-history list — meaningless with servicios off too (the
    // tienda case), whereas recibo has no gate for non-staffing niches.
    const result = resolveNavigation(clientesTarget, makeCtx({ hasFeature: () => false, hasCapability: () => false }))
    expect(result).toBe('/dashboard/recibo')
  })
})

describe('resolveNavigation — staffing empleado (no /dashboard/recibo)', () => {
  const staffingEmployeeCtx = (overrides: Partial<NavContext> = {}) => makeCtx({
    role: 'empleado',
    hasFeature: () => false,
    hasCapability: (c) => c === 'staffing.timesheets' || c === 'staffing.crm',
    ...overrides,
  })

  it('redirects a staffing empleado from / to /dashboard/crm', () => {
    expect(resolveNavigation(target('/', { public: true }), staffingEmployeeCtx())).toBe('/dashboard/crm')
  })

  it('redirects a staffing empleado away from /dashboard/recibo to /dashboard/crm without looping', () => {
    const reciboTarget = target('/dashboard/recibo', { requiresAuth: true, gate: { hideIfCapability: 'staffing.timesheets' as any } })
    expect(resolveNavigation(reciboTarget, staffingEmployeeCtx())).toBe('/dashboard/crm')
    expect(resolveNavigation(reciboTarget, staffingEmployeeCtx({ hasFeature: (k) => k === 'employees_recibo_only' }))).toBe('/dashboard/crm')
  })

  it('allows a staffing empleado through /dashboard/crm even if employees_recibo_only is true', () => {
    const crmTarget = target('/dashboard/crm', { requiresAuth: true, gate: { capability: 'staffing.crm' as any } })
    expect(resolveNavigation(crmTarget, staffingEmployeeCtx({ hasFeature: (k) => k === 'employees_recibo_only' }))).toBeUndefined()
  })
})

describe('resolveNavigation — happy path', () => {
  it('allows a fully permitted navigation with no applicable gate', () => {
    expect(resolveNavigation(target('/dashboard/historial', { requiresAuth: true }), makeCtx())).toBeUndefined()
  })
})
