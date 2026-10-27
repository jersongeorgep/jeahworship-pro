import { defineStore } from 'pinia';
import client, { getToken, setToken } from '../api/client';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: getToken(),
        user: null,
        loading: false,
        initialised: false,
        hydratePromise: null,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.token),
        permissions: (state) => state.user?.permissions || [],
        roles: (state) => state.user?.roles || [],

        has() {
            return (permission) =>
                this.roles.includes('super-admin') || this.permissions.includes(permission);
        },
        hasAny() {
            return (list = []) => list.some((permission) => this.has(permission));
        },
        canAccess() {
            return (permission) => !permission || this.has(permission);
        },
    },

    actions: {
        async login(payload) {
            this.loading = true;
            try {
                const { data } = await client.post('/auth/login', payload);
                this.setSession(data);
                return data;
            } finally {
                this.loading = false;
            }
        },

        async register(payload) {
            this.loading = true;
            try {
                const { data } = await client.post('/auth/register', payload);
                this.setSession(data);
                return data;
            } finally {
                this.loading = false;
            }
        },

        setSession(data) {
            this.token = data.access_token;
            this.user = data.user;
            setToken(data.access_token);
        },

        async hydrate() {
            if (this.initialised && this.user) return this.user;

            // Reuse an in-flight request so concurrent guard runs share one call.
            if (this.hydratePromise) return this.hydratePromise;

            if (!this.token) {
                this.initialised = true;
                return null;
            }

            this.hydratePromise = (async () => {
                try {
                    const { data } = await client.get('/auth/me');
                    this.user = data;
                } catch (error) {
                    this.user = null;
                    this.initialised = false;

                    // Only drop the session when the server explicitly rejects
                    // the token; keep it on transient/network errors so a later
                    // navigation can retry.
                    if (error?.response?.status === 401) {
                        this.token = null;
                        setToken(null);
                    }
                } finally {
                    this.hydratePromise = null;
                }

                return this.user;
            })();

            return this.hydratePromise;
        },

        async fetchMe() {
            const { data } = await client.get('/auth/me');
            this.user = data;
            return data;
        },

        async logout() {
            try {
                await client.post('/auth/logout');
            } catch {
                /* token may already be invalid */
            }
            this.token = null;
            this.user = null;
            setToken(null);
        },

        clear() {
            this.token = null;
            this.user = null;
            setToken(null);
        },
    },
});
