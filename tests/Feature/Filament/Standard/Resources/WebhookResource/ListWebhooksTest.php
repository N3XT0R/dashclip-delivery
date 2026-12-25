<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Standard\Resources\WebhookResource;

use App\Enum\Guard\GuardEnum;
use App\Enum\PanelEnum;
use App\Enum\Webhook\WebhookDeliveryStatusEnum;
use App\Enum\Webhook\WebhookEventEnum;
use App\Filament\Standard\Resources\WebhookResource;
use App\Filament\Standard\Resources\WebhookResource\Pages\ListWebhooks;
use App\Models\Team;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Repository\TeamRepository;
use Filament\Facades\Filament;
use App\Services\Webhook\WebhookHostResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class ListWebhooksTest extends DatabaseTestCase
{
    private User $owner;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->owner = User::factory()->withOwnTeam()->create();
        $this->team = app(TeamRepository::class)->getDefaultTeamForUser($this->owner);
        $this->signIn($this->owner);
    }

    public function testOwnerCreatesAnEndpointWithAGeneratedSecret(): void
    {
        Livewire::test(ListWebhooks::class)
            ->callAction('create', [
                'url' => 'https://hooks.example.com/in',
                'events' => [WebhookEventEnum::DOWNLOADED->value],
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $webhook = Webhook::query()->sole();
        $this->assertTrue($webhook->team->is($this->team));
        $this->assertTrue($this->team->webhooks->contains($webhook));
        $this->assertSame([WebhookEventEnum::DOWNLOADED->value], $webhook->events);
        $this->assertStringStartsWith('whsec_', $webhook->secret);
    }

    public function testPlainHttpAddressIsRejected(): void
    {
        Livewire::test(ListWebhooks::class)
            ->callAction('create', [
                'url' => 'http://hooks.example.com/in',
                'events' => [WebhookEventEnum::DOWNLOADED->value],
            ])
            ->assertHasActionErrors(['url']);

        $this->assertSame(0, Webhook::query()->count());
    }

    public function testListShowsOnlyTheTeamsEndpointsWithTheirLastDelivery(): void
    {
        $own = Webhook::factory()->for($this->team)->create(['url' => 'https://own.example.com/in']);
        WebhookDelivery::factory()->for($own)->create(['status' => WebhookDeliveryStatusEnum::FAILED]);
        $foreign = Webhook::factory()->create(['url' => 'https://foreign.example.com/in']);

        Livewire::test(ListWebhooks::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign])
            ->assertTableColumnStateSet('latestDelivery.status', WebhookDeliveryStatusEnum::FAILED, $own);
    }

    public function testOwnerSeesTheSecretAndTheRecentDeliveries(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create(['secret' => 'whsec_visible']);
        WebhookDelivery::factory()->for($webhook)->create(['last_error' => 'Endpoint answered with HTTP 500.']);

        Livewire::test(ListWebhooks::class)
            ->mountTableAction('secret', $webhook)
            ->assertMountedActionModalSee('whsec_visible')
            ->unmountTableAction()
            ->mountTableAction('deliveries', $webhook)
            ->assertMountedActionModalSee('Endpoint answered with HTTP 500.');
    }

    public function testDeliveriesOfAnEndpointWithoutAnyAreShownAsEmpty(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create();

        Livewire::test(ListWebhooks::class)
            ->mountTableAction('deliveries', $webhook)
            ->assertMountedActionModalSee(__('webhooks.no_deliveries'));
    }

    public function testNewSecretReplacesTheOldOne(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create(['secret' => 'whsec_old']);

        Livewire::test(ListWebhooks::class)->callTableAction('rotate_secret', $webhook);

        $this->assertNotSame('whsec_old', $webhook->refresh()->secret);
        $this->assertStringStartsWith('whsec_', $webhook->secret);
    }

    public function testOwnerCreatesAnEndpointWithAnOwnSecret(): void
    {
        $ownSecret = str_repeat('k', WebhookResource::MIN_SECRET_LENGTH);

        Livewire::test(ListWebhooks::class)
            ->callAction('create', [
                'url' => 'https://hooks.example.com/in',
                'events' => [WebhookEventEnum::DOWNLOADED->value],
                'custom_secret' => $ownSecret,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame($ownSecret, Webhook::query()->sole()->secret);
    }

    public function testOwnSecretMustBeLongEnoughAndWithoutSpaces(): void
    {
        $data = ['url' => 'https://hooks.example.com/in', 'events' => [WebhookEventEnum::DOWNLOADED->value]];

        Livewire::test(ListWebhooks::class)
            ->callAction('create', [...$data, 'custom_secret' => 'too-short'])
            ->assertHasActionErrors(['custom_secret' => 'min']);
        Livewire::test(ListWebhooks::class)
            ->callAction('create', [...$data, 'custom_secret' => str_repeat('k', 20).' '.str_repeat('k', 20)])
            ->assertHasActionErrors(['custom_secret' => 'regex']);

        $this->assertSame(0, Webhook::query()->count());
    }

    public function testNewSecretCanBeAnOwnOne(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create(['secret' => 'whsec_old']);
        $ownSecret = str_repeat('n', 40);

        Livewire::test(ListWebhooks::class)
            ->callTableAction('rotate_secret', $webhook, ['custom_secret' => $ownSecret])
            ->assertHasNoTableActionErrors();

        $this->assertSame($ownSecret, $webhook->refresh()->secret);
    }

    public function testTestShowsThePayloadAndReportsASuccessfulDelivery(): void
    {
        $this->resolvesTo(['93.184.216.34']);
        Http::fake(['https://hooks.example.com/*' => Http::response('', 200)]);
        $webhook = Webhook::factory()->for($this->team)->create(['url' => 'https://hooks.example.com/in']);

        Livewire::test(ListWebhooks::class)
            ->mountTableAction('send_test', $webhook)
            ->assertMountedActionModalSee('webhook.test')
            ->setTableActionData(['event' => WebhookEventEnum::UPLOAD_COMPLETED->value])
            ->assertMountedActionModalSee('example.mp4')
            ->callMountedTableAction()
            ->assertNotified(__('webhooks.test.succeeded', ['status' => 200]));

        $this->assertSame(WebhookEventEnum::UPLOAD_COMPLETED->value, WebhookDelivery::query()->sole()->event);
    }

    public function testTestReportsAFailedDelivery(): void
    {
        $this->resolvesTo(['93.184.216.34']);
        Http::fake(['https://hooks.example.com/*' => Http::response('', 404)]);
        $webhook = Webhook::factory()->for($this->team)->create(['url' => 'https://hooks.example.com/in']);

        Livewire::test(ListWebhooks::class)
            ->callTableAction('send_test', $webhook, ['event' => WebhookEventEnum::TEST->value])
            ->assertNotified(__('webhooks.test.failed'));

        $this->assertSame(WebhookDeliveryStatusEnum::FAILED, WebhookDelivery::query()->sole()->status);
    }

    public function testMembersWhoDoNotOwnTheTeamCannotManageEndpoints(): void
    {
        $member = User::factory()->create();
        $this->team->users()->attach($member);
        $webhook = Webhook::factory()->for($this->team)->create();
        $this->signIn($member);

        $this->assertFalse(WebhookResource::canViewAny());
        $this->assertFalse(WebhookResource::canCreate());
        $this->assertFalse(WebhookResource::canEdit($webhook));
        $this->assertFalse(WebhookResource::canDelete($webhook));
    }

    public function testOwnerMayManageEndpoints(): void
    {
        $webhook = Webhook::factory()->for($this->team)->create();

        $this->assertTrue(WebhookResource::canViewAny());
        $this->assertTrue(WebhookResource::canCreate());
        $this->assertTrue(WebhookResource::canDelete($webhook));
        $this->assertSame(__('webhooks.navigation_label'), WebhookResource::getNavigationLabel());
        $this->assertSame(__('webhooks.model_label'), WebhookResource::getModelLabel());
        $this->assertSame(__('webhooks.plural_model_label'), WebhookResource::getPluralModelLabel());
        $this->assertSame(__('nav.settings'), WebhookResource::getNavigationGroup());
    }

    /**
     * @param list<string> $addresses
     */
    private function resolvesTo(array $addresses): void
    {
        $resolver = Mockery::mock(WebhookHostResolver::class);
        $resolver->allows('resolve')->andReturn($addresses);
        $this->app->instance(WebhookHostResolver::class, $resolver);
    }

    private function signIn(User $user): void
    {
        Filament::setCurrentPanel(PanelEnum::STANDARD->value);
        Filament::setTenant($this->team, true);
        Filament::auth()->login($user);
        $this->actingAs($user, GuardEnum::STANDARD->value);
    }
}
