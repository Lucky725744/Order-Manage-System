import { createApp } from 'vue'
import { createPinia } from 'pinia'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Aura from '@primevue/themes/aura'

import Avatar from 'primevue/avatar'
import Button from 'primevue/button'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import DatePicker from 'primevue/datepicker'
import Dialog from 'primevue/dialog'
import FloatLabel from 'primevue/floatlabel'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import MultiSelect from 'primevue/multiselect'
import Select from 'primevue/select'
import Tag from 'primevue/tag'
import ToggleSwitch from 'primevue/toggleswitch'
import Textarea from 'primevue/textarea'

import App from './App.vue'
import router from './router'
import { useThemeStore } from './stores/theme'
import './assets/main.css'

const app = createApp(App)
const pinia = createPinia()

app.use(PrimeVue, { theme: { preset: Aura, options: { darkModeSelector: '.app-dark' } } })
app.use(ToastService)
app.use(pinia)
app.use(router)
useThemeStore(pinia)

const uiComponents = {
  Avatar,
  Button,
  Column,
  DataTable,
  DatePicker,
  Dialog,
  Dropdown: Select,
  FloatLabel,
  InputText,
  Message,
  MultiSelect,
  Select,
  Tag,
  ToggleSwitch,
  Textarea,
}

Object.entries(uiComponents).forEach(([name, component]) => app.component(name, component))

app.mount('#app')
