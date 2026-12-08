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

export function delegate(root, eventName, selector, handler) {
    return on(root, eventName, (event) => {
        const matched = event.target instanceof Element ? event.target.closest(selector) : null;
        if (matched && root.contains(matched)) {
            handler(event, matched);
        }
    });
}
