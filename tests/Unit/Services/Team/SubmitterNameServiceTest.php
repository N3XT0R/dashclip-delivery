<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Team;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\SubmitterNameService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class SubmitterNameServiceTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>|null, string}>
     */
    public static function cases(): array
    {
        return [
            'no team' => [null, 'Papa M.'],
            'team with shared name' => [['display_name' => ' Familie Müller ', 'use_shared_name' => true], 'Familie Müller'],
            'shared name switched off' => [['display_name' => 'Familie Müller', 'use_shared_name' => false], 'Papa M.'],
            'shared name empty' => [['display_name' => '  ', 'use_shared_name' => true], 'Papa M.'],
            'no shared name' => [['display_name' => null, 'use_shared_name' => true], 'Papa M.'],
        ];
    }

    /**
     * @param array<string, mixed>|null $teamAttributes
     */
    #[DataProvider('cases')]
    public function testChannelsSeeTheSharedTeamNameOnlyWhenTheTeamUsesOne(?array $teamAttributes, string $expected): void
    {
        $user = new User(['name' => 'Papa Müller', 'submitted_name' => 'Papa M.']);
        $team = $teamAttributes === null ? null : new Team($teamAttributes);

        $this->assertSame($expected, (new SubmitterNameService())->forUpload($user, $team));
    }
}
