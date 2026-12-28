<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\GrantsModelPermissions;
use Illuminate\Database\Seeder;

class HelpLinkPermissionSeeder extends Seeder
{
    use GrantsModelPermissions;

    /**
     * Let administrators decide which help is linked on which portal page.
     */
    public function run(): void
    {
        $this->grantModelPermissions(
            ['HelpLink'],
            ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
        );
    }
}
