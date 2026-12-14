<?php

namespace App\Services;

use App\Models\Region;
use Illuminate\Database\Eloquent\Collection;

class TransferRegionMatcher
{
    /**
     * @param  array<int, mixed>  $components
     * @param  Collection<int, Region>  $regions
     */
    public function match(array $components, Collection $regions): ?Region
    {
        $inBali = collect($components)->contains(fn (mixed $component): bool => is_array($component)
            && is_array($component['types'] ?? null)
            && in_array('administrative_area_level_1', $component['types'], true)
            && is_string($component['longText'] ?? null)
            && mb_strtolower(trim($component['longText'])) === 'bali');
        $inIndonesia = collect($components)->contains(fn (mixed $component): bool => is_array($component)
            && is_array($component['types'] ?? null)
            && in_array('country', $component['types'], true)
            && is_string($component['shortText'] ?? null)
            && mb_strtolower(trim($component['shortText'])) === 'id');

        if (! $inBali || ! $inIndonesia) {
            return null;
        }

        foreach ([
            'sublocality_level_4',
            'sublocality_level_3',
            'sublocality_level_2',
            'sublocality_level_1',
            'administrative_area_level_4',
            'administrative_area_level_3',
        ] as $type) {
            $names = collect($components)
                ->filter(fn (mixed $component): bool => is_array($component)
                    && is_array($component['types'] ?? null)
                    && in_array($type, $component['types'], true))
                ->flatMap(fn (array $component): array => [$component['longText'] ?? null, $component['shortText'] ?? null])
                ->filter(fn (mixed $name): bool => is_string($name) && trim($name) !== '')
                ->map(fn (string $name): string => mb_strtolower(trim($name)))
                ->map(function (string $name) use ($regions): string {
                    if ($name !== 'kerobokan kelod') {
                        return $name;
                    }

                    $hasExactRegion = $regions->contains(fn (Region $region): bool => collect(explode('/', $region->name))
                        ->contains(fn (string $part): bool => mb_strtolower(trim($part)) === $name));

                    return $hasExactRegion ? $name : 'kerobokan';
                })
                ->unique();

            $matches = $regions->filter(fn (Region $region): bool => collect(explode('/', $region->name))
                ->map(fn (string $name): string => mb_strtolower(trim($name)))
                ->intersect($names)
                ->isNotEmpty());

            if ($matches->count() > 1) {
                return null;
            }

            if ($matches->count() === 1) {
                return $matches->first();
            }
        }

        return null;
    }
}
