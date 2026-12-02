import { reactive } from 'vue';

export const appBaseUrl = window.location.hostname.endsWith('github.io')
    ? '/rengoni-website/'
    : '/';

export const authState = reactive({
    user: null,
    watchlistIds: [],
    loaded: false,
    showAuthModal: false,
    authMode: 'login',
    showSearchOverlay: false,
    toastMessage: '',
});

let toastTimer = null;
export function showToast(msg) {
    authState.toastMessage = msg;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        authState.toastMessage = '';
    }, 2800);
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

let staticCatalogPromise = null;
async function loadStaticCatalog() {
    if (!staticCatalogPromise) {
        staticCatalogPromise = fetch(`${appBaseUrl}data/catalog.json`).then((r) => r.json());
    }
    return staticCatalogPromise;
}

async function handleStaticApi(url) {
    const parsed = new URL(url, window.location.origin);
    const path = parsed.pathname;
    const catalog = await loadStaticCatalog();
    const programs = catalog.programs || [];
    const categories = catalog.categories || [];

    if (path.endsWith('/api/auth/user')) {
        return { user: null };
    }

    if (path.endsWith('/api/home')) {
        return {
            featured: programs.filter((p) => p.is_featured).slice(0, 5),
            trending: programs.filter((p) => p.is_trending).slice(0, 10),
            new_releases: programs.filter((p) => p.is_new_release).slice(0, 10),
            shows: programs.filter((p) => ['drama-serials', 'devotional'].includes(p.category?.slug)).slice(0, 12),
            movies: programs.filter((p) => ['comedy-satire', 'thriller-crime'].includes(p.category?.slug)).slice(0, 12),
            music_and_shorts: programs.filter((p) => ['bihu-music', 'reality-talent'].includes(p.category?.slug)).slice(0, 12),
            categories,
            continue_watching: [],
            watchlist_ids: JSON.parse(localStorage.getItem('rg_watchlist') || '[]'),
        };
    }

    if (path.endsWith('/api/programs')) {
        let list = [...programs];
        const top = parsed.searchParams.get('top');
        const category = parsed.searchParams.get('category');
        const q = (parsed.searchParams.get('q') || '').trim().toLowerCase();
        const sort = parsed.searchParams.get('sort') || 'popular';

        if (top === 'serials') {
            list = list.filter((p) => ['drama-serials', 'comedy-satire', 'thriller-crime', 'devotional'].includes(p.category?.slug));
        } else if (top === 'reality') {
            list = list.filter((p) => ['reality-talent', 'bihu-music'].includes(p.category?.slug));
        }
        if (category) {
            list = list.filter((p) => p.category?.slug === category);
        }
        if (q) {
            list = list.filter((p) =>
                p.title.toLowerCase().includes(q) || (p.synopsis || '').toLowerCase().includes(q)
            );
        }
        if (sort === 'latest') {
            list.sort((a, b) => (b.release_year - a.release_year) || (b.views_count - a.views_count));
        } else if (sort === 'az') {
            list.sort((a, b) => a.title.localeCompare(b.title));
        } else {
            list.sort((a, b) => b.views_count - a.views_count);
        }
        return { programs: list, categories };
    }

    if (path.includes('/api/programs/')) {
        const slug = path.split('/api/programs/')[1];
        const program = programs.find((p) => p.slug === slug) || programs[0];
        const related = programs.filter((p) => p.id !== program.id && p.category_id === program.category_id).slice(0, 8);
        return { program, related, in_watchlist: false, watch_history: null };
    }

    return {};
}

export async function apiFetch(url, options = {}) {
    if (window.location.hostname.endsWith('github.io')) {
        return handleStaticApi(url);
    }

    const isFormData = options.body instanceof FormData;
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const err = new Error(data.message || 'Request failed');
        err.status = res.status;
        err.errors = data.errors || {};
        throw err;
    }
    return data;
}

export async function loadCurrentUser() {
    try {
        const data = await apiFetch('/api/auth/user');
        authState.user = data.user;
    } catch {
        authState.user = null;
    } finally {
        authState.loaded = true;
    }
}

export function openAuthModal(mode = 'login') {
    authState.authMode = mode;
    authState.showAuthModal = true;
}

export async function toggleWatchlist(programId) {
    if (window.location.hostname.endsWith('github.io')) {
        const ids = new Set(authState.watchlistIds);
        const added = !ids.has(programId);
        if (added) ids.add(programId);
        else ids.delete(programId);
        authState.watchlistIds = [...ids];
        localStorage.setItem('rg_watchlist', JSON.stringify(authState.watchlistIds));
        showToast(added ? 'Added to My List' : 'Removed from My List');
        return added;
    }

    if (!authState.user) {
        openAuthModal('login');
        return null;
    }
    const data = await apiFetch('/api/watchlist/toggle', {
        method: 'POST',
        body: JSON.stringify({ program_id: programId }),
    });
    authState.watchlistIds = data.watchlist_ids || [];
    showToast(data.in_watchlist ? 'Added to My List' : 'Removed from My List');
    return data.in_watchlist;
}

export async function logoutUser() {
    await apiFetch('/api/auth/logout', { method: 'POST' });
    authState.user = null;
    authState.watchlistIds = [];
}
