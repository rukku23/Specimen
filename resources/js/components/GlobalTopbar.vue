<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { apiRequest } from '../api/client';
import { useAuthStore } from '../stores/auth';
import { TYPE_META } from '../utils/workItems';

const emit = defineEmits(['toggle-sidebar', 'open-create', 'open-ai']);

const auth = useAuthStore();
const router = useRouter();

// Global Search
const searchQuery = ref('');
const searchResults = ref({ boards: [], items: [] });
const searchOpen = ref(false);
const searching = ref(false);
const activeIdx = ref(-1);
const searchWrapEl = ref(null);
let searchTimer = null;

// Notifications
const notifOpen = ref(false);
const notifWrapEl = ref(null);
const unreadCount = ref(0);
const notifications = ref([]);

// Profile menu
const profileOpen = ref(false);
const profileWrapEl = ref(null);

const userInitial = computed(() => {
    const name = auth.user?.name?.trim();
    return name ? name.charAt(0).toUpperCase() : '?';
});

const flatResults = computed(() => {
    const list = [];
    for (const b of searchResults.value.boards) {
        list.push({ kind: 'board', id: b.id, title: b.name, key: b.key_prefix });
    }
    for (const item of searchResults.value.items) {
        list.push({ kind: 'item', ...item });
    }
    return list;
});

watch(searchQuery, (val) => {
    clearTimeout(searchTimer);
    activeIdx.value = -1;
    const q = val.trim();
    if (!q) {
        searchResults.value = { boards: [], items: [] };
        searchOpen.value = false;
        return;
    }
    searchOpen.value = true;
    searching.value = true;
    searchTimer = setTimeout(async () => {
        try {
            searchResults.value = await apiRequest(`/search?q=${encodeURIComponent(q)}`);
        } catch {
            searchResults.value = { boards: [], items: [] };
        } finally {
            searching.value = false;
        }
    }, 200);
});

function selectSearchResult(entry) {
    searchOpen.value = false;
    searchQuery.value = '';
    if (entry.kind === 'board') {
        router.push(`/boards/${entry.id}/board`);
    } else {
        router.push({ path: `/boards/${entry.board_id}/board`, query: { item: String(entry.id) } });
    }
}

function onSearchKeydown(event) {
    if (!searchOpen.value) return;
    const total = flatResults.value.length;
    if (event.key === 'ArrowDown' && total > 0) {
        event.preventDefault();
        activeIdx.value = (activeIdx.value + 1) % total;
    } else if (event.key === 'ArrowUp' && total > 0) {
        event.preventDefault();
        activeIdx.value = (activeIdx.value - 1 + total) % total;
    } else if (event.key === 'Enter' && activeIdx.value >= 0 && flatResults.value[activeIdx.value]) {
        event.preventDefault();
        selectSearchResult(flatResults.value[activeIdx.value]);
    } else if (event.key === 'Escape') {
        searchOpen.value = false;
    }
}

async function fetchNotifications() {
    try {
        const res = await apiRequest('/notifications');
        unreadCount.value = res.unread_count || 0;
        notifications.value = res.items || [];
    } catch {
        // Ignore transient notification fetch errors
    }
}

async function markAllRead() {
    try {
        const res = await apiRequest('/notifications/read', { method: 'POST' });
        unreadCount.value = res.unread_count || 0;
        notifications.value = notifications.value.map((n) => ({ ...n, read_at: n.read_at || new Date().toISOString() }));
    } catch {
        // Ignore
    }
}

async function openNotification(n) {
    if (!n.read_at) {
        try {
            const res = await apiRequest('/notifications/read', { method: 'POST', body: { id: n.id } });
            unreadCount.value = res.unread_count || 0;
            n.read_at = new Date().toISOString();
        } catch {
            // Ignore
        }
    }
    notifOpen.value = false;
    if (n.board_id) {
        router.push({
            path: `/boards/${n.board_id}/board`,
            query: n.card_id ? { item: String(n.card_id) } : {},
        });
    }
}

async function handleLogout() {
    profileOpen.value = false;
    await auth.logout();
    router.push({ name: 'login' });
}

function handleDocumentClick(event) {
    if (searchOpen.value && searchWrapEl.value && !searchWrapEl.value.contains(event.target)) {
        searchOpen.value = false;
    }
    if (notifOpen.value && notifWrapEl.value && !notifWrapEl.value.contains(event.target)) {
        notifOpen.value = false;
    }
    if (profileOpen.value && profileWrapEl.value && !profileWrapEl.value.contains(event.target)) {
        profileOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick);
    fetchNotifications();
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick);
    clearTimeout(searchTimer);
});
</script>

