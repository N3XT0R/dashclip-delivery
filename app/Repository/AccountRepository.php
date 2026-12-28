<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\MailDirection;
use App\Models\ActionToken;
use App\Models\Activity;
use App\Models\Clip;
use App\Models\MailLog;
use App\Models\OfferLinkClick;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Models\Video;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use N3XT0R\LaravelWebdavServer\Models\WebDavAccountModel;

/**
 * Reads everything an account consists of and removes the personal data in it.
 *
 * The updates bypass model events on purpose: the activity log would otherwise record the very
 * values that are being removed.
 */
class AccountRepository
{
    /**
     * Shared teams of the user that still have other members.
     *
     * @return Collection<int, Team>
     */
    public function ownedTeamsWithOtherMembers(User $user): Collection
    {
        return Team::query()
            ->where('owner_id', $user->getKey())
            ->whereHas('users', static fn (Builder $member) => $member->whereKeyNot($user->getKey()))
            ->orderBy('name')
            ->get();
    }

    /**
     * Videos the user submitted, including deleted ones.
     *
     * @return LazyCollection<int, Video>
     */
    public function submittedVideos(User $user): LazyCollection
    {
        return Video::withTrashed()
            ->whereHas('clipsWithTrashed', static fn (Builder $clip) => $clip->where('user_id', $user->getKey()))
            ->with([
                'team',
                'clipsWithTrashed' => static fn ($clips) => $clips->where('user_id', $user->getKey()),
                'clipsWithTrashed.preferredChannel',
                'assignments.channel',
                'assignments.downloads',
            ])
            ->lazyById(100);
    }

    /**
     * Put videos without a team into the user's personal team, so they stay reachable for the cleanup
     * once the user's name is gone from the clips.
     */
    public function adoptVideosWithoutTeam(User $user, Team $team): void
    {
        Video::withTrashed()
            ->whereNull('team_id')
            ->whereHas('clipsWithTrashed', static fn (Builder $clip) => $clip->where('user_id', $user->getKey()))
            ->toBase()
            ->update(['team_id' => $team->getKey()]);
    }

    /**
     * Videos that are not deleted yet in the teams the user owns.
     *
     * @return Collection<int, Video>
     */
    public function videosOfOwnedTeams(User $user): Collection
    {
        return Video::query()
            ->whereHas('team', static fn (Builder $team) => $team->where('owner_id', $user->getKey()))
            ->get();
    }

    /**
     * Remove file name and descriptions of deleted videos; hash, offers and downloads stay.
     *
     * @param list<int> $videoIds
     */
    public function clearDeletedVideos(array $videoIds): void
    {
        Video::onlyTrashed()->whereKey($videoIds)->toBase()->update(['original_name' => null]);
        Clip::withTrashed()->whereIn('video_id', $videoIds)->toBase()->update(['note' => null]);
        $this->clearActivityOf(Video::class, $videoIds);
    }

    /** Remove the submitter from all clips of the user. */
    public function detachClips(User $user): void
    {
        Clip::withTrashed()
            ->where('user_id', $user->getKey())
            ->toBase()
            ->update(['user_id' => null, 'submitted_by' => null]);
    }

    /** Remove access, memberships, messages and settings that only exist for this person. */
    public function deletePersonalRecords(User $user): void
    {
        $id = $user->getKey();
        $tokens = DB::table('oauth_access_tokens')->where('user_id', $id)->pluck('id');
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $tokens)->delete();
        foreach (['oauth_access_tokens', 'oauth_auth_codes', 'oauth_device_codes', 'sessions'] as $table) {
            DB::table($table)->where('user_id', $id)->delete();
        }
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $user->passkeys()->delete();
        $user->notifications()->delete();
        $user->mailConfigs()->delete();
        $user->channelApplications()->delete();
        $user->channels()->detach();
        $user->syncRoles([]);
        $user->syncPermissions([]);
        WebDavAccountModel::query()->where('user_id', $id)->delete();
        ActionToken::query()->where('issued_for_user_id', $id)->delete();
        TeamInvitation::query()->where('email', Str::lower($user->email))->delete();
        OfferLinkClick::query()->where('user_id', $id)->toBase()->update(['user_id' => null, 'user_agent' => null]);

        Export::query()->where('user_id', $id)->get()->each(static function (Export $export): void {
            $export->deleteFileDirectory();
            $export->delete();
        });
    }

    /** Leave the teams of others and strip the user's own teams, which may still hold videos. */
    public function anonymizeTeams(User $user): void
    {
        $owned = Team::query()->where('owner_id', $user->getKey())->get();
        $user->teams()->detach($user->teams()->whereNot('owner_id', $user->getKey())->pluck('teams.id'));

        foreach ($owned as $team) {
            $team->webhooks()->delete();
            TeamInvitation::query()->where('team_id', $team->getKey())->delete();
            $team->newQuery()->whereKey($team->getKey())->toBase()->update([
                'name' => 'Team ' . $team->getKey(),
                'slug' => (string) Str::uuid(),
                'display_name' => null,
            ]);
        }
    }

    /** Remove the address and the content of mails sent to or received from the user. */
    public function clearMailLog(User $user): void
    {
        $needle = '%' . addcslashes($user->email, '%_\\') . '%';

        MailLog::query()
            ->where('to', $user->email)
            ->orWhere(static fn (Builder $mail) => $mail
                ->where('direction', MailDirection::INBOUND->value)
                ->where('meta', 'like', $needle))
            ->toBase()
            ->update(['to' => 'deleted', 'subject' => null, 'meta' => null]);
    }

    /** Replace everything in the user row that points to a person. The row itself stays. */
    public function anonymizeUser(User $user): void
    {
        $id = $user->getKey();
        $this->clearActivityOf(User::class, [$id]);

        User::query()->whereKey($id)->toBase()->update([
            'name' => 'Deleted account ' . $id,
            'submitted_name' => null,
            'email' => 'deleted-' . $id . '@deleted.invalid',
            'email_verified_at' => null,
            'password' => Hash::make(Str::random(64)),
            'remember_token' => null,
            'locale' => null,
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
            'has_email_authentication' => false,
            'last_login_at' => null,
            'last_activity_at' => null,
            'last_login_reminder_sent_at' => null,
            'current_team_id' => null,
            'anonymized_at' => now(),
        ]);
    }

    /**
     * @return LazyCollection<int, User>
     */
    public function anonymizedUsers(): LazyCollection
    {
        return User::query()->whereNotNull('anonymized_at')->lazyById();
    }

    /**
     * @param class-string $type
     * @param list<int> $ids
     */
    private function clearActivityOf(string $type, array $ids): void
    {
        Activity::query()
            ->where('subject_type', $type)
            ->whereIn('subject_id', $ids)
            ->toBase()
            ->update(['properties' => null]);
    }
}
