<script setup>
import { useToastStore } from '../stores/toast';

const toast = useToastStore();
</script>

<template>
    <div class="toast-region" aria-live="polite" aria-atomic="true">
        <div
            v-for="item in toast.items"
            :key="item.id"
            class="toast-item"
            :class="`toast-${item.type}`"
            role="status"
        >
            <span class="toast-text">{{ item.message }}</span>
            <button
                type="button"
                class="toast-close"
                aria-label="Dismiss notification"
                @click="toast.dismiss(item.id)"
            >
                &times;
            </button>
        </div>
    </div>
</template>

<style scoped>
.toast-region {
    position: fixed;
    bottom: 1.25rem;
    right: 1.25rem;
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    max-width: min(360px, calc(100vw - 2rem));
    pointer-events: none;
}

.toast-item {
    pointer-events: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.7rem 0.9rem;
    border-radius: var(--radius);
    background: var(--ink);
    color: #FFFFFF;
    font-size: 0.875rem;
    font-weight: 500;
    box-shadow: var(--shadow-md);
}

.toast-success {
    background: var(--success);
}

.toast-error {
    background: var(--danger);
}

.toast-close {
    background: transparent;
    border: none;
    color: inherit;
    font-size: 1.1rem;
    line-height: 1;
    cursor: pointer;
    padding: 0.1rem 0.25rem;
    opacity: 0.85;
}

.toast-close:hover {
    opacity: 1;
}
</style>
