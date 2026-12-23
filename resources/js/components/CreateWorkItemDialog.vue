<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { apiRequest } from '../api/client';
import { useBoardsStore } from '../stores/boards';
import { useBoardStore } from '../stores/board';
import { useToastStore } from '../stores/toast';
import { WORK_PRIORITIES, WORK_TYPES } from '../utils/workItems';

const emit = defineEmits(['close', 'created']);

const boardsStore = useBoardsStore();
const activeBoardStore = useBoardStore();
const toast = useToastStore();

const dialogEl = ref(null);
const selectedBoardId = ref(activeBoardStore.board?.id || boardsStore.boards[0]?.id || null);
const columns = ref([]);
const selectedColumnId = ref(null);
const epics = ref([]);

const type = ref('Bug');
const priority = ref('Medium');
const title = ref('');
const description = ref('');
const assigneeName = ref('');
const startDate = ref('');
const dueDate = ref('');
const parentId = ref('');

const loadingBoard = ref(false);
const submitting = ref(false);
const error = ref('');

const hasColumns = computed(() => columns.value.length > 0);

async function loadBoardColumns(boardId) {
    if (!boardId) {
        columns.value = [];
        selectedColumnId.value = null;
        return;
    }
    loadingBoard.value = true;
    try {
        const detail = await apiRequest(`/boards/${boardId}`);
        columns.value = detail.columns || [];
        selectedColumnId.value = columns.value[0]?.id || null;
        const all = columns.value.flatMap((c) => c.cards || []);
        epics.value = all.filter((c) => c.type === 'Epic');
    } catch {
        columns.value = [];
        selectedColumnId.value = null;
    } finally {
        loadingBoard.value = false;
    }
}

watch(selectedBoardId, loadBoardColumns, { immediate: true });

onMounted(() => {
    dialogEl.value?.showModal();
});

async function submit() {
    error.value = '';
    if (!selectedColumnId.value) {
        error.value = 'Select a space with at least one column first.';
        return;
    }
    if (!title.value.trim()) {
        error.value = 'Please enter a title.';
        return;
    }

    submitting.value = true;
    try {
        const created = await apiRequest(`/columns/${selectedColumnId.value}/cards`, {
            method: 'POST',
            body: {
                title: title.value,
                description: description.value.trim() || null,
                type: type.value,
                priority: priority.value,
                assignee_name: assigneeName.value.trim() || null,
                start_date: startDate.value || null,
                due_date: dueDate.value || null,
                parent_id: parentId.value ? Number(parentId.value) : null,
            },
        });
        toast.success(`Created ${created.key}.`);
        if (activeBoardStore.board?.id === Number(selectedBoardId.value)) {
            await activeBoardStore.loadBoard(selectedBoardId.value, { silent: true });
        }
        emit('created', created);
        emit('close');
    } catch (err) {
        error.value = err.message || 'Could not create work item.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <dialog ref="dialogEl" class="modal create-modal" @cancel.prevent="emit('close')">
        <div class="modal-header">
            <h2>Create work item</h2>
        </div>

        <div v-if="error" class="banner-error" role="alert">{{ error }}</div>

        <form @submit.prevent="submit" novalidate>
            <div class="grid-two">
                <div class="field">
                    <label for="cw-board">Space</label>
                    <select id="cw-board" v-model.number="selectedBoardId" class="input">
                        <option v-for="b in boardsStore.boards" :key="b.id" :value="b.id">
                            {{ b.name }}
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label for="cw-col">Status / Column</label>
                    <select id="cw-col" v-model.number="selectedColumnId" class="input" :disabled="!hasColumns || loadingBoard">
                        <option v-if="!hasColumns" :value="null">No columns in this space</option>
                        <option v-for="col in columns" :key="col.id" :value="col.id">
                            {{ col.name }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="grid-two">
                <div class="field">
                    <label for="cw-type">Work Type</label>
                    <select id="cw-type" v-model="type" class="input">
                        <option v-for="t in WORK_TYPES" :key="t" :value="t">{{ t }}</option>
                    </select>
                </div>

                <div class="field">
                    <label for="cw-priority">Priority</label>
                    <select id="cw-priority" v-model="priority" class="input">
                        <option v-for="p in WORK_PRIORITIES" :key="p" :value="p">{{ p }}</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="cw-title">Summary / Title</label>
                <input id="cw-title" v-model="title" type="text" class="input" maxlength="200" required />
            </div>

            <div class="field">
                <label for="cw-desc">Description</label>
                <textarea id="cw-desc" v-model="description" rows="3" class="input" maxlength="5000"></textarea>
            </div>

            <div class="grid-two">
                <div class="field">
                    <label for="cw-assignee">Assignee</label>
                    <input id="cw-assignee" v-model="assigneeName" type="text" class="input" placeholder="e.g. Alex Rivera" />
                </div>

                <div class="field">
                    <label for="cw-parent">Parent Epic</label>
                    <select id="cw-parent" v-model="parentId" class="input">
                        <option value="">None</option>
                        <option v-for="e in epics" :key="e.id" :value="e.id">
                            {{ e.key }} — {{ e.title }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="grid-two">
                <div class="field">
                    <label for="cw-start">Start Date</label>
                    <input id="cw-start" v-model="startDate" type="date" class="input" />
                </div>

                <div class="field">
                    <label for="cw-due">Due Date</label>
                    <input id="cw-due" v-model="dueDate" type="date" class="input" />
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn" :disabled="submitting" @click="emit('close')">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary" :disabled="submitting || !hasColumns">
                    {{ submitting ? 'Creating…' : 'Create' }}
                </button>
            </div>
        </form>
    </dialog>
</template>

<style scoped>
.create-modal {
    width: min(560px, calc(100vw - 2rem));
}

.grid-two {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}

@media (max-width: 540px) {
    .grid-two {
        grid-template-columns: 1fr;
    }
}
</style>
