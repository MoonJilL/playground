import { initNavbar } from '../components/navbar.js';
import { initPlayerIdentity } from '../components/player-identity.js';
import { initUIComponents } from '../components/ui.js';
import { initRevealMotion, initPageMotion } from './motion.js';

const PlaygroundApp = {
    baseUrl: '',

    init() {
        this.baseUrl = document.body?.dataset?.baseUrl || '';
        initNavbar();
        initPlayerIdentity();
        initUIComponents();
        initRevealMotion();
        initPageMotion();
    },
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => PlaygroundApp.init(), { once: true });
} else {
    PlaygroundApp.init();
}

export default PlaygroundApp;
