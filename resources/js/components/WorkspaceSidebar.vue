<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useBoardsStore } from '../stores/boards';

defineProps({
    collapsed: { type: Boolean, default: false },
    mobileOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['close-mobile']);

const route = useRoute();
const boardsStore = useBoardsStore();

const isSpacePage = computed(() => route.path.startsWith('/boards/'));
const activeBoardId = computed(() => (isSpacePage.value ? Number(route.params.id) : null));
</script>

<template>
    <div
        v-if="mobileOpen"
        class="drawer-backdrop"
        aria-hidden="true"
        @click="emit('close-mobile')"
    ></div>

    <aside
        id="workspace-sidebar"
        class="sidebar"
        :class="{
            'sidebar-collapsed': collapsed,
            'sidebar-mobile-open': mobileOpen,
        }"
        aria-label="Workspace navigation"
    >
        <div v-if="isSpacePage" class="sidebar-back-wrap">
            <RouterLink to="/" class="back-dashboard-btn">
                &larr; Back to Dashboard
            </RouterLink>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-group">
                <RouterLink
                    to="/"
                    class="nav-item"
                    :class="{ 'nav-item-active': route.name === 'boards' }"
                >
                    Dashboard
                </RouterLink>
                <RouterLink
                    to="/filters"
                    class="nav-item"
                    :class="{ 'nav-item-active': route.name === 'filters' }"
                >
                    Saved Filters
                </RouterLink>
                <RouterLink
                    to="/dashboards"
                    class="nav-item"
                    :class="{ 'nav-item-active': route.name === 'dashboards' }"
                >
                    Dashboards
                </RouterLink>
                <RouterLink
                    to="/apps"
                    class="nav-item"
                    :class="{ 'nav-item-active': route.name === 'apps' }"
                >
                    Apps &amp; Connections
                </RouterLink>
            </div>

            <div v-if="boardsStore.recentBoards.length > 0" class="nav-group">
                <div class="group-label">Recent</div>
                <ul class="space-list">
                    <li v-for="b in boardsStore.recentBoards" :key="`recent-${b.id}`">
                        <RouterLink
                            :to="`/boards/${b.id}/board`"
                            class="space-link"
                            :class="{ 'nav-item-active': activeBoardId === b.id }"
                        >
                            <span class="space-badge">{{ b.key_prefix || 'SP' }}</span>
                            <span class="space-name">{{ b.name }}</span>
                        </RouterLink>
                    </li>
                </ul>
            </div>

            <div v-if="boardsStore.starredBoards.length > 0" class="nav-group">
                <div class="group-label">Starred</div>
                <ul class="space-list">
                    <li v-for="b in boardsStore.starredBoards" :key="`star-${b.id}`">
                        <div class="space-row" :class="{ 'nav-item-active': activeBoardId === b.id }">
                            <RouterLink :to="`/boards/${b.id}/board`" class="space-link-inner">
                                <span class="space-badge">{{ b.key_prefix || 'SP' }}</span>
                                <span class="space-name">{{ b.name }}</span>
                            </RouterLink>
                            <button
                                type="button"
                                class="star-btn starred"
                                :aria-label="`Unstar ${b.name}`"
                                @click="boardsStore.toggleStar(b.id)"
                            >
                                &#9733;
                            </button>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="nav-group">
                <div class="group-label">Spaces / My Boards</div>
                <p v-if="boardsStore.loading && boardsStore.boards.length === 0" class="sidebar-hint">
                    Loading…
                </p>
                <p v-else-if="boardsStore.boards.length === 0" class="sidebar-hint">
                    No spaces yet.
                </p>
                <ul v-else class="space-list">
                    <li v-for="b in boardsStore.boards" :key="b.id">
                        <div class="space-row" :class="{ 'nav-item-active': activeBoardId === b.id }">
                            <RouterLink :to="`/boards/${b.id}/board`" class="space-link-inner">
                                <span class="space-badge">{{ b.key_prefix || 'SP' }}</span>
                                <span class="space-name">{{ b.name }}</span>
                            </RouterLink>
                            <button
                                type="button"
                                class="star-btn"
                                :class="{ starred: b.is_starred }"
                                :aria-label="b.is_starred ? `Unstar ${b.name}` : `Star ${b.name}`"
                                @click="boardsStore.toggleStar(b.id)"
                            >
                                {{ b.is_starred ? '&#9733;' : '&#9734;' }}
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </aside>
</template>

