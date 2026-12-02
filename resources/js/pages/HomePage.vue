<template>
    <div>
        <div v-if="loading" class="container-fluid px-3 px-lg-5 py-4">
            <div class="rg-skeleton w-100 mb-4" style="height: 62vh;"></div>
            <div class="d-flex gap-3 overflow-hidden">
                <div v-for="n in 6" :key="n" class="rg-skeleton" style="flex: 0 0 195px; height: 290px;"></div>
            </div>
        </div>

        <template v-else>
            <HeroCarousel :items="data.featured" />

            <div class="container-fluid px-3 px-lg-5 pt-2" style="position: relative; z-index: 4;">
                <!-- Two-Level Categorisation: Top (All / TV Serials / Reality Shows) + Genres Underneath -->
                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2 pb-1">
                        <button
                            type="button"
                            class="rg-chip fw-semibold"
                            :class="{ active: activeTop === 'all' }"
                            @click="activeTop = 'all'"
                        >
                            <i class="bi bi-grid-fill"></i>
                            <span>All Programs</span>
                        </button>
                        <button
                            type="button"
                            class="rg-chip fw-semibold"
                            :class="{ active: activeTop === 'serials' }"
                            @click="activeTop = 'serials'"
                        >
                            <i class="bi bi-tv"></i>
                            <span>TV Serials</span>
                        </button>
                        <button
                            type="button"
                            class="rg-chip fw-semibold"
                            :class="{ active: activeTop === 'reality' }"
                            @click="activeTop = 'reality'"
                        >
                            <i class="bi bi-mic-fill"></i>
                            <span>Reality Shows</span>
                        </button>
                    </div>

                    <div class="d-flex gap-2 overflow-auto pb-2" style="scrollbar-width: none;">
                        <router-link
                            v-for="cat in visibleCategories"
                            :key="cat.id"
                            :to="{ path: '/browse', query: { ...(activeTop !== 'all' ? { top: activeTop } : {}), category: cat.slug } }"
                            class="rg-chip"
                        >
                            <i :class="['bi', cat.icon || 'bi-collection-play']"></i>
                            <span>{{ cat.name }}</span>
                        </router-link>
                    </div>
                </div>

                <!-- Rengoni Music Awards (RMA / RGMA 2025-26) Registration Section -->
                <section
                    v-if="data.settings?.rma_enabled !== '0'"
                    class="rg-rma-card p-3 p-md-4 rounded-4 mb-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3"
                >
                    <div class="d-flex align-items-start align-items-md-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 52px; height: 52px; background: linear-gradient(135deg, #f5b82e 0%, #e50949 100%); color: #fff;">
                            <i class="bi bi-trophy-fill fs-3"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.7rem;">{{ data.settings?.rma_badge || 'RMA 2025/26' }}</span>
                                <span class="text-warning small fw-semibold">{{ data.settings?.rma_status || 'Official Registration Open' }}</span>
                            </div>
                            <h2 class="h5 fw-bold text-white mb-1">{{ data.settings?.rma_title || 'Rengoni Music Awards (RGMA) 2025/26' }}</h2>
                            <p class="text-secondary small mb-0">
                                {{ data.settings?.rma_description || "Download the official RMA / RGMA registration form from Rengoni TV to submit your entries for Assam's premier music awards." }}
                            </p>
                        </div>
                    </div>
                    <a
                        :href="data.settings?.rma_pdf_url || 'https://rengonitv.com/wp-content/uploads/2026/11/registration_form.pdf'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-rg-primary px-4 py-2 d-inline-flex align-items-center gap-2 align-self-start align-self-lg-center flex-shrink-0"
                    >
                        <i class="bi bi-file-earmark-pdf-fill"></i>
                        <span>Registration Form (PDF)</span>
                    </a>
                </section>

                <!-- SonyLIV-style Top 10 Ranked Carousel -->
                <ContentRail
                    title="Trending In Assam Today"
                    :items="data.trending"
                    :ranked="true"
                    :duration="Number(data.settings?.speed_trending) || 46"
                    :viewAllTo="{ path: '/browse', query: { sort: 'popular' } }"
                />

                <!-- Curated OTT Carousels: Alternating Directions & Varied Tempos -->
                <ContentRail
                    v-if="activeTop !== 'reality'"
                    title="New Releases"
                    :items="data.new_releases"
                    :duration="Number(data.settings?.speed_new_releases) || 34"
                    :reverse="true"
                    :viewAllTo="{ path: '/browse', query: { sort: 'latest' } }"
                />
                <ContentRail
                    v-if="activeTop !== 'reality'"
                    title="Popular TV Serials & Dramas"
                    :items="data.shows"
                    :duration="Number(data.settings?.speed_serials) || 58"
                    :viewAllTo="{ path: '/browse', query: { top: 'serials', category: 'drama-serials' } }"
                />
                <ContentRail
                    v-if="activeTop !== 'reality'"
                    title="Comedy & Thriller Serials"
                    :items="data.movies"
                    :duration="Number(data.settings?.speed_comedy) || 16"
                    :reverse="true"
                    :viewAllTo="{ path: '/browse', query: { top: 'serials', category: 'comedy-satire' } }"
                />
                <ContentRail
                    v-if="activeTop !== 'serials'"
                    title="Reality Shows & Music"
                    :items="data.music_and_shorts"
                    :duration="Number(data.settings?.speed_reality) || 32"
                    :viewAllTo="{ path: '/browse', query: { top: 'reality' } }"
                />
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import ContentRail from '../components/ContentRail.vue';
import HeroCarousel from '../components/HeroCarousel.vue';
import { apiFetch, authState } from '../store/auth';

const loading = ref(true);
const activeTop = ref('all');

const data = reactive({
    featured: [],
    trending: [],
    new_releases: [],
    shows: [],
    movies: [],
    music_and_shorts: [],
    categories: [],
    settings: {},
});

const visibleCategories = computed(() => {
    if (activeTop.value === 'serials' || activeTop.value === 'reality') {
        return data.categories.filter((c) => (c.top_group || 'serials') === activeTop.value);
    }
    return data.categories;
});

async function fetchHome() {
    loading.value = true;
    try {
        const res = await apiFetch('/api/home');
        Object.assign(data, res);
        authState.watchlistIds = res.watchlist_ids || [];
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    fetchHome();
    window.addEventListener('rengoni-auth-changed', fetchHome);
});

onUnmounted(() => {
    window.removeEventListener('rengoni-auth-changed', fetchHome);
});
</script>
