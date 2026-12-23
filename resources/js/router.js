import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from './stores/auth';
import LoginPage from './pages/LoginPage.vue';
import RegisterPage from './pages/RegisterPage.vue';
import BoardsPage from './pages/BoardsPage.vue';
import SpaceLayout from './pages/SpaceLayout.vue';
import SpaceSummaryPage from './pages/space/SpaceSummaryPage.vue';
import SpaceWorkPage from './pages/space/SpaceWorkPage.vue';
import SpaceBoardPage from './pages/space/SpaceBoardPage.vue';
import SpaceDevelopmentPage from './pages/space/SpaceDevelopmentPage.vue';
import SpaceFormsPage from './pages/space/SpaceFormsPage.vue';
import SpaceTimelinePage from './pages/space/SpaceTimelinePage.vue';

import SavedFiltersPage from './pages/SavedFiltersPage.vue';
import DashboardsOverviewPage from './pages/DashboardsOverviewPage.vue';
import AppsConnectionsPage from './pages/AppsConnectionsPage.vue';
import ProfileSettingsPage from './pages/ProfileSettingsPage.vue';

const routes = [
    {
        path: '/login',
        name: 'login',
        component: LoginPage,
        meta: { guestOnly: true },
    },
    {
        path: '/register',
        name: 'register',
        component: RegisterPage,
        meta: { guestOnly: true },
    },
    {
        path: '/',
        name: 'boards',
        component: BoardsPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/filters',
        name: 'filters',
        component: SavedFiltersPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/dashboards',
        name: 'dashboards',
        component: DashboardsOverviewPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/apps',
        name: 'apps',
        component: AppsConnectionsPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/settings',
        name: 'settings',
        component: ProfileSettingsPage,
        meta: { requiresAuth: true },
    },
    {
        path: '/boards/:id',
        component: SpaceLayout,
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                name: 'board',
                redirect: (to) => `/boards/${to.params.id}/board`,
            },
            {
                path: 'summary',
                name: 'space-summary',
                component: SpaceSummaryPage,
            },
            {
                path: 'work',
                name: 'space-work',
                component: SpaceWorkPage,
            },
            {
                path: 'board',
                name: 'space-board',
                component: SpaceBoardPage,
            },
            {
                path: 'development',
                name: 'space-development',
                component: SpaceDevelopmentPage,
            },
            {
                path: 'forms',
                name: 'space-forms',
                component: SpaceFormsPage,
            },
            {
                path: 'timeline',
                name: 'space-timeline',
                component: SpaceTimelinePage,
            },
            {
                path: 'reports',
                name: 'space-reports',
                component: () => import('./pages/space/SpaceReportsPage.vue'),
            },
        ],
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login' };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'boards' };
    }

    return true;
});

export default router;
