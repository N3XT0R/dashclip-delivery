<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\GrantsModelPermissions;
use Illuminate\Database\Seeder;

class AnnouncementPermissionSeeder extends Seeder
{
    use GrantsModelPermissions;

    /**
     * Let administrators manage the notices shown in the portal.
     */
    public function run(): void
    {
        $this->grantModelPermissions(
            ['Announcement'],
            ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
        );
    }
}
