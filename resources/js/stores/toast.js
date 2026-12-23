import { ref } from 'vue';
import { defineStore } from 'pinia';

export const useToastStore = defineStore('toast', () => {
    const items = ref([]);
    let nextId = 1;

    function push(message, type = 'info', duration = 3500) {
        const id = nextId++;
        items.value.push({ id, message, type });

        if (duration > 0) {
            setTimeout(() => {
                dismiss(id);
            }, duration);
        }

        return id;
    }

    function success(message) {
        return push(message, 'success', 3000);
    }

    function error(message) {
        return push(message, 'error', 5000);
    }

    function dismiss(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    return {
        items,
        push,
        success,
        error,
        dismiss,
    };
});
