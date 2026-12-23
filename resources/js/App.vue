<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { useBoardsStore } from './stores/boards';
import GlobalTopbar from './components/GlobalTopbar.vue';
import WorkspaceSidebar from './components/WorkspaceSidebar.vue';
import CreateWorkItemDialog from './components/CreateWorkItemDialog.vue';
import AskAiDrawer from './components/AskAiDrawer.vue';
import ToastContainer from './components/ToastContainer.vue';

const auth = useAuthStore();
const boardsStore = useBoardsStore();
const route = useRoute();

const sidebarCollapsed = ref(false);
const mobileDrawerOpen = ref(false);
const createOpen = ref(false);
const aiOpen = ref(false);

const isAuthPage = computed(() => route.name === 'login' || route.name === 'register');

watch(
    () => route.fullPath,
    () => {
        mobileDrawerOpen.value = false;
    }
);

watch(
    () => auth.isAuthenticated,
    (signedIn) => {
        if (signedIn) {
            boardsStore.ensureLoaded();
        } else {
            boardsStore.reset();
        }
    },
    { immediate: true }
);

function toggleSidebar() {
    if (window.innerWidth <= 900) {
        mobileDrawerOpen.value = !mobileDrawerOpen.value;
    } else {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        if (mobileDrawerOpen.value) mobileDrawerOpen.value = false;
        if (aiOpen.value) aiOpen.value = false;
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div v-if="isAuthPage" class="auth-root">
        <RouterView />
        <ToastContainer />
    </div>

    <div v-else class="app-root">
        <GlobalTopbar
            @toggle-sidebar="toggleSidebar"
            @open-create="createOpen = true"
            @open-ai="aiOpen = !aiOpen"
        />

        <div class="workspace-body">
            <WorkspaceSidebar
                :collapsed="sidebarCollapsed"
                :mobile-open="mobileDrawerOpen"
                @close-mobile="mobileDrawerOpen = false"
            />

            <main class="workspace-main">
                <RouterView />
            </main>
        </div>

        <CreateWorkItemDialog
            v-if="createOpen"
            @close="createOpen = false"
        />

        <AskAiDrawer
            v-if="aiOpen"
            @close="aiOpen = false"
        />

        <ToastContainer />
    </div>
</template>

<style scoped>
.auth-root {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.app-root {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.workspace-body {
    flex: 1;
    display: flex;
    min-width: 0;
}

.workspace-main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}
</style>
