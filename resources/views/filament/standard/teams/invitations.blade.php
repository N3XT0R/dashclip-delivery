<div class="space-y-2 text-sm">
    @forelse ($invitations as $invitation)
        <div class="flex items-center justify-between gap-4" data-team-invitation>
            <span>{{ $invitation->email }} · {{ __('teams.members.invitation_expires', ['date' => $invitation->expires_at->format('d.m.Y')]) }}</span>
            <x-filament::button size="xs" color="gray" wire:click="revokeInvitation({{ $invitation->getKey() }})">
                {{ __('teams.actions.revoke') }}
            </x-filament::button>
        </div>
    @empty
        <p class="text-gray-500 dark:text-gray-400">{{ __('teams.members.no_invitations') }}</p>
    @endforelse
</div>
