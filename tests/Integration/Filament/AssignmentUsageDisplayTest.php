<?php

declare(strict_types=1);

namespace Tests\Integration\Filament;

use App\Filament\Admin\Resources\Assignments\Pages\ViewAssignment;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class AssignmentUsageDisplayTest extends DatabaseTestCase
{
    public function testUsageViewEscapesTextAndRendersLabelledLinkAndEmptyState(): void
    {
        $assignment = Assignment::factory()->create();
        $this->assertStringContainsString('—', $this->renderEvidence($assignment));
        $assignment->usage_reference = '<script>alert(1)</script> https://text.example';
        $assignment->usage_video_url = 'https://example.com/video?a=1&b=2';
        $assignment->save();

        $html = $this->renderEvidence($assignment);

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('href="https://example.com/video?a=1&amp;b=2"', $html);
        $this->assertStringContainsString(__('my_offers.usage.video_url'), $html);
        $this->assertStringNotContainsString('href="https://text.example', $html);
        $assignment->usage_reference = null;
        $this->assertStringContainsString('href=', $this->renderEvidence($assignment));
        $assignment->usage_reference = 'text only';
        $assignment->usage_video_url = null;
        $html = $this->renderEvidence($assignment);
        $this->assertStringContainsString('text only', $html);
        $this->assertStringNotContainsString('href=', $html);
    }

    public function testAdminSeesPersistedEvidenceInAssignmentDetails(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $assignment = Assignment::factory()->create();
        $assignment->usage_reference = 'Folge 401';
        $assignment->usage_video_url = 'https://example.com/video';
        $assignment->save();

        Livewire::test(ViewAssignment::class, ['record' => $assignment->getKey()])
            ->assertStatus(200)
            ->assertSee(__('my_offers.usage.heading'))
            ->assertSee('Folge 401')
            ->assertSee('https://example.com/video');
    }

    public function testAdminSeesUsageHeadingForEmptyAssignmentDetails(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $assignment = Assignment::factory()->create();

        Livewire::test(ViewAssignment::class, ['record' => $assignment->getKey()])
            ->assertStatus(200)
            ->assertSee(__('my_offers.usage.heading'))
            ->assertSee('—');
    }

    /** Render through the public component tag after the old partial is replaced. */
    private function renderEvidence(Assignment $assignment): string
    {
        return Blade::render('<x-filament.assignment-usage-reference :assignment="$assignment" />', [
            'assignment' => $assignment,
        ]);
    }
}
