<template>
    <div class="container-fluid px-3 px-lg-5 rg-page-pad" style="min-height: 75vh;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <h1 class="h2 fw-bold mb-1">{{ pageTitle }}</h1>
                <p class="text-secondary small mb-0">Explore official Rengoni TV serials, reality shows, Bihu &amp; music playlists</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rg-chip"
                    :class="{ active: filters.sort === 'popular' }"
                    @click="setSort('popular')"
                >
                    Most Popular
                </button>
                <button
                    type="button"
                    class="rg-chip"
                    :class="{ active: filters.sort === 'latest' }"
                    @click="setSort('latest')"
                >
                    Latest
                </button>
                <button
                    type="button"
                    class="rg-chip"
                    :class="{ active: filters.sort === 'az' }"
                    @click="setSort('az')"
                >
                    Title A–Z
                </button>
            </div>
        </div>

        <!-- Top Categorisation: All / TV Serials / Reality Shows -->
        <div class="d-flex flex-wrap gap-2 mb-2">
            <button class="rg-chip fw-semibold" :class="{ active: !filters.top }" @click="setTop('')">
                <i class="bi bi-grid-fill"></i>
                <span>All Programs</span>
            </button>
            <button class="rg-chip fw-semibold" :class="{ active: filters.top === 'serials' }" @click="setTop('serials')">
                <i class="bi bi-tv"></i>
                <span>TV Serials</span>
            </button>
            <button class="rg-chip fw-semibold" :class="{ active: filters.top === 'reality' }" @click="setTop('reality')">
                <i class="bi bi-mic-fill"></i>
                <span>Reality Shows</span>
            </button>
        </div>

        <!-- Genre Categorisation Underneath -->
        <div class="d-flex gap-2 overflow-auto pb-3 mb-4" style="scrollbar-width: none;">
            <button class="rg-chip" :class="{ active: !filters.category }" @click="setCategory('')">
                All Genres
            </button>
            <button
                v-for="cat in visibleCategories"
                :key="cat.id"
                class="rg-chip"
                :class="{ active: filters.category === cat.slug }"
                @click="setCategory(cat.slug)"
            >
                <i :class="['bi', cat.icon || 'bi-collection']"></i>
                <span>{{ cat.name }}</span>
            </button>
        </div>

        <div v-if="loading" class="d-flex justify-content-center py-5">
            <div class="spinner-border text-danger"></div>
        </div>

        <div v-else-if="!programs.length" class="text-center py-5">
            <i class="bi bi-film fs-1 text-secondary d-block mb-3"></i>
            <h3 class="h5 text-white">No titles matched your filter</h3>
            <p class="text-secondary small">Try clearing your search or selecting another genre.</p>
            <button class="btn btn-rg-primary btn-sm" @click="resetFilters">Reset Filters</button>
        </div>

        <div v-else class="row g-3 g-md-4">
            <div class="col-12 col-sm-6 col-md-4 col-xl-3" v-for="program in programs" :key="program.id">
                <ProgramCard :program="program" :landscape="true" class="w-100" style="flex: unset;" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ProgramCard from '../components/ProgramCard.vue';
import { apiFetch } from '../store/auth';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const programs = ref([]);
const categories = ref([]);

const filters = reactive({
    top: '',
    type: '',
    category: '',
    q: '',
    sort: 'popular',
});

const serialSlugs = new Set(['drama-serials', 'comedy-satire', 'thriller-crime', 'devotional']);
const realitySlugs = new Set(['reality-talent', 'bihu-music']);

const visibleCategories = computed(() => {
    if (filters.top === 'serials') return categories.value.filter((c) => serialSlugs.has(c.slug));
    if (filters.top === 'reality') return categories.value.filter((c) => realitySlugs.has(c.slug));
    return categories.value;
});

const pageTitle = computed(() => {
    if (filters.q) return `Search results for "${filters.q}"`;
    if (filters.top === 'serials') return 'Rengoni TV Serials';
    if (filters.top === 'reality') return 'Rengoni Reality & Music Shows';
    return 'Browse Rengoni Catalog';
});

function syncFromRoute() {
    filters.top = route.query.top || '';
    filters.type = route.query.type || '';
    filters.category = route.query.category || '';
    filters.q = route.query.q || '';
    filters.sort = route.query.sort || 'popular';
}

async function fetchPrograms() {
    loading.value = true;
    try {
        const params = new URLSearchParams();
        if (filters.top) params.set('top', filters.top);
        if (filters.type) params.set('type', filters.type);
        if (filters.category) params.set('category', filters.category);
        if (filters.q) params.set('q', filters.q);
        if (filters.sort) params.set('sort', filters.sort);

        const res = await apiFetch(`/api/programs?${params.toString()}`);
        programs.value = res.programs || [];
        categories.value = res.categories || [];
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    const query = {};
    if (filters.top) query.top = filters.top;
    if (filters.type) query.type = filters.type;
    if (filters.category) query.category = filters.category;
    if (filters.q) query.q = filters.q;
    if (filters.sort && filters.sort !== 'popular') query.sort = filters.sort;
    router.push({ path: '/browse', query });
}

function setTop(topVal) {
    filters.top = topVal;
    filters.category = '';
    applyFilters();
}

function setCategory(slug) {
    filters.category = slug;
    applyFilters();
}

function setSort(sortVal) {
    filters.sort = sortVal;
    applyFilters();
}

function resetFilters() {
    filters.top = '';
    filters.type = '';
    filters.category = '';
    filters.q = '';
    filters.sort = 'popular';
    router.push({ path: '/browse' });
}

watch(() => route.query, () => {
    syncFromRoute();
    fetchPrograms();
});

onMounted(() => {
    syncFromRoute();
    fetchPrograms();
});
</script>
