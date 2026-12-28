<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const scenes = [
    {
        id: 'report',
        label: 'Reporting a bug',
        caption: 'Capture reproduction steps, severity, and specimen key.',
        badge: 'BUG-104',
        badgeTone: 'coral',
    },
    {
        id: 'board',
        label: 'Working the board',
        caption: 'Triage, assign, and move issues across columns.',
        badge: 'In Progress',
        badgeTone: 'indigo',
    },
    {
        id: 'verify',
        label: 'Verifying a fix',
        caption: 'Confirm resolution and log completion timestamps.',
        badge: 'Done',
        badgeTone: 'teal',
    },
];

const activeIndex = ref(0);
const paused = ref(false);
let timer = null;

function prefersReducedMotion() {
    return typeof window !== 'undefined' &&
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function startTimer() {
    if (prefersReducedMotion()) return;
    stopTimer();
    timer = window.setInterval(() => {
        if (!paused.value) {
            activeIndex.value = (activeIndex.value + 1) % scenes.length;
        }
    }, 4500);
}

function stopTimer() {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}

function selectScene(idx) {
    activeIndex.value = idx;
}

onMounted(startTimer);
onBeforeUnmount(stopTimer);
</script>

<template>
    <div
        class="auth-carousel"
        aria-label="Specimen workflow preview"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
    >
        <div class="carousel-header">
            <span class="carousel-kicker">Workflow preview</span>
            <span class="carousel-pill" :class="`tone-${scenes[activeIndex].badgeTone}`">
                {{ scenes[activeIndex].badge }}
            </span>
        </div>

        <div class="scene-stage">
            <transition name="scene-fade" mode="out-in">
                <div :key="scenes[activeIndex].id" class="scene-card">
                    <!-- Friendly SVG Robot + Kanban Scene -->
                    <svg
                        viewBox="0 0 280 180"
                        class="scene-svg"
                        role="img"
                        :aria-label="scenes[activeIndex].label"
                    >
                        <!-- Background Kanban columns -->
                        <rect x="14" y="18" width="76" height="144" rx="6" fill="#252F54" stroke="#364375" />
                        <rect x="102" y="18" width="76" height="144" rx="6" fill="#252F54" stroke="#364375" />
                        <rect x="190" y="18" width="76" height="144" rx="6" fill="#252F54" stroke="#364375" />

                        <!-- Column headers -->
                        <rect x="22" y="26" width="38" height="6" rx="3" fill="#AEB4CC" opacity="0.6" />
                        <rect x="110" y="26" width="46" height="6" rx="3" fill="#AEB4CC" opacity="0.6" />
                        <rect x="198" y="26" width="32" height="6" rx="3" fill="#0F766E" />

                        <!-- Static cards -->
                        <rect x="22" y="42" width="60" height="28" rx="4" fill="#FFFDF9" opacity="0.92" />
                        <rect x="22" y="42" width="4" height="28" rx="2" fill="#A8323F" />
                        <rect x="32" y="49" width="36" height="5" rx="2" fill="#1B2340" opacity="0.7" />
                        <rect x="32" y="58" width="24" height="4" rx="2" fill="#565C73" opacity="0.5" />

                        <rect x="110" y="42" width="60" height="28" rx="4" fill="#FFFDF9" opacity="0.92" />
                        <rect x="110" y="42" width="4" height="28" rx="2" fill="#4F46E5" />
                        <rect x="120" y="49" width="38" height="5" rx="2" fill="#1B2340" opacity="0.7" />
                        <rect x="120" y="58" width="22" height="4" rx="2" fill="#565C73" opacity="0.5" />

                        <rect x="198" y="42" width="60" height="28" rx="4" fill="#FFFDF9" opacity="0.92" />
                        <rect x="198" y="42" width="4" height="28" rx="2" fill="#0F766E" />
                        <rect x="208" y="49" width="34" height="5" rx="2" fill="#1B2340" opacity="0.7" />
                        <rect x="208" y="58" width="26" height="4" rx="2" fill="#0F766E" opacity="0.7" />

                        <!-- Active floating card per scene -->
                        <g
                            class="floating-card"
                            :transform="
                                activeIndex === 0
                                    ? 'translate(22, 82)'
                                    : activeIndex === 1
                                      ? 'translate(110, 82)'
                                      : 'translate(198, 82)'
                            "
                        >
                            <rect width="60" height="32" rx="5" fill="#FFFDF9" stroke="#4F46E5" stroke-width="1.5" />
                            <rect
                                width="4"
                                height="32"
                                rx="2"
                                :fill="activeIndex === 0 ? '#A8323F' : activeIndex === 1 ? '#4F46E5' : '#0F766E'"
                            />
                            <rect x="10" y="8" width="38" height="5" rx="2" fill="#1B2340" />
                            <rect x="10" y="18" width="26" height="4" rx="2" fill="#565C73" />
                        </g>

                        <!-- Friendly Robot -->
                        <g
                            class="robot-bob"
                            :transform="
                                activeIndex === 0
                                    ? 'translate(42, 120)'
                                    : activeIndex === 1
                                      ? 'translate(130, 120)'
                                      : 'translate(218, 120)'
                            "
                        >
                            <!-- Antenna -->
                            <line x1="16" y1="0" x2="16" y2="8" stroke="#AEB4CC" stroke-width="2" />
                            <circle
                                cx="16"
                                cy="0"
                                r="3"
                                :fill="activeIndex === 0 ? '#D96C5F' : activeIndex === 1 ? '#818CF8' : '#0F766E'"
                            />
                            <!-- Head -->
                            <rect x="2" y="8" width="28" height="22" rx="6" fill="#E9EAF4" stroke="#1B2340" stroke-width="1.5" />
                            <!-- Eyes -->
                            <circle cx="10" cy="18" r="2.5" fill="#1B2340" />
                            <circle cx="22" cy="18" r="2.5" fill="#1B2340" />
                            <!-- Smile -->
                            <path d="M 11 24 Q 16 27 21 24" fill="none" stroke="#1B2340" stroke-width="1.5" stroke-linecap="round" />
                        </g>
                    </svg>

                    <div class="scene-copy">
                        <h3 class="scene-title">{{ scenes[activeIndex].label }}</h3>
                        <p class="scene-caption">{{ scenes[activeIndex].caption }}</p>
                    </div>
                </div>
            </transition>
        </div>

        <div class="carousel-indicators" role="tablist" aria-label="Workflow scenes">
            <button
                v-for="(scene, idx) in scenes"
                :key="scene.id"
                type="button"
                role="tab"
                class="indicator-btn"
                :class="{ active: idx === activeIndex }"
                :aria-selected="idx === activeIndex"
                @click="selectScene(idx)"
            >
                <span class="indicator-dot" />
                <span class="indicator-label">{{ scene.label }}</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
.auth-carousel {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    padding: 28px;
    background: var(--navy);
    color: var(--on-navy);
    gap: 16px;
}

.carousel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.carousel-kicker {
    font-size: var(--text-xs);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--on-navy-muted);
    font-weight: 600;
}

