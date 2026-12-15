<?php
declare(strict_types=1);

namespace App\Services;

final class ShelfLocation
{
    private const RACKS = [
        [
            'label' => 'FIS',
            'location' => 'Rak 01',
            'category' => 'Fiksi & Sastra',
            'description' => 'Novel, cerpen, puisi, dan karya sastra.',
        ],
        [
            'label' => 'FIL',
            'location' => 'Rak 02',
            'category' => 'Filsafat & Psikologi',
            'description' => 'Filsafat, psikologi, dan pemikiran Jawa.',
        ],
        [
            'label' => 'SAI',
            'location' => 'Rak 03',
            'category' => 'Sains & Teknologi',
            'description' => 'Ilmu pengetahuan, teknologi, dan inovasi.',
        ],
        [
            'label' => 'SEJ',
            'location' => 'Rak 04',
            'category' => 'Sejarah & Budaya',
            'description' => 'Sejarah, tradisi, bahasa, dan kebudayaan Jawa.',
        ],
    ];

    public static function all(): array
    {
        return self::RACKS;
    }

    public static function forCategoryLabel(string $label): ?string
    {
        $label = strtoupper(trim($label));
        foreach (self::RACKS as $rack) {
            if ($rack['label'] === $label) {
                return $rack['location'];
            }
        }
        return null;
    }
}
