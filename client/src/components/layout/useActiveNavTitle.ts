import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useBusinessStore } from '../../store/business'
import { useI18n, messageCatalog, type MessageKey } from '../../i18n'
import { sidebarSections, type SidebarLink } from './sidebarLinks'
import { matchNavPath } from './sidebarActive'

const allLinks: SidebarLink[] = sidebarSections.flatMap((section) =>
  section.links.flatMap((link) => (link.children?.length ? link.children : [link])),
)
const allPaths: string[] = Array.from(new Set(allLinks.map((link) => link.to)))

/**
 * Resuelve el nombre del módulo activo para mostrarlo como miga de pan en la barra superior.
 * Respeta las traducciones y la terminología personalizada del negocio igual que la sidebar.
 */
export function useActiveNavTitle() {
  const route = useRoute()
  const businessStore = useBusinessStore()
  const { t, locale } = useI18n()

  const activeNavTitle = computed<string>(() => {
    const matchedPath = matchNavPath(route.path, allPaths)
    if (!matchedPath) return ''

    const link = allLinks.find((item) => item.to === matchedPath)
    if (!link) return ''

    if (locale.value !== 'es') {
      const key = `nav.${link.label}`
      if (key in messageCatalog.en) return t(key as MessageKey)
    }

    if (link.labelKey) {
      const term = (businessStore.terminology as Record<string, string>)[link.labelKey]
      if (term) return term
    }

    return link.label
  })

  return { activeNavTitle }
}