<template>
    <header class="global-topbar">
        <div class="topbar-left">
            <button
                type="button"
                class="btn btn-sm btn-ghost btn-icon"
                aria-label="Toggle sidebar"
                @click="emit('toggle-sidebar')"
            >
                &#9776;
            </button>

            <RouterLink to="/" class="brand">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                    <rect x="2" y="3" width="20" height="18" rx="4" fill="#4F46E5" />
                    <rect x="5" y="7" width="4" height="10" rx="1.2" fill="#FFFFFF" />
                    <rect x="10.5" y="7" width="4" height="7" rx="1.2" fill="#C7D2FE" />
                    <rect x="16" y="7" width="3" height="10" rx="1.2" fill="#E0E7FF" />
                </svg>
                <span class="brand-name">Specimen</span>
            </RouterLink>
        </div>

        <div ref="searchWrapEl" class="topbar-search">
            <label for="global-search" class="sr-only">Search boards and work items</label>
            <input
                id="global-search"
                v-model="searchQuery"
                type="search"
                class="input global-search-input"
                placeholder="Search boards and work items…"
                autocomplete="off"
                @focus="searchQuery.trim() && (searchOpen = true)"
                @keydown="onSearchKeydown"
            />

            <div v-if="searchOpen" class="search-dropdown" role="listbox">
                <div v-if="searching" class="search-state">Searching…</div>
                <div v-else-if="flatResults.length === 0" class="search-state">
                    No matching boards or work items.
                </div>
                <template v-else>
                    <button
                        v-for="(entry, idx) in flatResults"
                        :key="`${entry.kind}-${entry.id}`"
                        type="button"
                        class="search-result"
                        :class="{ 'search-result-active': idx === activeIdx }"
                        role="option"
                        :aria-selected="idx === activeIdx"
                        @click="selectSearchResult(entry)"
                    >
                        <span v-if="entry.kind === 'board'" class="res-badge">Space</span>
                        <span
                            v-else
                            class="res-type"
                            :style="{ color: TYPE_META[entry.type]?.color || '#4F46E5' }"
                        >
                            {{ entry.key }}
                        </span>
                        <span class="res-title">{{ entry.title }}</span>
                        <span v-if="entry.status" class="res-meta">{{ entry.status }}</span>
                    </button>
                </template>
            </div>
        </div>

        <div class="topbar-actions">
            <button type="button" class="btn btn-primary btn-sm" @click="emit('open-create')">
                + Create
            </button>

            <button type="button" class="btn btn-sm" @click="emit('open-ai')">
                Ask AI
            </button>

            <div ref="notifWrapEl" class="menu-wrap">
                <button
                    type="button"
                    class="btn btn-sm btn-ghost notif-btn"
                    aria-label="Notifications"
                    :aria-expanded="notifOpen"
                    @click="notifOpen = !notifOpen; notifOpen && fetchNotifications()"
                >
                    <span aria-hidden="true">&#128276;</span>
                    <span v-if="unreadCount > 0" class="unread-badge">{{ unreadCount }}</span>
                </button>

                <div v-if="notifOpen" class="popover-panel notif-panel">
                    <div class="popover-head">
                        <strong>Notifications</strong>
                        <button
                            v-if="unreadCount > 0"
                            type="button"
                            class="btn btn-sm btn-ghost"
                            @click="markAllRead"
                        >
                            Mark all read
                        </button>
                    </div>
                    <div v-if="notifications.length === 0" class="popover-empty">
                        No notifications yet.
                    </div>
                    <ul v-else class="notif-list">
                        <li v-for="n in notifications" :key="n.id">
                            <button
                                type="button"
                                class="notif-item"
                                :class="{ 'notif-unread': !n.read_at }"
                                @click="openNotification(n)"
                            >
                                <div class="notif-title">{{ n.title }}</div>
                                <div v-if="n.body" class="notif-body">{{ n.body }}</div>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <div ref="profileWrapEl" class="menu-wrap">
                <button
                    type="button"
                    class="profile-trigger"
                    aria-label="Profile menu"
                    :aria-expanded="profileOpen"
                    @click="profileOpen = !profileOpen"
                >
                    <span class="profile-avatar">{{ userInitial }}</span>
                </button>

                <div v-if="profileOpen" class="menu-list profile-menu" role="menu">
                    <div v-if="auth.user" class="profile-info">
                        <div class="profile-name">{{ auth.user.name }}</div>
                        <div class="profile-email">{{ auth.user.email }}</div>
                    </div>
                    <RouterLink
                        to="/settings"
                        class="menu-item"
                        role="menuitem"
                        @click="profileOpen = false"
                    >
                        Settings
                    </RouterLink>
                    <button
                        type="button"
                        class="menu-item menu-item-danger"
                        role="menuitem"
                        @click="handleLogout"
                    >
                        Log out
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.global-topbar {
    position: sticky;
    top: 0;
    z-index: 50;
    height: 52px;
    background: var(--navy);
    color: var(--on-navy);
    border-bottom: 1px solid var(--on-navy-border);
    padding: 0 0.9rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.global-topbar :focus-visible {
    outline: 2px solid #D6D1F7;
    outline-offset: 2px;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-shrink: 0;
}

.topbar-left .btn-ghost {
    color: var(--on-navy);
}

.topbar-left .btn-ghost:hover:not(:disabled) {
    background: var(--navy-hover);
    color: #FFFFFF;
}

.brand {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-weight: 600;
    font-size: var(--text-md);
    color: #FFFFFF;
    text-decoration: none;
}

.topbar-search {
    position: relative;
    flex: 1;
    max-width: 440px;
    min-width: 120px;
}

.global-search-input {
    padding: 0.36rem 0.7rem;
    font-size: var(--text-sm);
    background: var(--navy-hover);
    border-color: var(--on-navy-border);
    color: var(--on-navy);
}

.global-search-input::placeholder {
    color: var(--on-navy-muted);
}

.global-search-input:focus {
    background: var(--navy-active);
    border-color: #9A8BE8;
    box-shadow: 0 0 0 2px rgba(154, 139, 232, 0.3);
}

.search-dropdown {
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 4px);
    background: var(--bg-surface);
    color: var(--ink);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-md);
    max-height: 320px;
    overflow-y: auto;
    z-index: 60;
    padding: 0.3rem;
}

