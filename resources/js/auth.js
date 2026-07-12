import { ref } from 'vue';
import { api, getToken, setToken } from './api';

export const currentUser = ref(null);

export async function loadUser() {
    if (!getToken()) {
        return null;
    }

    try {
        const { data } = await api('/me');
        currentUser.value = data;

        return data;
    } catch {
        setToken(null);
        currentUser.value = null;

        return null;
    }
}

export async function login(credentials) {
    const data = await api('/auth/login', { method: 'POST', body: credentials });
    setToken(data.token);
    currentUser.value = data.user;
}

export async function register(payload) {
    const data = await api('/auth/register', { method: 'POST', body: payload });
    setToken(data.token);
    currentUser.value = data.user;
}

export async function logout() {
    try {
        await api('/auth/logout', { method: 'POST' });
    } finally {
        setToken(null);
        currentUser.value = null;
    }
}
