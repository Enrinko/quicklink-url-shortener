import { createRouter, createWebHistory } from 'vue-router';
import { getToken } from './api';
import DashboardView from './views/DashboardView.vue';
import LoginView from './views/LoginView.vue';
import RegisterView from './views/RegisterView.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'dashboard', component: DashboardView, meta: { auth: true } },
        { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
        { path: '/register', name: 'register', component: RegisterView, meta: { guest: true } },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
});

router.beforeEach((to) => {
    const authenticated = Boolean(getToken());

    if (to.meta.auth && !authenticated) {
        return { name: 'login' };
    }
    if (to.meta.guest && authenticated) {
        return { name: 'dashboard' };
    }

    return true;
});

export default router;
