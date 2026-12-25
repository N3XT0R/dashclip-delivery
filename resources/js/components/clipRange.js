/**
 * Pure helpers for the visual clip range on the upload form. The text fields stay the source of
 * truth; the timeline only reads and writes mm:ss values through these functions.
 */

/** Formats whole seconds as mm:ss, minutes may exceed 59. */
export function formatSeconds(seconds) {
    const total = Math.max(0, Math.floor(Number(seconds) || 0));
    const minutes = Math.floor(total / 60);
    const rest = total % 60;

    return `${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`;
}

/** Reads mm:ss (or plain seconds) as whole seconds; anything else is null. */
export function parseTime(value) {
    if (typeof value === 'number' && Number.isFinite(value)) {
        return Math.max(0, Math.floor(value));
    }

    const match = /^\s*(\d+):(\d{1,2})\s*$/.exec(String(value ?? ''));
    if (match) {
        return Number(match[1]) * 60 + Number(match[2]);
    }

    return /^\s*\d+\s*$/.test(String(value ?? '')) ? Number(value) : null;
}

/**
 * Keeps a range valid: inside the video and the start at least one second before the end. The
 * handle that was moved wins, the other one gives way.
 *
 * @param {number} start
 * @param {number} end
 * @param {number} duration
 * @param {'start'|'end'} moved
 * @returns {{start: number, end: number}}
 */
export function clampRange(start, end, duration, moved = 'start') {
    const length = Math.max(1, Math.floor(duration));
    let from = Math.min(Math.max(0, Math.floor(start)), length - 1);
    let to = Math.min(Math.max(1, Math.floor(end)), length);

    if (from >= to) {
        if (moved === 'start') {
            to = Math.min(length, from + 1);
            from = Math.min(from, to - 1);
        } else {
            from = Math.max(0, to - 1);
        }
    }

    return {start: from, end: to};
}

/** Position of a second on the timeline, in percent. */
export function percentOf(seconds, duration) {
    return duration > 0 ? Math.min(100, Math.max(0, (seconds / duration) * 100)) : 0;
}

/**
 * Alpine component: shows the picked file, two handles on a timeline and keeps them in sync with
 * the start and end text fields of the form.
 */
export default function clipRange(statePath) {
    return {
        source: null,
        duration: 0,
        start: 0,
        end: 0,

        init() {
            document.addEventListener('FilePond:addfile', (event) => this.load(event.detail?.file?.file));
            document.addEventListener('FilePond:removefile', () => this.unload());
            this.$wire.$watch(`${statePath}.clip.start_sec`, (value) => this.syncFromField('start', value));
            this.$wire.$watch(`${statePath}.clip.end_sec`, (value) => this.syncFromField('end', value));
        },

        load(file) {
            if (!file) return;
            this.unload();
            this.source = URL.createObjectURL(file);
        },

        unload() {
            if (this.source) URL.revokeObjectURL(this.source);
            this.source = null;
            this.duration = 0;
        },

        loaded(video) {
            this.duration = Math.floor(video.duration || 0);
            const range = clampRange(0, this.duration, this.duration, 'end');
            this.start = range.start;
            this.end = range.end;
            this.$wire.set(`${statePath}.clip.duration`, this.duration);
            this.write();
        },

        move(handle, value) {
            const range = clampRange(
                handle === 'start' ? Number(value) : this.start,
                handle === 'end' ? Number(value) : this.end,
                this.duration,
                handle,
            );
            this.start = range.start;
            this.end = range.end;
            this.seek(handle === 'start' ? this.start : this.end);
            this.write();
        },

        syncFromField(handle, value) {
            const seconds = parseTime(value);
            if (seconds === null || this.duration < 1) return;
            const range = clampRange(
                handle === 'start' ? seconds : this.start,
                handle === 'end' ? seconds : this.end,
                this.duration,
                handle,
            );
            this.start = range.start;
            this.end = range.end;
        },

        seek(seconds) {
            const video = this.$refs.preview;
            if (video) video.currentTime = seconds;
        },

        write() {
            this.$wire.set(`${statePath}.clip.start_sec`, formatSeconds(this.start), false);
            this.$wire.set(`${statePath}.clip.end_sec`, formatSeconds(this.end), false);
        },

        format: formatSeconds,
        percent(seconds) {
            return percentOf(seconds, this.duration);
        },
    };
}
