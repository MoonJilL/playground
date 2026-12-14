import { qs, qsa, on } from '../core/dom.js';

const STORAGE_PLAYER_ID = 'pg_player_id';
const STORAGE_NICKNAME = 'pg_player_nickname';

function getBaseUrl() {
    return document.body?.dataset?.baseUrl || '';
}

function getCsrfToken() {
    const meta = qs('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
}

function getCurrentPlayer() {
    const id = (document.body?.dataset?.currentPlayerId || '').trim();
    const nickname = (document.body?.dataset?.currentPlayerNickname || '').trim();
    if (!id || !nickname) {
        return null;
    }
    return { id, nickname };
}

function syncDisplayStorage(player) {
    try {
        if (player && player.id && player.nickname) {
            window.localStorage.setItem(STORAGE_PLAYER_ID, String(player.id));
            window.localStorage.setItem(STORAGE_NICKNAME, String(player.nickname));
        } else {
            window.localStorage.removeItem(STORAGE_PLAYER_ID);
            window.localStorage.removeItem(STORAGE_NICKNAME);
        }
    } catch (_error) {
        // Ignore storage errors if localStorage is disabled.
    }
}

function computeInitials(nickname) {
    const parts = String(nickname || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    let initials = '';
    for (const part of parts) {
        initials += part.slice(0, 1).toUpperCase();
        if (initials.length >= 2) {
            break;
        }
    }
    return initials || 'P';
}

function updatePlayerUI(player) {
    const hasPlayer = Boolean(player && player.id && player.nickname);
    const displayName = hasPlayer ? String(player.nickname) : 'Guest Player';

    if (document.body) {
        document.body.dataset.currentPlayerId = hasPlayer ? String(player.id) : '';
        document.body.dataset.currentPlayerNickname = hasPlayer ? String(player.nickname) : '';
    }

    syncDisplayStorage(hasPlayer ? player : null);

    qsa('[data-player-nickname]').forEach((node) => {
        node.textContent = displayName;
    });

    qsa('[data-player-id-label]').forEach((node) => {
        node.textContent = hasPlayer ? `Player #${player.id}` : 'Guest Session';
    });

    qsa('[data-player-id-badge]').forEach((node) => {
        node.textContent = hasPlayer ? `Player #${player.id}` : 'Guest';
    });

    qsa('[data-player-avatar]').forEach((node) => {
        node.textContent = computeInitials(displayName);
    });

    qsa('[data-nickname-action-label]').forEach((node) => {
        node.textContent = hasPlayer ? 'Change Nickname' : 'Set Nickname';
    });

    qsa('.navbar__player-pill').forEach((pill) => {
        pill.classList.toggle('is-identified', hasPlayer);
    });

    const desktopTrigger = qs('[data-player-trigger]');
    if (desktopTrigger) {
        desktopTrigger.setAttribute('aria-haspopup', hasPlayer ? 'menu' : 'dialog');
        desktopTrigger.setAttribute('aria-controls', hasPlayer ? 'navbar-player-menu' : 'nickname-modal');
        desktopTrigger.setAttribute('aria-label', hasPlayer ? 'Open player menu' : 'Set player nickname');
    }

    qsa('[data-nickname-input]').forEach((input) => {
        if (hasPlayer && document.activeElement !== input) {
            input.value = String(player.nickname);
        } else if (!hasPlayer && document.activeElement !== input) {
            input.value = '';
        }
    });

    const modalTitle = qs('[data-nickname-modal-heading]');
    const modalSubtitle = qs('[data-nickname-modal-subtitle]');
    const modalSubmitLabel = qs('[data-nickname-modal] [data-submit-label]');
    if (modalTitle) {
        modalTitle.textContent = hasPlayer ? 'Update Your Nickname' : 'Who are you, Player?';
    }
    if (modalSubtitle) {
        modalSubtitle.textContent = hasPlayer
            ? 'Choose a new display name. Your stats, scores, and player ID stay the same.'
            : 'Pick a nickname to save your stats and climb the leaderboards — no email or password needed.';
    }
    if (modalSubmitLabel) {
        modalSubmitLabel.textContent = hasPlayer ? 'Save Nickname' : "Let's Play";
    }

    document.dispatchEvent(new CustomEvent('pg:player-updated', {
        detail: { player: hasPlayer ? player : null },
    }));
}

function validateClientNickname(rawValue) {
    if (/[\x00-\x1F\x7F]/.test(rawValue)) {
        return { valid: false, nickname: '', error: 'Nickname contains unsupported control characters.' };
    }

    const normalized = rawValue.replace(/\s+/g, ' ').trim();
    const len = Array.from(normalized).length;

    if (len < 2 || len > 24) {
        return { valid: false, nickname: normalized, error: 'Nickname must be between 2 and 24 characters.' };
    }

    if (!/^[\p{L}\p{N} _.\-]+$/u.test(normalized)) {
        return {
            valid: false,
            nickname: normalized,
            error: 'Nickname may only contain letters, numbers, spaces, dots, underscores, and hyphens.',
        };
    }

    const compact = normalized.replace(/[ ._-]/g, '');
    if (Array.from(compact).length < 2) {
        return { valid: false, nickname: normalized, error: 'Nickname must include at least 2 letters or numbers.' };
    }

    return { valid: true, nickname: normalized, error: null };
}

function showFeedback(form, type, message) {
    const feedback = form.querySelector('[data-form-feedback]');
    const input = form.querySelector('[data-nickname-input]');

    if (input) {
        input.classList.toggle('is-invalid', type === 'error');
    }

    if (!feedback) {
        return;
    }

    if (!message) {
        feedback.hidden = true;
        feedback.textContent = '';
        feedback.className = 'alert';
        return;
    }

    feedback.hidden = false;
    feedback.className = `alert ${type === 'success' ? 'alert--success' : 'alert--danger'}`;
    feedback.textContent = message;
}

function setFormLoading(form, isLoading) {
    const submitBtn = form.querySelector('[data-submit-btn]');
    const input = form.querySelector('[data-nickname-input]');

    if (submitBtn) {
        submitBtn.disabled = isLoading;
        submitBtn.classList.toggle('is-loading', isLoading);
    }

    if (input) {
        input.readOnly = isLoading;
    }
}

export function initPlayerIdentity() {
    const initialPlayer = getCurrentPlayer();
    updatePlayerUI(initialPlayer);

    const modalBackdrop = qs('[data-nickname-modal]');
    const menuWrap = qs('[data-player-menu-wrap]');
    const menuTrigger = qs('[data-player-trigger]');
    const playerMenu = qs('[data-player-menu]');

    let lastFocusedBeforeModal = null;

    const closePlayerMenu = () => {
        if (!playerMenu || !menuTrigger || playerMenu.hidden) {
            return;
        }
        playerMenu.hidden = true;
        menuTrigger.setAttribute('aria-expanded', 'false');
    };

    const openPlayerMenu = () => {
        if (!playerMenu || !menuTrigger) {
            return;
        }
        playerMenu.hidden = false;
        menuTrigger.setAttribute('aria-expanded', 'true');
    };

    const openNicknameModal = (triggerElement = null) => {
        if (!modalBackdrop) {
            return;
        }

        closePlayerMenu();
        lastFocusedBeforeModal = triggerElement || document.activeElement;

        const modalForm = modalBackdrop.querySelector('[data-player-identity-form]');
        const modalInput = modalBackdrop.querySelector('[data-nickname-input]');
        const activePlayer = getCurrentPlayer();

        if (modalForm) {
            showFeedback(modalForm, '', '');
        }
        if (modalInput) {
            modalInput.value = activePlayer ? activePlayer.nickname : '';
        }

        modalBackdrop.hidden = false;
        window.requestAnimationFrame(() => {
            modalBackdrop.classList.add('is-open');
            if (modalInput) {
                modalInput.focus();
                modalInput.select();
            }
        });
    };

    const closeNicknameModal = () => {
        if (!modalBackdrop || modalBackdrop.hidden) {
            return;
        }

        modalBackdrop.classList.remove('is-open');
        window.setTimeout(() => {
            if (!modalBackdrop.classList.contains('is-open')) {
                modalBackdrop.hidden = true;
            }
        }, 220);

        if (lastFocusedBeforeModal instanceof HTMLElement) {
            lastFocusedBeforeModal.focus();
            lastFocusedBeforeModal = null;
        }

        document.dispatchEvent(new CustomEvent('pg:nickname-modal-closed', {
            detail: { hasPlayer: Boolean(getCurrentPlayer()) },
        }));
    };

    on(document, 'pg:open-nickname-modal', (event) => {
        openNicknameModal(event.detail?.trigger || null);
    });

    on(document, 'pg:clear-player-identity', () => {
        updatePlayerUI(null);
    });

    if (menuTrigger) {
        on(menuTrigger, 'click', () => {
            if (!getCurrentPlayer()) {
                openNicknameModal(menuTrigger);
                return;
            }

            if (playerMenu && playerMenu.hidden) {
                openPlayerMenu();
            } else {
                closePlayerMenu();
            }
        });
    }

    qsa('[data-open-nickname-modal]').forEach((btn) => {
        on(btn, 'click', () => {
            const mobilePanel = qs('[data-navbar-panel]');
            const mobileToggle = qs('[data-navbar-toggle]');
            if (mobilePanel && mobilePanel.classList.contains('is-open') && mobileToggle) {
                mobilePanel.classList.remove('is-open');
                mobilePanel.hidden = true;
                mobileToggle.setAttribute('aria-expanded', 'false');
            }
            openNicknameModal(btn);
        });
    });

    qsa('[data-nickname-modal-close]').forEach((btn) => {
        on(btn, 'click', () => closeNicknameModal());
    });

    if (modalBackdrop) {
        on(modalBackdrop, 'click', (event) => {
            if (event.target === modalBackdrop) {
                closeNicknameModal();
            }
        });
    }

    on(document, 'click', (event) => {
        if (menuWrap && playerMenu && !playerMenu.hidden) {
            if (!(event.target instanceof Node) || !menuWrap.contains(event.target)) {
                closePlayerMenu();
            }
        }
    });

    on(document, 'keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        if (modalBackdrop && !modalBackdrop.hidden) {
            closeNicknameModal();
            return;
        }
        if (playerMenu && !playerMenu.hidden) {
            closePlayerMenu();
            if (menuTrigger) {
                menuTrigger.focus();
            }
        }
    });

    qsa('[data-player-identity-form]').forEach((form) => {
        const input = form.querySelector('[data-nickname-input]');
        if (input) {
            on(input, 'input', () => {
                if (input.classList.contains('is-invalid')) {
                    input.classList.remove('is-invalid');
                }
            });
        }

        on(form, 'submit', async (event) => {
            event.preventDefault();

            const rawValue = input ? input.value : '';
            const check = validateClientNickname(rawValue);
            if (!check.valid) {
                showFeedback(form, 'error', check.error || 'Please enter a valid nickname.');
                if (input) {
                    input.focus();
                }
                return;
            }

            const wasUnidentified = !getCurrentPlayer();
            const formKind = form.dataset.playerIdentityForm || 'modal';

            showFeedback(form, '', '');
            setFormLoading(form, true);

            try {
                const endpoint = `${getBaseUrl()}/player/identity`;
                const response = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        nickname: check.nickname,
                        _token: getCsrfToken(),
                    }),
                });

                const data = await response.json().catch(() => null);

                if (!response.ok || !data || !data.ok || !data.player) {
                    const errMsg = data && data.error ? String(data.error) : 'Unable to save nickname. Please try again.';
                    showFeedback(form, 'error', errMsg);
                    return;
                }

                updatePlayerUI(data.player);
                showFeedback(form, 'success', String(data.message || 'Nickname saved!'));

                const onPlayerPage = /\/(profile|history)\/?$/.test(window.location.pathname);
                if (formKind === 'onboarding' || (wasUnidentified && onPlayerPage)) {
                    window.setTimeout(() => {
                        window.location.reload();
                    }, 350);
                    return;
                }

                if (formKind === 'modal') {
                    window.setTimeout(() => {
                        closeNicknameModal();
                    }, 550);
                }
            } catch (_error) {
                showFeedback(form, 'error', 'Network error while saving nickname. Please try again.');
            } finally {
                setFormLoading(form, false);
            }
        });
    });
}
