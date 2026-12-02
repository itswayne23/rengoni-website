<template>
    <section class="rg-hero" v-if="current">
        <div
            :key="current.id"
            class="rg-hero-bg"
            :style="{ backgroundImage: `url(${current.backdrop_url})` }"
        ></div>
        <div class="rg-hero-overlay"></div>

        <!-- Subtle Prev/Next Hero Arrows -->
        <button
            v-if="items.length > 1"
            type="button"
            class="rg-hero-arrow prev d-none d-md-flex"
            @click="prevSlide"
            aria-label="Previous slide"
        >
            <i class="bi bi-chevron-left"></i>
        </button>
        <button
            v-if="items.length > 1"
            type="button"
            class="rg-hero-arrow next d-none d-md-flex"
            @click="nextSlide"
            aria-label="Next slide"
        >
            <i class="bi bi-chevron-right"></i>
        </button>

        <div class="container-fluid px-3 px-lg-5 w-100 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-4">
            <div class="rg-hero-content" :key="`content-${current.id}`">
                <!-- Clean Single-Line Editorial Meta (no pill clutter) -->
                <div class="d-flex align-items-center gap-2 mb-2 text-uppercase fw-semibold" style="font-size: 0.76rem; letter-spacing: 0.08em; color: rgba(255, 255, 255, 0.72);">
                    <span class="text-danger d-inline-flex align-items-center gap-1">
                        <i class="bi bi-youtube"></i> Rengoni Official
                    </span>
                    <span class="opacity-50">•</span>
                    <span>{{ current.category?.name }}</span>
                    <span class="opacity-50">•</span>
                    <span>{{ current.release_year }}</span>
                    <span class="opacity-50">•</span>
                    <span>{{ current.age_rating }}</span>
                </div>

                <h1 class="rg-hero-title text-white mb-2">{{ current.title }}</h1>

                <p class="rg-hero-desc text-light opacity-75 mb-4">
                    {{ current.synopsis }}
                </p>

                <!-- Minimalist CTA Row: 1 Primary White Pill + 2 Icon Circles -->
                <div class="d-flex align-items-center gap-2">
                    <a
                        v-if="current.youtube_playlist_url"
                        :href="current.youtube_playlist_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-rg-white px-4 py-2 d-inline-flex align-items-center gap-2"
                    >
                        <i class="bi bi-play-fill fs-5 lh-1"></i>
                        <span>Watch Now</span>
                    </a>
                    <router-link
                        v-else
                        :to="`/watch/${current.slug}`"
                        class="btn btn-rg-white px-4 py-2 d-inline-flex align-items-center gap-2"
                    >
                        <i class="bi bi-play-fill fs-5 lh-1"></i>
                        <span>Watch Now</span>
                    </router-link>

                    <button
                        type="button"
                        class="btn btn-rg-glass rounded-circle p-0 d-inline-flex align-items-center justify-content-center"
                        style="width: 42px; height: 42px;"
                        :title="inWatchlist ? 'Remove from My List' : 'Add to My List'"
                        @click="handleWatchlist"
                    >
                        <i :class="inWatchlist ? 'bi bi-check-lg text-warning' : 'bi bi-plus-lg'"></i>
                    </button>

                    <router-link
                        :to="`/program/${current.slug}`"
                        class="btn btn-rg-glass rounded-circle p-0 d-inline-flex align-items-center justify-content-center"
                        style="width: 42px; height: 42px;"
                        title="Show Details"
                    >
                        <i class="bi bi-info-lg"></i>
                    </router-link>
                </div>
            </div>

            <!-- Minimalist Animated Progress-Pill Indicators -->
            <div class="rg-hero-dots d-flex align-items-center gap-2" v-if="items.length > 1">
                <button
                    v-for="(item, idx) in items"
                    :key="item.id"
                    type="button"
                    class="rg-hero-dot"
                    :class="{ active: idx === activeIndex }"
                    @click="setSlide(idx)"
                    :aria-label="`Slide ${idx + 1}: ${item.title}`"
                    :title="item.title"
                ></button>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { authState, toggleWatchlist } from '../store/auth';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const activeIndex = ref(0);
let timer = null;

const current = computed(() => props.items[activeIndex.value] || null);
const inWatchlist = computed(() => current.value && authState.watchlistIds.includes(current.value.id));

function resetTimer() {
    if (timer) clearInterval(timer);
    timer = setInterval(() => {
        if (props.items.length > 1) {
            activeIndex.value = (activeIndex.value + 1) % props.items.length;
        }
    }, 6500);
}

function setSlide(idx) {
    activeIndex.value = idx;
    resetTimer();
}

function nextSlide() {
    if (!props.items.length) return;
    setSlide((activeIndex.value + 1) % props.items.length);
}

function prevSlide() {
    if (!props.items.length) return;
    setSlide((activeIndex.value - 1 + props.items.length) % props.items.length);
}

async function handleWatchlist() {
    if (current.value) {
        await toggleWatchlist(current.value.id);
    }
}

onMounted(resetTimer);
onUnmounted(() => {
    if (timer) clearInterval(timer);
});
</script>
