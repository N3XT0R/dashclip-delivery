import { strict as assert } from 'node:assert';
import { test } from 'node:test';
import offerReview from '../../../../../resources/js/components/offerReview.js';

function press(key, overrides = {}, element = '') {
    const actions = [];
    const root = {
        querySelector(selector) {
            return {
                getAttribute: () => null,
                click: () => actions.push(selector),
            };
        },
    };
    const event = {
        key,
        target: {
            isContentEditable: element === 'editable',
            closest: selectors => selectors.split(', ').includes(element),
        },
        preventDefault: () => actions.push('prevented'),
        ...overrides,
    };
    offerReview.handleKey(event, root);
    return actions;
}

test('review shortcuts activate the corresponding control exactly once', () => {
    for (const [key, action] of Object.entries({
        ArrowLeft: 'previous', ArrowRight: 'next', ' ': 'play', d: 'select', r: 'return',
    })) {
        assert.deepEqual(press(key), ['prevented', '[data-review-action="' + action + '"]']);
    }
    assert.deepEqual(press('x'), []);
});

test('modified, held, composing and already handled keys leave the review alone', () => {
    for (const flag of ['ctrlKey', 'metaKey', 'altKey', 'shiftKey', 'repeat', 'isComposing', 'defaultPrevented']) {
        assert.deepEqual(press('r', { [flag]: true }), [], flag);
    }
});

test('typing, open dialogs and native space activation keep their normal behavior', () => {
    for (const field of ['input', 'textarea', 'select', 'editable', '[role="textbox"]', '[role="dialog"]']) {
        assert.deepEqual(press('d', {}, field), [], field);
    }
    for (const control of ['video', 'button', 'a', '[role="button"]']) {
        assert.deepEqual(press(' ', {}, control), [], control);
    }
});
