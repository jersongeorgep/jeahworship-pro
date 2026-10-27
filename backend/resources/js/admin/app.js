import { createApp } from 'vue';
import { createPinia } from 'pinia';
import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';
import Tooltip from 'primevue/tooltip';

import App from './App.vue';
import router from './router';
import { useThemeStore } from './stores/theme';

import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Textarea from 'primevue/textarea';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Dropdown from 'primevue/dropdown';
import MultiSelect from 'primevue/multiselect';
import Tag from 'primevue/tag';
import ProgressBar from 'primevue/progressbar';
import Badge from 'primevue/badge';
import Chip from 'primevue/chip';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import Skeleton from 'primevue/skeleton';
import Message from 'primevue/message';
import Avatar from 'primevue/avatar';
import Menu from 'primevue/menu';
import SelectButton from 'primevue/selectbutton';
import ToggleSwitch from 'primevue/toggleswitch';
import Paginator from 'primevue/paginator';
import Checkbox from 'primevue/checkbox';
import RadioButton from 'primevue/radiobutton';
import ProgressSpinner from 'primevue/progressspinner';
import Divider from 'primevue/divider';
import VueApexCharts from 'vue3-apexcharts';

import 'primeicons/primeicons.css';
import './styles/app.css';

const app = createApp(App);

app.use(createPinia());
app.use(router);
app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: '.dark-mode',
            cssLayer: false,
        },
    },
});
app.use(ToastService);
app.use(ConfirmationService);
app.directive('tooltip', Tooltip);

const components = {
    Button,
    InputText,
    Password,
    Textarea,
    Dialog,
    Toast,
    ConfirmDialog,
    DataTable,
    Column,
    Dropdown,
    MultiSelect,
    Tag,
    ProgressBar,
    Badge,
    Chip,
    Tabs,
    TabList,
    Tab,
    TabPanels,
    TabPanel,
    Skeleton,
    Message,
    Avatar,
    Menu,
    SelectButton,
    ToggleSwitch,
    Paginator,
    Checkbox,
    RadioButton,
    ProgressSpinner,
    Divider,
};

app.component('apexchart', VueApexCharts);

for (const [name, component] of Object.entries(components)) {
    app.component(name, component);
}

const theme = useThemeStore();
theme.apply();

app.mount('#admin-app');
