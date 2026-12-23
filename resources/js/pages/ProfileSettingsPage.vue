<script setup>
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
</script>

<template>
    <div class="page-wrap">
        <h1>Settings</h1>
        <p class="page-sub">Account details for your current Specimen session.</p>

        <section v-if="auth.user" class="settings-card">
            <div class="row">
                <span class="lbl">Name</span>
                <span class="val">{{ auth.user.name }}</span>
            </div>
            <div class="row">
                <span class="lbl">Email</span>
                <span class="val">{{ auth.user.email }}</span>
            </div>
            <div class="row">
                <span class="lbl">Authentication</span>
                <span class="val">Sanctum Bearer Token (7-day expiry)</span>
            </div>
        </section>
    </div>
</template>

<style scoped>
.page-wrap {
    padding: 1.5rem;
    max-width: 680px;
}

.page-sub {
    margin: 0.25rem 0 1.25rem;
    color: var(--ink-secondary);
    font-size: var(--text-sm);
}

.settings-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem 1.15rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.row {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    font-size: var(--text-sm);
    padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--bg-subtle);
}

.row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.lbl {
    font-weight: 600;
    color: var(--ink-secondary);
}

.val {
    color: var(--ink);
}
</style>