.search-state {
    padding: 0.75rem;
    font-size: var(--text-sm);
    color: var(--ink-muted);
    text-align: center;
}

.search-result {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
    text-align: left;
    background: transparent;
    border: none;
    border-radius: var(--radius-sm);
    padding: 0.45rem 0.6rem;
    cursor: pointer;
    font-size: var(--text-sm);
}

.search-result:hover,
.search-result-active {
    background: var(--accent-soft);
}

.res-badge {
    font-size: var(--text-xs);
    font-weight: 600;
    color: var(--accent);
    background: var(--accent-soft);
    padding: 0.08rem 0.4rem;
    border-radius: 4px;
}

.res-type {
    font-size: var(--text-xs);
    font-weight: 600;
    flex-shrink: 0;
}

.res-title {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--ink);
}

.res-meta {
    font-size: var(--text-xs);
    color: var(--ink-muted);
    flex-shrink: 0;
}

.topbar-actions {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-shrink: 0;
}

.topbar-actions .btn-sm:not(.btn-primary):not(.notif-btn) {
    background: var(--navy-hover);
    border-color: var(--on-navy-border);
    color: var(--on-navy);
}

.topbar-actions .btn-sm:not(.btn-primary):not(.notif-btn):hover:not(:disabled) {
    background: var(--navy-active);
    color: #FFFFFF;
}

.notif-btn {
    position: relative;
    color: var(--on-navy);
}

.notif-btn:hover:not(:disabled) {
    background: var(--navy-hover);
    color: #FFFFFF;
}

.unread-badge {
    position: absolute;
    top: -2px;
    right: -2px;
    background: var(--coral);
    color: #FFFFFF;
    font-size: 0.65rem;
    font-weight: 600;
    min-width: 16px;
    height: 16px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
}

.popover-panel {
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    width: 310px;
    max-height: 360px;
    overflow-y: auto;
    background: var(--bg-surface);
    color: var(--ink);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-md);
    z-index: 60;
}

.popover-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.6rem 0.75rem;
    border-bottom: 1px solid var(--border);
    font-size: var(--text-sm);
}

.popover-empty {
    padding: 1rem;
    text-align: center;
    font-size: var(--text-sm);
    color: var(--ink-muted);
}

.notif-list {
    list-style: none;
    margin: 0;
    padding: 0.25rem;
}

.notif-item {
    width: 100%;
    text-align: left;
    background: transparent;
    border: none;
    border-radius: var(--radius-sm);
    padding: 0.5rem 0.65rem;
    cursor: pointer;
}

.notif-item:hover {
    background: var(--bg-subtle);
}

.notif-unread {
    background: var(--accent-soft);
}

.notif-title {
    font-size: var(--text-sm);
    font-weight: 600;
    color: var(--ink);
}

.notif-body {
    font-size: var(--text-xs);
    color: var(--ink-secondary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.profile-trigger {
    border: none;
    background: transparent;
    padding: 0;
    cursor: pointer;
    border-radius: 50%;
}

.profile-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: var(--accent);
    color: #FFFFFF;
    font-weight: 600;
    font-size: var(--text-sm);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #9A8BE8;
}

.profile-menu {
    min-width: 190px;
    color: var(--ink);
}

.profile-info {
    padding: 0.45rem 0.65rem;
    border-bottom: 1px solid var(--border);
    margin-bottom: 0.2rem;
}

.profile-name {
    font-size: var(--text-sm);
    font-weight: 600;
}

.profile-email {
    font-size: var(--text-xs);
    color: var(--ink-muted);
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 640px) {
    .brand-name {
        display: none;
    }
}
</style>
