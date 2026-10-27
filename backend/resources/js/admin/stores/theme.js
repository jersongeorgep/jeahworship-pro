import { defineStore } from 'pinia';

const KEY = 'admin_theme';

export const useThemeStore = defineStore('theme', {
    state: () => ({
        dark: localStorage.getItem(KEY) === 'dark',
    }),

    actions: {
        apply() {
            document.documentElement.classList.toggle('dark-mode', this.dark);
            document.documentElement.style.colorScheme = this.dark ? 'dark' : 'light';
        },
        toggle() {
            this.dark = !this.dark;
            localStorage.setItem(KEY, this.dark ? 'dark' : 'light');
            this.apply();
        },
    },
});
