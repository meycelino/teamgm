import { computed, ref } from 'vue';

type ThemeMode = 'light' | 'dark';

const STORAGE_KEY = 'mwork-theme';
const theme = ref<ThemeMode>('light');
let initialized = false;

function applyTheme(nextTheme: ThemeMode) {
    theme.value = nextTheme;

    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', nextTheme === 'dark');
        document.documentElement.setAttribute('data-theme', nextTheme);
    }

    if (typeof window !== 'undefined') {
        window.localStorage.setItem(STORAGE_KEY, nextTheme);
    }
}

export function initializeTheme() {
    if (initialized) {
        return;
    }

    initialized = true;

    if (typeof window === 'undefined') {
        return;
    }

    const storedTheme = window.localStorage.getItem(STORAGE_KEY);
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    applyTheme(storedTheme === 'dark' || storedTheme === 'light'
        ? storedTheme
        : (prefersDark ? 'dark' : 'light'));
}

export function useTheme() {
    initializeTheme();

    const isDark = computed(() => theme.value === 'dark');

    function setTheme(nextTheme: ThemeMode) {
        applyTheme(nextTheme);
    }

    function toggleTheme() {
        applyTheme(theme.value === 'dark' ? 'light' : 'dark');
    }

    return {
        theme: computed(() => theme.value),
        isDark,
        setTheme,
        toggleTheme,
    };
}