<style scoped>
.drawer-backdrop {
    display: none;
}

.sidebar {
    width: 240px;
    flex: 0 0 240px;
    background: var(--navy);
    color: var(--on-navy);
    border-right: 1px solid var(--on-navy-border);
    display: flex;
    flex-direction: column;
    height: calc(100vh - 52px);
    position: sticky;
    top: 52px;
    overflow-y: auto;
    z-index: 45;
}

.sidebar :focus-visible {
    outline: 2px solid #D6D1F7;
    outline-offset: 2px;
}

.sidebar-collapsed {
    display: none;
}

.sidebar-back-wrap {
    padding: 0.75rem 0.75rem 0.25rem;
}

.back-dashboard-btn {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.45rem 0.65rem;
    border-radius: var(--radius-sm);
    background: var(--navy-hover);
    border: 1px solid var(--on-navy-border);
    color: var(--on-navy);
    font-size: var(--text-sm);
    font-weight: 500;
    text-decoration: none;
    transition: background-color var(--transition);
}

.back-dashboard-btn:hover {
    background: var(--navy-active);
    color: #FFFFFF;
}

.sidebar-nav {
    padding: 0.75rem 0.65rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.nav-group {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.group-label {
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--on-navy-muted);
    padding: 0 0.55rem 0.25rem;
}

.nav-item {
    display: flex;
    align-items: center;
    padding: 0.45rem 0.65rem;
    border-radius: var(--radius-sm);
    border-left: 3px solid transparent;
    text-decoration: none;
    font-size: var(--text-sm);
    font-weight: 500;
    color: var(--on-navy-muted);
    transition: background-color var(--transition), color var(--transition);
}

.nav-item:hover {
    background: var(--navy-hover);
    color: #FFFFFF;
}

.nav-item-active {
    background: var(--navy-active);
    border-left: 3px solid #9A8BE8;
    color: #FFFFFF;
    font-weight: 600;
}

.sidebar-hint {
    margin: 0;
    padding: 0.25rem 0.6rem;
    font-size: var(--text-xs);
    color: var(--on-navy-muted);
}

.space-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.space-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-radius: var(--radius-sm);
    border-left: 3px solid transparent;
    padding-right: 0.25rem;
    color: var(--on-navy-muted);
}

.space-row:hover {
    background: var(--navy-hover);
    color: #FFFFFF;
}

.space-link,
.space-link-inner {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.42rem 0.55rem;
    text-decoration: none;
    font-size: var(--text-sm);
    color: inherit;
    min-width: 0;
    flex: 1;
    border-radius: var(--radius-sm);
}

.space-badge {
    font-size: 0.6875rem;
    font-weight: 600;
    background: var(--navy-hover);
    color: var(--on-navy);
    border: 1px solid var(--on-navy-border);
    padding: 0.08rem 0.35rem;
    border-radius: 4px;
    flex-shrink: 0;
}

.space-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.star-btn {
    background: transparent;
    border: none;
    cursor: pointer;
    color: var(--on-navy-muted);
    font-size: var(--text-sm);
    padding: 0.15rem 0.3rem;
    border-radius: 4px;
}

.star-btn:hover,
.star-btn.starred {
    color: #F4C465;
}

@media (max-width: 900px) {
    .drawer-backdrop {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(27, 35, 64, 0.5);
        z-index: 44;
    }

    .sidebar {
        position: fixed;
        left: 0;
        top: 52px;
        bottom: 0;
        height: auto;
        transform: translateX(-100%);
        transition: transform var(--transition);
        box-shadow: var(--shadow-md);
    }

    .sidebar-collapsed {
        display: flex;
    }

    .sidebar-mobile-open {
        transform: translateX(0);
    }
}
</style>
