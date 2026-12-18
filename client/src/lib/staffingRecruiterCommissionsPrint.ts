import type { RecruiterWeeklyCommissionsResponse } from '../services/staffing/staffingRecruitersService'

const esc = (value: string | number | null | undefined): string =>
  String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] as string))

const fmtMoney = (n: number) => `$${n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`

const fmtRate = (type: string | null, value: number | null, basis: string | null): string => {
  if (!type || value == null) return '—'
  if (type === 'flat_per_hour') return `$${Number(value).toFixed(2)}/h`
  const basisMap: Record<string, string> = { gross: 'Bruto', invoice: 'Facturado', margin: 'Margen', payout: 'Neto' }
  return `${Number(value).toFixed(value % 1 === 0 ? 0 : 2)}% ${basisMap[basis ?? 'gross'] ?? ''}`.trim()
}

/**
 * Opens a standalone printable summary for weekly recruiter commissions — same clean
 * new-window pattern as printStaffingDepositList.
 */
export function printRecruiterCommissions(summary: RecruiterWeeklyCommissionsResponse, agencyName: string): void {
  const activeRecruiters = summary.recruiters.filter(r => r.lines.length > 0 || r.payout)

  const blocks = activeRecruiters.map((r) => {
    const rowsHtml = r.lines.map(l => `
      <tr>
        <td>${esc(l.employeeName)}</td>
        <td>${esc(l.companyName)}${l.role ? ` · ${esc(l.role)}` : ''}</td>
        <td class="num">${l.totalHours.toFixed(2)} h</td>
        <td class="num">${l.baseAmount != null && l.commissionType === 'percentage' ? fmtMoney(l.baseAmount) : '—'}</td>
        <td class="num">${esc(fmtRate(l.commissionType, l.commissionValue, l.commissionBasis))}</td>
        <td class="num"><strong>${fmtMoney(l.commission)}</strong></td>
      </tr>
    `).join('')

    const statusLabel = r.payout ? `PAGADO (${r.payout.paidAt.slice(0, 10)})` : 'PENDIENTE'

    return `
      <div class="recruiter-block">
        <div class="recruiter-header">
          <div>
            <h2>${esc(r.recruiterName)}</h2>
            <p class="muted">Tarifa: ${esc(fmtRate(r.commissionType, r.commissionValue, r.commissionBasis))} · Estado: <strong>${esc(statusLabel)}</strong></p>
          </div>
          <div class="recruiter-total">${fmtMoney(r.totalCommission)}</div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Empleado</th>
              <th>Empresa / Rol</th>
              <th class="num">Horas</th>
              <th class="num">Base</th>
              <th class="num">Tarifa</th>
              <th class="num">Comisión</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
          <tfoot>
            <tr>
              <td colspan="2">Subtotal ${esc(r.recruiterName)} (${r.employeesWorked} empleados)</td>
              <td class="num">${r.totalHours.toFixed(2)} h</td>
              <td colspan="2"></td>
              <td class="num">${fmtMoney(r.totalCommission)}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    `
  }).join('')

  const html = `<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Comisiones de reclutadores - ${esc(summary.weekStart)}</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #1a1a1a; margin: 36px; font-size: 13px; }
  h1 { font-size: 20px; margin: 0 0 4px; }
  h2 { font-size: 15px; margin: 0 0 2px; }
  .muted { color: #666; margin: 0; font-size: 12px; }
  .header { margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 12px; }
  .recruiter-block { margin-bottom: 24px; page-break-inside: avoid; }
  .recruiter-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; }
  .recruiter-total { font-size: 16px; font-weight: bold; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
  th { background: #f2f2f2; font-size: 11px; text-transform: uppercase; }
  td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
  tfoot td { font-weight: bold; background: #fafafa; }
  .grand-total { margin-top: 20px; text-align: right; font-size: 16px; font-weight: bold; border-top: 2px solid #1a1a1a; padding-top: 10px; }
  @media print { body { margin: 14mm; } }
</style></head>
<body>
  <div class="header">
    <h1>${esc(agencyName)}</h1>
    <p class="muted">Comisiones semanales de reclutadores — Semana ${esc(summary.weekStart)} al ${esc(summary.weekEnd)}</p>
  </div>

  ${blocks}

  <div class="grand-total">
    Total horas reclutadas: ${summary.totals.totalHours.toFixed(2)} h · Total a pagar a reclutadores: ${fmtMoney(summary.totals.totalCommission)}
  </div>

  <script>window.onload = () => window.print()</script>
</body></html>`

  const win = window.open('', '_blank')
  if (!win) return
  win.document.open()
  win.document.write(html)
  win.document.close()
}
