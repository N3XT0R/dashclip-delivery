<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Video;

use App\Application\Video\AssignWebDavUploaderUseCase;
use App\Models\Clip;
use App\Models\User;
use App\Models\Video;
use App\Repository\TeamRepository;
use Tests\DatabaseTestCase;

final class AssignWebDavUploaderUseCaseTest extends DatabaseTestCase
{
    public function testVideoWithoutClipGetsOneOfTheUploader(): void
    {
        $uploader = $this->user('Mara');
        $video = Video::factory()->create(['team_id' => null]);

        $this->assign($video, $uploader);

        $clip = $video->clips()->sole();
        $this->assertTrue($clip->user->is($uploader));
        $this->assertSame('Mara', $clip->submitted_by);
        $this->assertNull($clip->start_sec);
        $this->assertNull($clip->end_sec);
        $this->assertSame($uploader->ownTeams()->sole()->getKey(), $video->refresh()->team_id);
    }

    public function testClipWithoutSubmitterNameGetsTheSharedNameOfTheTeam(): void
    {
        $uploader = $this->user('Mara');
        $family = $this->app->make(TeamRepository::class)->createTeamForOwner($uploader, 'Family');
        $family->update(['display_name' => 'The Miller family', 'use_shared_name' => true]);
        $video = Video::factory()->create(['team_id' => null]);
        $clip = $this->clip($video, '  ');

        $this->assign($video, $uploader);

        $this->assertTrue($clip->refresh()->user->is($uploader));
        $this->assertSame('The Miller family', $clip->submitted_by);
        $this->assertSame($family->getKey(), $video->refresh()->team_id);
    }

    public function testUnknownSubmitterNameStaysAsCreditButTheClipBelongsToTheUploader(): void
    {
        $uploader = $this->user('Mara');
        $video = Video::factory()->create(['team_id' => null]);
        $clip = $this->clip($video, 'Marra');

        $this->assign($video, $uploader);

        $this->assertTrue($clip->refresh()->user->is($uploader));
        $this->assertSame('Marra', $clip->submitted_by);
    }

    public function testSubmitterNameOfAnotherAccountStillDecides(): void
    {
        $uploader = $this->user('Mara');
        $submitter = $this->user('Jonas');
        $video = Video::factory()->create(['team_id' => null]);
        $clip = $this->clip($video, 'Jonas');

        $this->assign($video, $uploader);

        $this->assertTrue($clip->refresh()->user->is($submitter));
        $this->assertSame($submitter->ownTeams()->sole()->getKey(), $video->refresh()->team_id);
    }

    public function testClipThatAlreadyHasASubmitterIsLeftAlone(): void
    {
        $uploader = $this->user('Mara');
        $submitter = $this->user('Jonas');
        $video = Video::factory()->create(['team_id' => null]);
        $clip = Clip::factory()->for($video, 'video')->forUser($submitter)->create(['submitted_by' => 'Someone']);

        $this->assign($video, $uploader);

        $this->assertTrue($clip->refresh()->user->is($submitter));
        $this->assertSame('Someone', $clip->submitted_by);
    }

    public function testOwnNameMeansTheUploaderAlthoughAnotherAccountHasTheSameName(): void
    {
        $this->user('Mara');
        $uploader = $this->user('Mara');
        $video = Video::factory()->create(['team_id' => null]);
        $bySubmitterName = $this->clip($video, ' mara ');
        $byAccountName = $this->clip($video, 'Mara Account');

        $this->assign($video, $uploader);

        $this->assertTrue($bySubmitterName->refresh()->user->is($uploader));
        $this->assertTrue($byAccountName->refresh()->user->is($uploader));
        $this->assertSame($uploader->ownTeams()->sole()->getKey(), $video->refresh()->team_id);
    }

    public function testVideoThatAlreadyBelongsToSomeoneKeepsItsTeam(): void
    {
        $uploader = $this->user('Mara');
        $video = Video::factory()->create(['team_id' => null]);
        $this->assign($video, $uploader);
        $team = $video->refresh()->team_id;
        $this->app->make(TeamRepository::class)->createTeamForOwner($uploader, 'Family');

        $this->assign($video, $uploader);

        $this->assertSame($team, $video->refresh()->team_id);
        $this->assertSame(1, $video->clips()->count());
    }

    private function assign(Video $video, User $uploader): void
    {
        $this->app->make(AssignWebDavUploaderUseCase::class)->handle($video, $uploader);
    }

    private function user(string $submitterName): User
    {
        return User::factory()->withOwnTeam()->create([
            'name' => $submitterName . ' Account',
            'submitted_name' => $submitterName,
        ]);
    }

    private function clip(Video $video, string $submittedBy): Clip
    {
        return Clip::factory()->for($video, 'video')->create(['submitted_by' => $submittedBy, 'user_id' => null]);
    }
}
