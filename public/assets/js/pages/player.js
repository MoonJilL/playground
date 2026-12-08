import { qs } from '../core/dom.js';

const onboardingInput = qs('#onboarding-nickname');
if (onboardingInput && onboardingInput.value.trim() === '') {
    onboardingInput.focus({ preventScroll: true });
}
