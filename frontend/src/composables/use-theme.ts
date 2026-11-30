import { onMounted, onUnmounted, ref, watch } from 'vue'

export type ThemePreference = 'system' | 'light' | 'dark'
const storageKey = 'oz-portal-theme'

export function useTheme() {
  const preference = ref<ThemePreference>('system')
  let media: MediaQueryList | undefined

  function applyTheme() {
    const dark = preference.value === 'dark' || (preference.value === 'system' && media?.matches === true)
    document.documentElement.classList.toggle('app-dark', dark)
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light'
  }

  onMounted(() => {
    try {
      const saved = localStorage.getItem(storageKey)
      if (saved === 'light' || saved === 'dark' || saved === 'system') preference.value = saved
    } catch {
      // Storage is optional, for example when browser privacy settings block it.
    }
    media = window.matchMedia('(prefers-color-scheme: dark)')
    media.addEventListener('change', applyTheme)
    applyTheme()
  })

  watch(preference, (value) => {
    applyTheme()
    try {
      localStorage.setItem(storageKey, value)
    } catch {
      // The selection still works during the current page session.
    }
  })

  onUnmounted(() => media?.removeEventListener('change', applyTheme))
  return { preference }
}
