<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\GrantsModelPermissions;
use Illuminate\Database\Seeder;

class BlogPermissionSeeder extends Seeder
{
    use GrantsModelPermissions;

    /**
     * Register editorial permissions using the existing Shield naming convention.
     */
    public function run(): void
    {
        $this->grantModelPermissions(
            ['Post', 'PostCategory', 'PostTag'],
            ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Replicate'],
        );
    }
}
