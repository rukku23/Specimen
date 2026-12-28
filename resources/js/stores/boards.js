import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { apiRequest } from '../api/client';

const RECENT_KEY = 'specimen_recent_boards';

export const useBoardsStore = defineStore('boards', () => {
    const boards = ref([]);
    const loading = ref(false);
    const error = ref('');
    const previews = ref({});
    const recentIds = ref(JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'));

    const starredBoards = computed(() => boards.value.filter((b) => b.is_starred));
    const recentBoards = computed(() =>
        recentIds.value
            .map((id) => boards.value.find((b) => b.id === id))
            .filter(Boolean)
    );

    function reset() {
        boards.value = [];
        loading.value = false;
        error.value = '';
        previews.value = {};
    }

    function recordRecent(boardId) {
        const id = Number(boardId);
        const next = [id, ...recentIds.value.filter((x) => x !== id)].slice(0, 5);
        recentIds.value = next;
        localStorage.setItem(RECENT_KEY, JSON.stringify(next));
    }

    async function fetchPreview(boardId) {
        previews.value[boardId] = {
            status: 'loading',
            columns: previews.value[boardId]?.columns || [],
        };

        try {
            const detail = await apiRequest(`/boards/${boardId}`);
            previews.value[boardId] = {
                status: 'ready',
                columns: detail.columns || [],
            };
        } catch {
            previews.value[boardId] = {
                status: 'error',
                columns: [],
            };
        }
    }

    async function fetchBoards({ withPreviews = true } = {}) {
        loading.value = true;
        error.value = '';

        try {
            const list = await apiRequest('/boards');
            boards.value = list;
            if (withPreviews) {
                Promise.allSettled(list.map((b) => fetchPreview(b.id)));
            }
        } catch (err) {
            error.value = err.message;
        } finally {
            loading.value = false;
        }
    }

    async function ensureLoaded() {
        if (boards.value.length === 0 && !loading.value) {
            await fetchBoards({ withPreviews: false });
        }
    }

    async function createBoard(name) {
        const created = await apiRequest('/boards', {
            method: 'POST',
            body: { name, with_default_columns: true },
        });
        boards.value.unshift(created);
        previews.value[created.id] = { status: 'ready', columns: [] };
        return created;
    }

    async function renameBoard(boardId, name) {
        const updated = await apiRequest(`/boards/${boardId}`, {
            method: 'PATCH',
            body: { name },
        });
        const item = boards.value.find((b) => b.id === boardId);
        if (item) {
            item.name = updated.name;
            item.updated_at = updated.updated_at;
        }
        return updated;
    }

    async function toggleStar(boardId) {
        const res = await apiRequest(`/boards/${boardId}/star`, { method: 'POST' });
        const item = boards.value.find((b) => b.id === boardId);
        if (item) {
            item.is_starred = res.is_starred;
        }
        return res.is_starred;
    }

    async function deleteBoard(boardId) {
        await apiRequest(`/boards/${boardId}`, { method: 'DELETE' });
        boards.value = boards.value.filter((b) => b.id !== boardId);
        delete previews.value[boardId];
        recentIds.value = recentIds.value.filter((id) => id !== boardId);
        localStorage.setItem(RECENT_KEY, JSON.stringify(recentIds.value));
    }

    return {
        boards,
        starredBoards,
        recentBoards,
        loading,
        error,
        previews,
        reset,
        recordRecent,
        fetchBoards,
        fetchPreview,
        ensureLoaded,
        createBoard,
        renameBoard,
        toggleStar,
        deleteBoard,
    };
});
