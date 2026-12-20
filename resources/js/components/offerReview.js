const shortcuts = new Map([
    ['ArrowLeft', 'previous'],
    ['ArrowRight', 'next'],
    [' ', 'play'],
    ['d', 'select'],
    ['r', 'return'],
]);

export default {
    handleKey(event, root) {
        if (event.defaultPrevented || event.repeat || event.isComposing ||
            event.ctrlKey || event.altKey || event.metaKey || event.shiftKey ||
            event.target.isContentEditable ||
            event.target.closest('input, textarea, select, [role="textbox"], [role="dialog"], [role="alertdialog"]')) {
            return;
        }

        const action = shortcuts.get(event.key.length === 1 ? event.key.toLowerCase() : event.key);
        if (!action || (action === 'play' && event.target.closest('button, a, video, [role="button"]'))) {
            return;
        }

        const button = root.querySelector('[data-review-action="' + action + '"]');
        if (button && !button.disabled && button.getAttribute('aria-disabled') !== 'true') {
            event.preventDefault();
            button.click();
        }
    },

    togglePlayback(root) {
        const video = root.querySelector('video');
        if (!video) return;

        if (video.paused) {
            video.play().catch(() => video.pause());
        } else {
            video.pause();
        }
    },
};
