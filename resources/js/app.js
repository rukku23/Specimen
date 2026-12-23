import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { setUnauthorizedHandler } from './api/client';
import { useAuthStore } from './stores/auth';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

const auth = useAuthStore(pinia);

setUnauthorizedHandler(() => {
    auth.clearAuth();
    if (router.currentRoute.value.name !== 'login') {
        router.push({ name: 'login' });
    }
});

auth.fetchUser();

app.mount('#app');
