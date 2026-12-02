<template>
    <div>
        <div v-if="loading" class="d-flex justify-content-center align-items-center" style="min-height: 75vh;">
            <div class="spinner-border text-danger"></div>
        </div>

        <template v-else-if="program">
            <!-- Hero Backdrop -->
            <section class="rg-hero" style="min-height: 62vh;">
                <div class="rg-hero-bg" :style="{ backgroundImage: `url(${program.backdrop_url})` }"></div>
                <div class="rg-hero-overlay"></div>

                <div class="container-fluid px-3 px-lg-5 rg-hero-content">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge bg-danger bg-opacity-90 text-white px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                            <i class="bi bi-youtube"></i> FREE ON YOUTUBE
                        </span>
                        <span class="rg-badge-meta">{{ program.category?.name }}</span>
                        <span class="rg-badge-meta">{{ program.release_year }}</span>
                        <span class="rg-badge-meta">{{ program.age_rating }}</span>
                        <span class="rg-badge-meta">{{ program.language }}</span>
                        <span v-if="program.duration_minutes && program.type !== 'show'" class="rg-badge-meta">
                            {{ program.duration_minutes }} min
                        </span>
                        <span v-if="program.air_schedule" class="rg-badge-meta">
                            <i class="bi bi-tv me-1"></i>{{ program.air_schedule }}
                        </span>
                    </div>

                    <h1 class="rg-hero-title text-white">{{ program.title }}</h1>
                    <p v-if="program.tagline" class="text-warning fw-medium mb-2">{{ program.tagline }}</p>
                    <p class="text-light opacity-75 mb-4" style="max-width: 620px;">{{ program.synopsis }}</p>

                    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                        <a
                            v-if="program.youtube_playlist_url"
                            :href="program.youtube_playlist_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-rg-primary btn-lg d-inline-flex align-items-center gap-2"
                        >
                            <i class="bi bi-youtube fs-4 lh-1"></i>
                            <span>Watch Playlist on YouTube</span>
                        </a>
                        <router-link v-else :to="watchLink" class="btn btn-rg-primary btn-lg d-inline-flex align-items-center gap-2">
                            <i class="bi bi-play-fill fs-4 lh-1"></i>
                            <span>{{ watchHistory ? 'Resume Watching' : 'Watch Now' }}</span>
                        </router-link>

                        <button class="btn btn-rg-glass d-inline-flex align-items-center gap-2" @click="handleWatchlist">
                            <i :class="inWatchlist ? 'bi bi-check-lg text-warning' : 'bi bi-plus-lg'"></i>
                            <span>{{ inWatchlist ? 'In My List' : 'Add to My List' }}</span>
                        </button>

                        <button class="btn btn-rg-glass d-inline-flex align-items-center gap-2" @click="shareShow">
                            <i class="bi bi-share"></i>
                            <span>Share</span>
                        </button>
                    </div>

                    <div class="small text-secondary" v-if="program.cast_list?.length">
                        <span class="text-white fw-semibold">Starring:</span> {{ program.cast_list.join(', ') }}
                        <span v-if="program.director" class="ms-3"><span class="text-white fw-semibold">Director:</span> {{ program.director }}</span>
                    </div>
                </div>
            </section>

            <div class="container-fluid px-3 px-lg-5 py-4">
                <!-- Episodes Section (for TV Shows) -->
                <section v-if="program.type === 'show' && program.episodes?.length" class="mb-5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                        <h2 class="h4 fw-bold mb-0">Episodes</h2>
                        <div class="d-flex gap-2" v-if="seasons.length > 1">
                            <button
                                v-for="s in seasons"
                                :key="s"
                                class="rg-chip"
                                :class="{ active: selectedSeason === s }"
                                @click="selectedSeason = s"
                            >
                                Season {{ s }}
                            </button>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4" v-for="ep in seasonEpisodes" :key="ep.id">
                            <div
                                class="rg-card-wide w-100 h-100"
                                style="flex: unset;"
                                @click="playEpisode(ep.id)"
                            >
                                <div class="rg-card-wide-thumb">
                                    <img :src="ep.thumbnail_url" :alt="ep.title" />
                                    <span class="position-absolute bottom-0 end-0 m-2 badge bg-dark bg-opacity-75">
                                        {{ ep.duration_minutes }}m
                                    </span>
                                </div>
                                <div class="p-3">
                                    <div class="small text-warning fw-semibold mb-1">
                                        S{{ ep.season_number }} • Episode {{ ep.episode_number }}
                                    </div>
                                    <div class="fw-bold text-white mb-1">{{ ep.title }}</div>
                                    <p class="small text-secondary mb-0" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        {{ ep.synopsis }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Related Programs -->
                <ContentRail title="More Like This" icon="bi bi-collection-play" :items="related" />
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ContentRail from '../components/ContentRail.vue';
import { apiFetch, showToast, toggleWatchlist } from '../store/auth';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const program = ref(null);
const related = ref([]);
const inWatchlist = ref(false);
const watchHistory = ref(null);
const selectedSeason = ref(1);

const seasons = computed(() => {
    if (!program.value?.episodes) return [];
    return [...new Set(program.value.episodes.map((e) => e.season_number))];
});

const seasonEpisodes = computed(() => {
    if (!program.value?.episodes) return [];
    return program.value.episodes.filter((e) => e.season_number === selectedSeason.value);
});

const watchLink = computed(() => {
    if (!program.value) return '/';
    if (watchHistory.value?.episode_id) {
        return { path: `/watch/${program.value.slug}`, query: { ep: watchHistory.value.episode_id } };
    }
    return `/watch/${program.value.slug}`;
});

async function loadProgram() {
    loading.value = true;
    try {
        const res = await apiFetch(`/api/programs/${route.params.slug}`);
        program.value = res.program;
        related.value = res.related || [];
        inWatchlist.value = res.in_watchlist;
        watchHistory.value = res.watch_history;
        if (seasons.value.length) {
            selectedSeason.value = seasons.value[0];
        }
    } finally {
        loading.value = false;
    }
}

function playEpisode(epId) {
    router.push({ path: `/watch/${program.value.slug}`, query: { ep: epId } });
}

async function handleWatchlist() {
    if (!program.value) return;
    const result = await toggleWatchlist(program.value.id);
    if (result !== null) {
        inWatchlist.value = result;
    }
}

async function shareShow() {
    try {
        await navigator.clipboard.writeText(window.location.href);
        showToast('Show link copied to clipboard!');
    } catch {
        showToast('Copy the URL from your browser address bar');
    }
}

watch(() => route.params.slug, loadProgram);
onMounted(loadProgram);
</script>
