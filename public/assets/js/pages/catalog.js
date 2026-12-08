import { qs, qsa, on } from '../core/dom.js';

function initCatalog() {
    const root = qs('[data-catalog-root]');
    if (!root) {
        return;
    }

    const form = qs('[data-catalog-form]', root);
    const searchInput = qs('[data-catalog-search]', root);
    const sortSelect = qs('[data-catalog-sort]', root);
    const grid = qs('[data-catalog-grid]', root);
    const emptyState = qs('[data-catalog-empty]', root);
    const featured = qs('[data-catalog-featured]', root);
    const visibleCountEl = qs('[data-catalog-visible-count]', root);
    const resetBtn = qs('[data-catalog-reset]', root);

    if (!grid) {
        return;
    }

    const cards = qsa('[data-game-card]', grid);
    const hasServerFilter = root.dataset.hasServerFilter === '1';

    const syncUrlParams = (sortValue, searchValue) => {
        if (typeof window.history?.replaceState !== 'function') {
            return;
        }
        const url = new URL(window.location.href);
        if (sortValue && sortValue !== 'popular') {
            url.searchParams.set('sort', sortValue);
        } else {
            url.searchParams.delete('sort');
        }

        if (!hasServerFilter) {
            if (searchValue.length > 0) {
                url.searchParams.set('q', searchValue);
            } else {
                url.searchParams.delete('q');
            }
        }

        window.history.replaceState({}, '', url.toString());
    };

    const applyFilter = () => {
        const query = (searchInput?.value || '').trim().toLowerCase();
        let visibleCards = 0;

        cards.forEach((card) => {
            const title = (card.dataset.title || '').toLowerCase();
            const matches = query === '' || title.includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleCards += 1;
            }
        });

        // The featured showcase lives outside the grid, so it is matched and
        // counted separately to keep search results and the summary accurate.
        const featuredTitle = (featured?.dataset.title || '').toLowerCase();
        const featuredMatches = featured !== null && (query === '' || featuredTitle.includes(query));
        if (featured) {
            featured.hidden = !featuredMatches;
        }
        const visibleCount = visibleCards + (featuredMatches ? 1 : 0);

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }

        grid.hidden = visibleCards === 0;
        if (emptyState) {
            emptyState.hidden = visibleCount > 0;
        }

        syncUrlParams(sortSelect?.value || 'popular', query);
    };

    const applySort = () => {
        const mode = sortSelect?.value || 'popular';
        const sorted = [...cards].sort((a, b) => {
            if (mode === 'alpha') {
                return (a.dataset.title || '').localeCompare(b.dataset.title || '');
            }

            if (mode === 'newest') {
                const tsDiff = Number(b.dataset.createdTs || 0) - Number(a.dataset.createdTs || 0);
                if (tsDiff !== 0) {
                    return tsDiff;
                }
                return Number(b.dataset.gameId || 0) - Number(a.dataset.gameId || 0);
            }

            // Default: 'popular' (recorded play count DESC, fallback to sort_order ASC, title ASC)
            const playDiff = Number(b.dataset.playCount || 0) - Number(a.dataset.playCount || 0);
            if (playDiff !== 0) {
                return playDiff;
            }
            const orderDiff = Number(a.dataset.sortOrder || 0) - Number(b.dataset.sortOrder || 0);
            if (orderDiff !== 0) {
                return orderDiff;
            }
            return (a.dataset.title || '').localeCompare(b.dataset.title || '');
        });

        const fragment = document.createDocumentFragment();
        sorted.forEach((card) => fragment.appendChild(card));
        grid.appendChild(fragment);

        syncUrlParams(mode, (searchInput?.value || '').trim());
    };

    if (form) {
        on(form, 'submit', (event) => {
            if (!hasServerFilter) {
                event.preventDefault();
                applyFilter();
            }
        });
    }

    if (searchInput) {
        on(searchInput, 'input', applyFilter);
        on(searchInput, 'keydown', (event) => {
            if (event.key === 'Escape' && searchInput.value.length > 0) {
                event.preventDefault();
                searchInput.value = '';
                const clearBtn = qs('[data-search-clear]', root);
                if (clearBtn) {
                    clearBtn.hidden = true;
                }
                applyFilter();
            }
        });
    }

    if (sortSelect) {
        on(sortSelect, 'change', () => {
            applySort();
            applyFilter();
        });
    }

    if (resetBtn && !hasServerFilter) {
        on(resetBtn, 'click', (event) => {
            event.preventDefault();
            if (searchInput) {
                searchInput.value = '';
                const clearBtn = qs('[data-search-clear]', root);
                if (clearBtn) {
                    clearBtn.hidden = true;
                }
            }
            if (sortSelect) {
                sortSelect.value = 'popular';
            }
            applySort();
            applyFilter();
            searchInput?.focus();
        });
    }
}

if (document.readyState !== 'complete') {
    document.addEventListener('DOMContentLoaded', initCatalog, { once: true });
} else {
    initCatalog();
}
