import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { apiRequest } from '../api/client';
import { useToastStore } from './toast';

export const useBoardStore = defineStore('board', () => {
    const board = ref(null);
    const loading = ref(false);
    const saving = ref(false);
    const saveStatus = ref('idle');
    const error = ref('');
    const notFound = ref(false);
    const selectedCardId = ref(null);
    let activeBoardId = null;

    const allCards = computed(() => {
        if (!board.value) return [];
        const list = [];
        for (const col of board.value.columns) {
            for (const card of col.cards) {
                list.push({ ...card, column_name: col.name });
            }
        }
        return list;
    });

    const selectedCard = computed(() => {
        if (!selectedCardId.value) return null;
        return allCards.value.find((c) => c.id === selectedCardId.value) || null;
    });

    function openCardDetail(cardId) {
        selectedCardId.value = cardId;
    }

    function closeCardDetail() {
        selectedCardId.value = null;
    }

    function reset() {
        board.value = null;
        loading.value = false;
        saving.value = false;
        saveStatus.value = 'idle';
        error.value = '';
        notFound.value = false;
        selectedCardId.value = null;
        activeBoardId = null;
    }

    async function loadBoard(boardId, { silent = false } = {}) {
        activeBoardId = Number(boardId);
        if (!silent) {
            loading.value = true;
            saveStatus.value = 'idle';
        }
        error.value = '';
        notFound.value = false;

        try {
            const data = await apiRequest(`/boards/${boardId}`);
            if (activeBoardId === Number(boardId)) {
                board.value = data;
            }
        } catch (err) {
            if (activeBoardId !== Number(boardId)) {
                return;
            }
            if (err.status === 404) {
                notFound.value = true;
                board.value = null;
            } else {
                error.value = err.message;
            }
        } finally {
            if (activeBoardId === Number(boardId)) {
                loading.value = false;
            }
        }
    }

    async function renameBoard(name) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            const updated = await apiRequest(`/boards/${board.value.id}`, {
                method: 'PATCH',
                body: { name },
            });
            board.value.name = updated.name;
            saveStatus.value = 'saved';
            useToastStore().success('Space renamed.');
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function addColumn(name) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            await apiRequest(`/boards/${board.value.id}/columns`, {
                method: 'POST',
                body: { name },
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success(`Column "${name.trim()}" added.`);
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function renameColumn(columnId, name) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            await apiRequest(`/columns/${columnId}`, {
                method: 'PATCH',
                body: { name },
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success('Column renamed.');
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function moveColumn(columnId, position) {
        if (!board.value || saving.value) return;
        const snapshot = JSON.parse(JSON.stringify(board.value));
        const cols = board.value.columns;
        const fromIdx = cols.findIndex((c) => c.id === columnId);
        if (fromIdx === -1 || position < 0 || position >= cols.length || fromIdx === position) {
            return;
        }

        const [moved] = cols.splice(fromIdx, 1);
        cols.splice(position, 0, moved);
        cols.forEach((c, idx) => {
            c.position = idx;
        });

        saving.value = true;
        saveStatus.value = 'saving';
        error.value = '';
        try {
            await apiRequest(`/columns/${columnId}`, {
                method: 'PATCH',
                body: { position },
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
        } catch (err) {
            board.value = snapshot;
            saveStatus.value = 'error';
            useToastStore().error(err.message || 'Could not reorder column. Restored previous order.');
        } finally {
            saving.value = false;
        }
    }

    async function deleteColumn(columnId) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            await apiRequest(`/columns/${columnId}`, { method: 'DELETE' });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success('Column deleted.');
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function addCard(columnId, payload) {
        if (!board.value) return null;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            const created = await apiRequest(`/columns/${columnId}/cards`, {
                method: 'POST',
                body: payload,
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success(`Created ${created.key || 'work item'}.`);
            return created;
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function updateCard(cardId, payload) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            await apiRequest(`/cards/${cardId}`, {
                method: 'PATCH',
                body: payload,
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success('Work item updated.');
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function deleteCard(cardId) {
        if (!board.value) return;
        saving.value = true;
        saveStatus.value = 'saving';
        try {
            await apiRequest(`/cards/${cardId}`, { method: 'DELETE' });
            if (selectedCardId.value === cardId) {
                selectedCardId.value = null;
            }
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
            useToastStore().success('Work item deleted.');
        } catch (err) {
            saveStatus.value = 'error';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function moveCard(cardId, targetColumnId, position) {
        if (!board.value || saving.value) return;

        const snapshot = JSON.parse(JSON.stringify(board.value));
        const sourceCol = board.value.columns.find((c) => c.cards.some((card) => card.id === cardId));
        const targetCol = board.value.columns.find((c) => c.id === targetColumnId);

        if (sourceCol && targetCol) {
            const fromIdx = sourceCol.cards.findIndex((card) => card.id === cardId);
            if (fromIdx !== -1) {
                const [movingCard] = sourceCol.cards.splice(fromIdx, 1);
                movingCard.column_id = targetColumnId;
                movingCard.status = targetCol.name;
                const clampedPos = Math.max(0, Math.min(position, targetCol.cards.length));
                targetCol.cards.splice(clampedPos, 0, movingCard);
                sourceCol.cards.forEach((c, idx) => {
                    c.position = idx;
                });
                targetCol.cards.forEach((c, idx) => {
                    c.position = idx;
                });
            }
        }

        saving.value = true;
        saveStatus.value = 'saving';
        error.value = '';
        try {
            await apiRequest(`/cards/${cardId}/move`, {
                method: 'POST',
                body: { column_id: targetColumnId, position },
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
        } catch (err) {
            board.value = snapshot;
            saveStatus.value = 'error';
            useToastStore().error(err.message || 'Could not move item. Restored previous order.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function setCardStatus(cardId, statusKey, position = null) {
        if (!board.value || saving.value) return;

        const snapshot = JSON.parse(JSON.stringify(board.value));
        const body = { status_key: statusKey };
        if (position !== null && position !== undefined) {
            body.position = position;
        }

        saving.value = true;
        saveStatus.value = 'saving';
        error.value = '';
        try {
            await apiRequest(`/cards/${cardId}/status`, {
                method: 'POST',
                body,
            });
            await loadBoard(board.value.id, { silent: true });
            saveStatus.value = 'saved';
        } catch (err) {
            board.value = snapshot;
            saveStatus.value = 'error';
            useToastStore().error(err.message || 'Could not update status. Restored previous view.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    return {
        board,
        allCards,
        selectedCardId,
        selectedCard,
        loading,
        saving,
        saveStatus,
        error,
        notFound,
        openCardDetail,
        closeCardDetail,
        reset,
        loadBoard,
        renameBoard,
        addColumn,
        renameColumn,
        moveColumn,
        deleteColumn,
        addCard,
        updateCard,
        deleteCard,
        moveCard,
        setCardStatus,
    };
});
