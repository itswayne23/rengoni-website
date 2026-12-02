<template>
    <div class="container-fluid px-3 px-lg-5 pt-5 pt-lg-4" style="min-height: 80vh;">
        <div v-if="loading" class="d-flex justify-content-center py-5">
            <div class="spinner-border text-danger"></div>
        </div>

        <template v-else-if="program">
            <div class="mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <router-link :to="`/program/${program.slug}`" class="btn btn-rg-glass btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to {{ program.title }}
                </router-link>
                <span class="rg-badge-meta">{{ program.language }} • {{ program.age_rating }}</span>
            </div>

            <div class="rg-player-shell mb-4">
                <video
                    ref="videoRef"
                    class="w-100 d-block"
                    style="aspect-ratio: 16 / 9; max-height: 72vh; background: #000;"
                    controls
                    autoplay
                    playsinline
                    :src="activeVideoUrl"
                    :poster="activePosterUrl"
                    @loadedmetadata="onLoadedMetadata"
                    @timeupdate="onTimeUpdate"
                ></video>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <h1 class="h3 fw-bold mb-1">
                                {{ program.title }}
                                <span v-if="activeEpisode" class="text-warning fs-5 fw-normal">
                                    — S{{ activeEpisode.season_number }} E{{ activeEpisode.episode_number }}: {{ activeEpisode.title }}
                                </span>
                            </h1>
                            <p class="text-secondary small mb-2">
                                {{ program.category?.name }} • {{ program.release_year }}
                            </p>
                        </div>
                    </div>
                    <p class="text-light opacity-75">
                        {{ activeEpisode?.synopsis || program.synopsis }}
                    </p>
                </div>

                <div class="col-lg-4" v-if="program.episodes?.length">
                    <div class="p-3 rounded-4" style="background: var(--rg-bg-elevated); border: 1px solid var(--rg-border);">
                        <h3 class="h6 fw-bold mb-3">Up Next / Episodes</h3>
                        <div class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;">
                            <button
                                v-for="ep in program.episodes"
                                :key="ep.id"
                                type="button"
                                class="btn text-start p-2 rounded-3 border"
                                :class="activeEpisode?.id === ep.id ? 'border-danger bg-danger bg-opacity-10 text-white' : 'border-secondary border-opacity-25 bg-dark text-secondary'"
                                @click="switchEpisode(ep)"
                            >
                                <div class="small fw-semibold text-white">
                                    S{{ ep.season_number }} E{{ ep.episode_number }} • {{ ep.title }}
                                </div>
                                <div style="font-size: 0.74rem;">{{ ep.duration_minutes }} min</div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { apiFetch, authState } from '../store/auth';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const program = ref(null);
const watchHistory = ref(null);
const videoRef = ref(null);
let lastSavedAt = 0;

const activeEpisode = computed(() => {
    if (!program.value?.episodes?.length) return null;
    const epId = Number(route.query.ep);
    if (epId) {
        return program.value.episodes.find((e) => e.id === epId) || program.value.episodes[0];
    }
    return program.value.episodes[0];
});

const activeVideoUrl = computed(() => {
    return activeEpisode.value?.video_url || program.value?.video_url || '';
});

const activePosterUrl = computed(() => {
    return activeEpisode.value?.thumbnail_url || program.value?.backdrop_url || '';
});

async function loadWatchData() {
    loading.value = true;
    try {
        const res = await apiFetch(`/api/programs/${route.params.slug}`);
        program.value = res.program;
        watchHistory.value = res.watch_history;
    } finally {
        loading.value = false;
    }
}

function onLoadedMetadata() {
    if (!videoRef.value || !watchHistory.value) return;
    const sameEpisode = !activeEpisode.value || watchHistory.value.episode_id === activeEpisode.value.id;
    if (sameEpisode && watchHistory.value.progress_seconds > 5) {
        const target = Math.min(watchHistory.value.progress_seconds, Math.max(0, videoRef.value.duration - 10));
        if (Number.isFinite(target)) {
            videoRef.value.currentTime = target;
        }
    }
}

async function onTimeUpdate() {
    if (!authState.user || !videoRef.value || !program.value) return;
    const now = Date.now();
    if (now - lastSavedAt < 8000) return;
    lastSavedAt = now;

    const current = Math.floor(videoRef.value.currentTime || 0);
    const duration = Math.floor(videoRef.value.duration || 0);
    if (duration < 1 || current < 2) return;

    try {
        await apiFetch('/api/history/progress', {
            method: 'POST',
            body: JSON.stringify({
                program_id: program.value.id,
                episode_id: activeEpisode.value?.id || null,
                progress_seconds: current,
                duration_seconds: duration,
            }),
        });
    } catch {
        // Ignore silent progress save errors
    }
}

function switchEpisode(ep) {
    router.replace({ path: `/watch/${program.value.slug}`, query: { ep: ep.id } });
}

watch(() => route.params.slug, loadWatchData);
onMounted(loadWatchData);
</script>
