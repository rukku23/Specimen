import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { apiRequest, getStoredToken, setStoredToken } from '../api/client';
import { useBoardStore } from './board';
import { useBoardsStore } from './boards';

export const useAuthStore = defineStore('auth', () => {
    const token = ref(getStoredToken());
    const user = ref(null);
    const initialized = ref(false);

    const isAuthenticated = computed(() => Boolean(token.value));

    function setSession(newToken, newUser) {
        token.value = newToken;
        user.value = newUser;
        setStoredToken(newToken);
    }

    function clearAuth() {
        token.value = null;
        user.value = null;
        setStoredToken(null);
        useBoardStore().reset();
        useBoardsStore().reset();
    }

    async function fetchUser() {
        if (!token.value) {
            initialized.value = true;
            return;
        }

        try {
            user.value = await apiRequest('/user');
        } catch {
            // 401 handler clears auth automatically; network error keeps token for retry
        } finally {
            initialized.value = true;
        }
    }

    async function register(name, email, password) {
        const data = await apiRequest('/register', {
            method: 'POST',
            body: { name, email, password },
            handleUnauthorized: false,
        });
        setSession(data.token, data.user);
    }

    async function login(email, password) {
        const data = await apiRequest('/login', {
            method: 'POST',
            body: { email, password },
            handleUnauthorized: false,
        });
        setSession(data.token, data.user);
    }

    async function logout() {
        try {
            await apiRequest('/logout', { method: 'POST', handleUnauthorized: false });
        } catch {
            // Even if the token was already revoked, clear local session
        } finally {
            clearAuth();
        }
    }

    return {
        token,
        user,
        initialized,
        isAuthenticated,
        fetchUser,
        register,
        login,
        logout,
        clearAuth,
    };
});
