import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import ui from '@nuxt/ui/vue-plugin'
import UButton from '@nuxt/ui/components/Button.vue'
import UCheckbox from '@nuxt/ui/components/Checkbox.vue'
import USelect from '@nuxt/ui/components/Select.vue'
import '@fontsource-variable/bricolage-grotesque'
import './style.css'
import App from './App.vue'
import { routes, guard } from './router'

const router = createRouter({ history: createWebHistory(), routes })
router.beforeEach(guard)

createApp(App)
  .use(router)
  .use(ui)
  .component('UButton', UButton)
  .component('UCheckbox', UCheckbox)
  .component('USelect', USelect)
  .mount('#app')