{{-- Takes over a shared video and reports a broken connection, which the upload itself does not notice. --}}
<div
    x-data="{
        shareMissing: false,
        broken: false,
        uploading: false,
        progress: 0,
        lastProgress: 0,
        watcher: null,
        listeners: null,
        wasShared: @js($isShared),

        init() {
            this.watcher = setInterval(() => this.checkStall(), 5000);
            this.listeners = new AbortController();
            // the names contain capitals, which an attribute cannot express
            const on = (name, handler) => window.addEventListener(name, handler, { signal: this.listeners.signal });
            on('FilePond:processfilestart', () => this.started());
            on('FilePond:processfileprogress', (event) => this.advanced(event.detail.progress));
            on('FilePond:processfile', (event) => this.finished(event.detail.error));
            on('FilePond:removefile', () => this.finished(null));
            on('offline', () => { if (this.uploading) this.broken = true; });
            if (this.wasShared) this.askForSharedVideo();
        },
        destroy() {
            clearInterval(this.watcher);
            this.listeners.abort();
        },
        pond() {
            const field = document.querySelector('.fi-fo-file-upload');
            return field ? Alpine.$data(field).pond : null;
        },
        askForSharedVideo() {
            const worker = navigator.serviceWorker?.controller;
            if (!worker) {
                this.shareMissing = true;
                return;
            }
            const timeout = setTimeout(() => { this.shareMissing = true; }, 10000);
            navigator.serviceWorker.addEventListener('message', (event) => {
                if (event.data?.type !== 'shared-video') return;
                clearTimeout(timeout);
                if (event.data.file) this.addWhenReady(event.data.file);
                else this.shareMissing = true;
            }, { once: true });
            navigator.serviceWorker.startMessages();
            worker.postMessage('share-ready');
        },
        addWhenReady(file, attempt = 0) {
            const pond = this.pond();
            if (pond) pond.addFile(file);
            else if (attempt < 50) setTimeout(() => this.addWhenReady(file, attempt + 1), 200);
            else this.shareMissing = true;
        },
        started() {
            this.uploading = true;
            this.broken = false;
            this.shareMissing = false;
            this.advanced(0);
        },
        advanced(progress) {
            this.progress = progress;
            this.lastProgress = Date.now();
            this.broken = false;
        },
        finished(error) {
            this.uploading = false;
            this.broken = Boolean(error);
        },
        checkStall() {
            if (this.uploading && this.progress < 1 && Date.now() - this.lastProgress > 45000) this.broken = true;
        },
        restart() {
            const pond = this.pond();
            const file = pond?.getFile()?.file;
            this.broken = false;
            if (!file) return;
            pond.removeFile();
            this.addWhenReady(file);
        },
    }"
    role="status"
    aria-live="polite"
>
    <template x-if="broken">
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning">
            <x-slot name="heading">{{ __('upload_app.broken.heading') }}</x-slot>
            <p class="text-sm">{{ __('upload_app.broken.text') }}</p>
            <div class="mt-4">
                <x-filament::button x-on:click="restart()">{{ __('upload_app.broken.restart') }}</x-filament::button>
            </div>
        </x-filament::section>
    </template>
    <template x-if="shareMissing">
        <x-filament::section icon="heroicon-o-information-circle" icon-color="info">
            <x-slot name="heading">{{ __('upload_app.share_missing.heading') }}</x-slot>
            <p class="text-sm">{{ __('upload_app.share_missing.text') }}</p>
        </x-filament::section>
    </template>
</div>
