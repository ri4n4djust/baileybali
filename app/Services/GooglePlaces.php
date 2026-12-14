<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use LogicException;
use UnexpectedValueException;

class GooglePlaces
{
    /**
     * @return array<string, string>
     */
    public function search(string $input): array
    {
        $response = Http::acceptJson()
            ->withHeaders([
                'X-Goog-Api-Key' => $this->apiKey(),
                'X-Goog-FieldMask' => 'suggestions.placePrediction.placeId,suggestions.placePrediction.text.text',
            ])
            ->timeout(5)
            ->post('https://places.googleapis.com/v1/places:autocomplete', [
                'input' => $input,
                'languageCode' => 'id',
                'includedRegionCodes' => ['id'],
                'locationBias' => [
                    'circle' => [
                        'center' => [
                            'latitude' => -8.4095,
                            'longitude' => 115.1889,
                        ],
                        'radius' => 50000.0,
                    ],
                ],
            ])
            ->throw();

        $suggestions = $response->json('suggestions');

        if (! is_array($suggestions)) {
            throw new UnexpectedValueException('Google Places Autocomplete returned an invalid response.');
        }

        $results = [];

        foreach ($suggestions as $suggestion) {
            $placeId = data_get($suggestion, 'placePrediction.placeId');
            $placeName = data_get($suggestion, 'placePrediction.text.text');

            if (is_string($placeId) && is_string($placeName) && trim($placeId) !== '' && trim($placeName) !== '') {
                $results[$placeId] = $placeName;
            }
        }

        return $results;
    }

    public function getPlaceName(string $placeId): string
    {
        $response = Http::acceptJson()
            ->withHeaders([
                'X-Goog-Api-Key' => $this->apiKey(),
                'X-Goog-FieldMask' => 'displayName.text',
            ])
            ->timeout(5)
            ->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId))
            ->throw();

        $placeName = $response->json('displayName.text');

        if (! is_string($placeName) || trim($placeName) === '') {
            throw new UnexpectedValueException('Google Places returned a place without a display name.');
        }

        return $placeName;
    }

    /**
     * @return array{name: string, formatted_address: string, latitude: float, longitude: float, address_components: array}
     */
    public function getPlaceDetails(string $placeId): array
    {
        $response = Http::acceptJson()
            ->withHeaders([
                'X-Goog-Api-Key' => $this->apiKey(),
                'X-Goog-FieldMask' => 'displayName.text,formattedAddress,location.latitude,location.longitude,addressComponents',
            ])
            ->timeout(5)
            ->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId))
            ->throw();

        $placeName = $response->json('displayName.text');
        $formattedAddress = $response->json('formattedAddress');
        $latitude = $response->json('location.latitude');
        $longitude = $response->json('location.longitude');

        if (! is_string($placeName) || trim($placeName) === ''
            || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            throw new UnexpectedValueException('Google Places returned incomplete place details.');
        }

        return [
            'name' => $placeName,
            'formatted_address' => is_string($formattedAddress) && trim($formattedAddress) !== ''
                ? $formattedAddress
                : $placeName,
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'address_components' => is_array($response->json('addressComponents')) ? $response->json('addressComponents') : [],
        ];
    }

    public function isConfigured(): bool
    {
        $apiKey = config('services.google_maps.api_key');

        return is_string($apiKey) && trim($apiKey) !== '';
    }

    private function apiKey(): string
    {
        $apiKey = config('services.google_maps.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new LogicException('Set GOOGLE_MAPS_API_KEY to use Google Places.');
        }

        return $apiKey;
    }
}
