import { strict as assert } from 'node:assert';
import { test } from 'node:test';
import { clampRange, formatSeconds, parseTime, percentOf } from '../../../../../resources/js/components/clipRange.js';

test('times are written and read as mm:ss', () => {
    assert.equal(formatSeconds(0), '00:00');
    assert.equal(formatSeconds(75.9), '01:15');
    assert.equal(formatSeconds(3725), '62:05');
    assert.equal(parseTime('01:15'), 75);
    assert.equal(parseTime(' 2:5 '), 125);
    assert.equal(parseTime('90'), 90);
    assert.equal(parseTime(42), 42);
    assert.equal(parseTime('1:2:3'), null);
    assert.equal(parseTime(''), null);
});

test('the moved handle wins and the range stays inside the video', () => {
    assert.deepEqual(clampRange(10, 20, 60, 'start'), { start: 10, end: 20 });
    assert.deepEqual(clampRange(25, 20, 60, 'start'), { start: 25, end: 26 });
    assert.deepEqual(clampRange(10, 5, 60, 'end'), { start: 4, end: 5 });
    assert.deepEqual(clampRange(-5, 90, 60, 'end'), { start: 0, end: 60 });
    assert.deepEqual(clampRange(60, 60, 60, 'start'), { start: 59, end: 60 });
    assert.deepEqual(clampRange(0, 0, 60, 'end'), { start: 0, end: 1 });
});

test('positions on the timeline are percentages of the video', () => {
    assert.equal(percentOf(30, 60), 50);
    assert.equal(percentOf(90, 60), 100);
    assert.equal(percentOf(10, 0), 0);
});
