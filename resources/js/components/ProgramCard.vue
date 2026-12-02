<template>
    <div class="rg-card-slot" :class="{ 'is-ranked': !!rank }">
        <span v-if="rank" class="rg-rank-number">{{ rank }}</span>

        <!-- Base Poster Card -->
        <div class="rg-card w-100" @click="goToDetail">
            <div class="rg-card-poster" :class="{ 'is-landscape': landscape }">
                <img :src="program.poster_url" :alt="program.title" loading="lazy" />
                <div v-if="ribbonText" class="rg-card-bottom-ribbon">{{ ribbonText }}</div>
            </div>
            <div v-if="landscape" class="p-2 px-3">
                <div class="fw-semibold text-white small text-truncate">{{ program.title }}</div>
                <div class="text-secondary text-truncate" style="font-size: 0.74rem;">
                    {{ program.category?.name || typeLabel }} • {{ program.release_year }}
                </div>
            </div>
        </div>

        <!-- SonyLIV-style Floating Expanded Hover Card -->
        <div class="rg-hover-panel" @click="goToDetail">
            <div class="rg-hover-backdrop">
                <img :src="program.backdrop_url" :alt="program.title" loading="lazy" />
                <div class="rg-hover-backdrop-fade"></div>
                <div class="position-absolute bottom-0 start-0 end-0 px-3 pb-2">
                    <div class="fw-bold text-white fs-6 text-truncate">{{ program.title }}</div>
                </div>
            </div>

            <div class="rg-hover-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <a
                        v-if="program.youtube_playlist_url"
                        :href="program.youtube_playlist_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-rg-white btn-sm flex-grow-1 py-2 d-inline-flex align-items-center justify-content-center gap-1 text-decoration-none"
                        @click.stop
                    >
                        <i class="bi bi-play-fill fs-5 lh-1"></i>
                        <span>Watch Now</span>
                    </a>
                    <button
                        v-else
                        type="button"
                        class="btn btn-rg-white btn-sm flex-grow-1 py-2 d-inline-flex align-items-center justify-content-center gap-1"
                        @click.stop="goToWatch"
                    >
                        <i class="bi bi-play-fill fs-5 lh-1"></i>
                        <span>Watch Now</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-rg-glass btn-sm p-0 d-flex align-items-center justify-content-center"
                        style="width: 38px; height: 38px; border-radius: 8px;"
                        :title="inWatchlist ? 'Remove from My List' : 'Add to My List'"
                        @click.stop="handleToggleWatchlist"
                    >
                        <i :class="inWatchlist ? 'bi bi-check-lg text-warning' : 'bi bi-plus-lg'"></i>
                    </button>
                </div>

                <div class="small fw-semibold text-white mb-1" style="font-size: 0.76rem;">
                    {{ program.release_year }} • {{ typeLabel }} • {{ program.language }} • {{ program.age_rating }}
                </div>

                <p class="rg-hover-synopsis mb-0">
                    {{ program.synopsis }}
                </p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { authState, toggleWatchlist } from '../store/auth';

const props = defineProps({
    program: { type: Object, required: true },
    rank: { type: Number, default: null },
    landscape: { type: Boolean, default: false },
});

const router = useRouter();

const inWatchlist = computed(() => authState.watchlistIds.includes(props.program.id));

const typeLabel = computed(() => {
    const map = {
        show: 'Assamese Show',
        movie: 'Movie',
        short_film: 'Short Film',
        music_video: 'Music Video',
    };
    return map[props.program.type] || 'Program';
});

const ribbonText = computed(() => {
    if (props.program.is_new_release && props.program.type === 'movie') return 'New Movie';
    if (props.program.is_new_release && props.program.type === 'show') return 'New Show';
    if (props.program.is_new_release) return 'New Release';
    return '';
});

function goToDetail() {
    router.push(`/program/${props.program.slug}`);
}

function goToWatch() {
    router.push(`/watch/${props.program.slug}`);
}

async function handleToggleWatchlist() {
    await toggleWatchlist(props.program.id);
}
</script>
