export function qs(selector, root = document) {
    return root.querySelector(selector);
}

export function qsa(selector, root = document) {
    return Array.from(root.querySelectorAll(selector));
}

export function on(target, eventName, handler, options) {
    if (!target) {
        return () => {};
    }
    target.addEventListener(eventName, handler, options);
    return () => target.removeEventListener(eventName, handler, options);
}
