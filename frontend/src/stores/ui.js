import { defineStore } from 'pinia'
import { Notify } from 'quasar'

const MINI_KEY = 'vrms_sb_mini'

export const useUiStore = defineStore('ui', {
  state: () => ({
    sidebarMini: localStorage.getItem(MINI_KEY) === '1',
    focusIncidentId: null,
  }),

  actions: {
    toggleSidebar() {
      this.sidebarMini = !this.sidebarMini
      localStorage.setItem(MINI_KEY, this.sidebarMini ? '1' : '0')
    },

    toast(message, type = 'positive') {
      Notify.create({
        message,
        color: type === 'negative' ? 'negative' : type === 'warning' ? 'warning' : 'dark',
        position: 'bottom',
        timeout: 2600,
      })
    },
  },
})
