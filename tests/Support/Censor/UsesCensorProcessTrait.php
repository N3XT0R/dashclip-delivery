<?php

declare(strict_types=1);

namespace Tests\Support\Censor;

/** Share lifecycle management without replacing any application collaborator. */
trait UsesCensorProcessTrait
{
    private CensorProcessService $censorProcess;

    private function configureCensorProcess(bool $available = true, string $mode = 'normal'): void
    {
        $this->censorProcess ??= $this->app->make(CensorProcessService::class);
        $this->censorProcess->configure($available, $mode);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->censorProcess)) {
                $this->censorProcess->cleanup();
            }
        } finally {
            parent::tearDown();
        }
    }
}