.carousel-pill {
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 999px;
}

.tone-coral {
    background: var(--coral-soft);
    color: var(--coral);
}

.tone-indigo {
    background: var(--accent-soft);
    color: var(--accent);
}

.tone-teal {
    background: var(--teal-soft);
    color: var(--teal);
}

.scene-stage {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 220px;
}

.scene-card {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.scene-svg {
    width: 100%;
    max-width: 320px;
    height: auto;
    margin: 0 auto;
    display: block;
}

.robot-bob {
    transition: transform 300ms ease;
    animation: robot-float 2.8s ease-in-out infinite;
}

.floating-card {
    transition: transform 300ms ease;
}

@keyframes robot-float {
    0%, 100% {
        filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.25));
    }
    50% {
        filter: drop-shadow(0 6px 8px rgba(0, 0, 0, 0.35));
    }
}

.scene-fade-enter-active,
.scene-fade-leave-active {
    transition: opacity 180ms ease;
}

.scene-fade-enter-from,
.scene-fade-leave-to {
    opacity: 0;
}

.scene-copy {
    text-align: center;
}

.scene-title {
    font-size: var(--text-md);
    font-weight: 600;
    color: var(--on-navy);
    margin: 0 0 4px;
}

.scene-caption {
    font-size: var(--text-sm);
    color: var(--on-navy-muted);
    margin: 0;
}

.carousel-indicators {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: center;
}

.indicator-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--on-navy-border);
    background: transparent;
    color: var(--on-navy-muted);
    font-size: var(--text-xs);
    cursor: pointer;
    transition: background var(--transition), color var(--transition), border-color var(--transition);
}

.indicator-btn:hover {
    background: var(--navy-hover);
    color: var(--on-navy);
}

.indicator-btn.active {
    background: var(--navy-active);
    color: var(--on-navy);
    border-color: var(--accent);
}

.indicator-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

@media (prefers-reduced-motion: reduce) {
    .robot-bob,
    .floating-card,
    .scene-fade-enter-active,
    .scene-fade-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
