<script setup>
import { computed, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import AuthDemoPreview from './AuthDemoPreview.vue';

const props = defineProps({
    initialMode: { type: String, default: 'login' }, // 'login' | 'register'
});

const router = useRouter();
const auth = useAuthStore();

const mode = ref(props.initialMode === 'register' ? 'register' : 'login');
const name = ref('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const showPassword = ref(false);
const submitting = ref(false);
const errorMessage = ref('');
const fieldErrors = ref({});

const isRegister = computed(() => mode.value === 'register');

watch(
    () => props.initialMode,
    (val) => {
        mode.value = val === 'register' ? 'register' : 'login';
    }
);

function switchMode(next) {
    if (mode.value === next) return;
    mode.value = next;
    errorMessage.value = '';
    fieldErrors.value = {};
    router.replace({ name: next === 'register' ? 'register' : 'login' });
}

async function handleSubmit() {
    errorMessage.value = '';
    fieldErrors.value = {};

    if (!email.value.trim()) {
        fieldErrors.value.email = ['Email is required.'];
    }
    if (!password.value) {
        fieldErrors.value.password = ['Password is required.'];
    }
    if (isRegister.value) {
        if (!name.value.trim()) {
            fieldErrors.value.name = ['Name is required.'];
        }
        if (password.value !== passwordConfirmation.value) {
            fieldErrors.value.password_confirmation = ['Passwords do not match.'];
        }
    }
    if (Object.keys(fieldErrors.value).length > 0) {
        errorMessage.value = 'Please check the highlighted fields.';
        return;
    }

    submitting.value = true;
    try {
        if (isRegister.value) {
            await auth.register(
                name.value.trim(),
                email.value.trim(),
                password.value
            );
        } else {
            await auth.login(
                email.value.trim(),
                password.value
            );
        }
        router.push({ name: 'boards' });
    } catch (err) {
        errorMessage.value = err.message || 'Authentication failed.';
        if (err.errors) {
            fieldErrors.value = err.errors;
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="auth-shell">
        <div class="auth-card">
            <section class="auth-form-panel">
                <div class="auth-brand">
                    <span class="brand-mark" aria-hidden="true">S</span>
                    <span class="brand-name">Specimen</span>
                </div>

                <div class="segmented-tabs" role="tablist" aria-label="Authentication mode">
                    <button
                        type="button"
                        role="tab"
                        class="seg-tab"
                        :class="{ active: !isRegister }"
                        :aria-selected="!isRegister"
                        @click="switchMode('login')"
                    >
                        Log in
                    </button>
                    <button
                        type="button"
                        role="tab"
                        class="seg-tab"
                        :class="{ active: isRegister }"
                        :aria-selected="isRegister"
                        @click="switchMode('register')"
                    >
                        Sign up
                    </button>
                </div>

                <h1 class="auth-title">
                    {{ isRegister ? 'Create your account' : 'Welcome back' }}
                </h1>
                <p class="auth-subtitle">
                    {{
                        isRegister
                            ? 'Start tracking bugs and shipping releases.'
                            : 'Sign in to your Specimen workspace.'
                    }}
                </p>

                <div
                    v-if="errorMessage"
                    class="auth-error-banner"
                    role="alert"
                    aria-live="polite"
                >
                    {{ errorMessage }}
                </div>

                <form class="auth-form" novalidate @submit.prevent="handleSubmit">
                    <!-- Grid 0fr -> 1fr reveal for Name -->
                    <div class="grid-reveal" :class="{ open: isRegister }" :aria-hidden="!isRegister">
                        <div class="grid-reveal-inner">
                            <div class="field-group">
                                <label for="auth-name" class="field-label">Full name</label>
                                <input
                                    id="auth-name"
                                    v-model="name"
                                    type="text"
                                    class="input"
                                    autocomplete="name"
                                    :disabled="!isRegister"
                                    :tabindex="isRegister ? 0 : -1"
                                    placeholder="Alex Rivera"
                                />
                                <p v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name[0] }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="auth-email" class="field-label">Email</label>
                        <input
                            id="auth-email"
                            v-model="email"
                            type="email"
                            class="input"
                            autocomplete="email"
                            placeholder="you@example.com"
                            required
                        />
                        <p v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</p>
                    </div>

                    <div class="field-group">
                        <label for="auth-password" class="field-label">Password</label>
                        <div class="password-wrap">
                            <input
                                id="auth-password"
                                v-model="password"
                                :type="showPassword ? 'text' : 'password'"
                                class="input password-input"
                                :autocomplete="isRegister ? 'new-password' : 'current-password'"
                                placeholder="••••••••"
                                required
                            />
                            <button
                                type="button"
                                class="password-toggle"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                @click="showPassword = !showPassword"
                            >
                                {{ showPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>
                        <p v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password[0] }}</p>
                    </div>

                    <!-- Grid 0fr -> 1fr reveal for Confirm Password -->
                    <div class="grid-reveal" :class="{ open: isRegister }" :aria-hidden="!isRegister">
                        <div class="grid-reveal-inner">
                            <div class="field-group">
                                <label for="auth-password-confirm" class="field-label">Confirm password</label>
                                <input
                                    id="auth-password-confirm"
                                    v-model="passwordConfirmation"
                                    :type="showPassword ? 'text' : 'password'"
                                    class="input"
                                    autocomplete="new-password"
                                    :disabled="!isRegister"
                                    :tabindex="isRegister ? 0 : -1"
                                    placeholder="••••••••"
                                />
                                <p v-if="fieldErrors.password_confirmation" class="field-error">
                                    {{ fieldErrors.password_confirmation[0] }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit" :disabled="submitting">
                        {{
                            submitting
                                ? isRegister
                                    ? 'Creating account…'
                                    : 'Signing in…'
                                : isRegister
                                  ? 'Create account'
                                  : 'Log in'
                        }}
                    </button>
                </form>
            </section>

            <aside class="auth-preview-panel">
                <AuthDemoPreview />
            </aside>
        </div>
    </div>
</template>

<style scoped>
.auth-shell {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: var(--bg-canvas);
}

.auth-card {
    width: 100%;
    max-width: 920px;
    min-height: 540px;
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    display: grid;
    grid-template-columns: 1fr 1fr;
    overflow: hidden;
}

.auth-form-panel {
    padding: 32px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 14px;
    overflow-y: auto;
}

.auth-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 4px;
}

.brand-mark {
    width: 28px;
    height: 28px;
    border-radius: var(--radius-sm);
    background: var(--navy);
    color: var(--on-navy);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
}

.brand-name {
    font-weight: 700;
    font-size: 16px;
    color: var(--ink);
}

.segmented-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: var(--bg-subtle);
    padding: 3px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
}

.seg-tab {
    border: 0;
    background: transparent;
    padding: 7px 12px;
    border-radius: 4px;
    font-size: var(--text-sm);
    font-weight: 500;
    color: var(--ink-muted);
    cursor: pointer;
    transition: background var(--transition), color var(--transition);
}

.seg-tab.active {
    background: var(--bg-surface);
    color: var(--ink);
    box-shadow: var(--shadow-xs);
}

.auth-title {
    font-size: var(--text-lg);
    font-weight: 600;
    margin: 4px 0 0;
}

.auth-subtitle {
    font-size: var(--text-sm);
    color: var(--ink-muted);
    margin: 0 0 4px;
}

.auth-error-banner {
    background: var(--coral-soft);
    color: var(--coral);
    border: 1px solid rgba(168, 50, 63, 0.25);
    border-radius: var(--radius-sm);
    padding: 8px 12px;
    font-size: var(--text-sm);
}

.auth-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.grid-reveal {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 180ms ease, opacity 180ms ease;
    opacity: 0;
}

.grid-reveal.open {
    grid-template-rows: 1fr;
    opacity: 1;
}

.grid-reveal-inner {
    overflow: hidden;
}

.field-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.field-label {
    font-size: var(--text-sm);
    font-weight: 500;
    color: var(--ink-secondary);
}

.password-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.password-input {
    padding-right: 60px;
}

.password-toggle {
    position: absolute;
    right: 8px;
    border: 0;
    background: transparent;
    color: var(--ink-muted);
    font-size: var(--text-xs);
    font-weight: 600;
    cursor: pointer;
    padding: 4px 6px;
}

.password-toggle:hover {
    color: var(--ink);
}

.field-error {
    margin: 0;
    font-size: var(--text-xs);
    color: var(--coral);
}

.auth-submit {
    margin-top: 6px;
    width: 100%;
    min-height: 44px;
}

.auth-preview-panel {
    min-height: 100%;
}

@media (max-width: 767px) {
    .auth-card {
        grid-template-columns: 1fr;
        min-height: auto;
    }

    .auth-form-panel {
        padding: 24px 20px;
    }

    .auth-preview-panel {
        min-height: 280px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .grid-reveal {
        transition: none;
    }
}
</style>
