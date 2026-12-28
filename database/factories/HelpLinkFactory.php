<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enum\Help\HelpPageEnum;
use App\Models\HelpLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HelpLink>
 */
class HelpLinkFactory extends Factory
{
    protected $model = HelpLink::class;

    public function definition(): array
    {
        return [
            'title_de' => 'Hilfe',
            'title_en' => 'Help',
            'url_de' => 'https://help.example.test/seite',
            'url_en' => 'https://help.example.test/en/page',
            'pages' => [HelpPageEnum::UPLOAD],
            'new_until' => null,
        ];
    }
}
