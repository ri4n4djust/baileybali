<?php

namespace App\Http\Controllers;

use App\Models\AirportTransfer;
use App\Models\AirportTransferBooking;
use App\Services\BookingAlertDispatcher;
use App\Services\CurrencyConverter;
use App\Services\CustomerAccountProvisioner;
use App\Services\GooglePlaces;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransferBookingController extends Controller
{
    private const AIRPORT_LOCATION = 'Ngurah Rai International Airport (DPS)';

    private const AIRPORT_LATITUDE = -8.7482;

    private const AIRPORT_LONGITUDE = 115.1675;

    public function store(Request $request, BookingAlertDispatcher $bookingAlerts): RedirectResponse
    {
        $transferTypeOptions = AirportTransfer::transferTypeOptions();
        $transferType = $request->validate([
            'transfer_type' => ['required', Rule::in(array_keys($transferTypeOptions))],
        ])['transfer_type'];
        $needsOriginPlace = $this->needsOriginPlace($transferType);
        $needsDestinationPlace = $this->needsDestinationPlace($transferType);

        $validated = $request->validate([
            'transfer_type' => ['required', Rule::in(array_keys($transferTypeOptions))],
            'airport_transfer_id' => ['required', 'integer', Rule::exists('airport_transfers', 'id')],
            'origin_place_id' => [$needsOriginPlace ? 'required' : 'nullable', 'string', 'max:255'],
            'destination_place_id' => [$needsDestinationPlace ? 'required' : 'nullable', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'service_date' => ['required', 'date', 'after_or_equal:today'],
            'service_time' => ['required', 'date_format:H:i'],
            'journey_type' => ['required', 'in:'.implode(',', array_keys(AirportTransferBooking::JOURNEY_TYPES))],
            'return_date' => ['nullable', 'required_if:journey_type,return', 'date', 'after_or_equal:service_date'],
            'return_time' => ['nullable', 'required_if:journey_type,return', 'date_format:H:i'],
            'passengers' => ['required', 'integer', 'min:1', 'max:255'],
            'flight_number' => ['nullable', 'string', 'max:40'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $selectedTransferIsAvailable = AirportTransfer::query()
            ->whereKey($validated['airport_transfer_id'])
            ->where('is_active', true)
            ->where('transfer_type', $transferType)
            ->exists();

        if (! $selectedTransferIsAvailable) {
            return $this->routeMismatch();
        }

        $matchingTransfers = $this->matchingActiveTransfers(
            $transferType,
            $validated['origin_place_id'] ?? null,
            $validated['destination_place_id'] ?? null,
        )->get();

        if ($matchingTransfers->isNotEmpty()
            && ($matchingTransfers->count() !== 1
                || (int) $matchingTransfers->first()->getKey() !== (int) $validated['airport_transfer_id'])) {
            return $this->routeMismatch();
        }

        $googlePlaces = app(GooglePlaces::class);

        if (! $googlePlaces->isConfigured()) {
            if ($matchingTransfers->isEmpty()) {
                return $this->routeMismatch();
            }

            $placeErrorKey = $needsOriginPlace ? 'origin_place_id' : 'destination_place_id';

            return back()
                ->withInput()
                ->withErrors([
                    $placeErrorKey => 'Location search is unavailable. Please try again later.',
                ]);
        }

        $originPlace = $needsOriginPlace
            ? $googlePlaces->getPlaceDetails($validated['origin_place_id'])
            : null;
        $destinationPlace = $needsDestinationPlace
            ? $googlePlaces->getPlaceDetails($validated['destination_place_id'])
            : null;

        if ($matchingTransfers->isEmpty()) {
            $matchingTransfers = $this->matchingActiveTransfersByAddress(
                $transferType,
                $originPlace['formatted_address'] ?? null,
                $destinationPlace['formatted_address'] ?? null,
            );
        }

        if ($matchingTransfers->count() !== 1
            || (int) $matchingTransfers->first()->getKey() !== (int) $validated['airport_transfer_id']) {
            return $this->routeMismatch();
        }

        $transfer = $matchingTransfers->first();

        $unitPrice = $validated['journey_type'] === AirportTransferBooking::JOURNEY_RETURN
            ? $transfer->return_price
            : $transfer->one_way_price;
        $originName = $originPlace['name'] ?? ($needsOriginPlace ? $transfer->origin : self::AIRPORT_LOCATION);
        $destinationName = $destinationPlace['name'] ?? ($needsDestinationPlace ? $transfer->destination_area : self::AIRPORT_LOCATION);
        $originLatitude = $originPlace['latitude'] ?? ($needsOriginPlace ? $transfer->origin_latitude : self::AIRPORT_LATITUDE);
        $originLongitude = $originPlace['longitude'] ?? ($needsOriginPlace ? $transfer->origin_longitude : self::AIRPORT_LONGITUDE);
        $destinationLatitude = $destinationPlace['latitude'] ?? ($needsDestinationPlace ? $transfer->destination_latitude : self::AIRPORT_LATITUDE);
        $destinationLongitude = $destinationPlace['longitude'] ?? ($needsDestinationPlace ? $transfer->destination_longitude : self::AIRPORT_LONGITUDE);

        $bookingData = [
            'customer_id' => $request->user('customer')?->getAuthIdentifier(),
            'booking_number' => 'TR-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'airport_transfer_id' => $transfer->getKey(),
            'transfer_area_rate_id' => null,
            'transfer_name' => $transfer->title,
            'transfer_type' => $transfer->transfer_type,
            'journey_type' => $validated['journey_type'],
            'origin' => $originName,
            'origin_area' => $originName,
            'origin_place_id' => $needsOriginPlace ? $validated['origin_place_id'] : null,
            'origin_latitude' => $originLatitude,
            'origin_longitude' => $originLongitude,
            'destination' => $destinationName,
            'destination_area' => $destinationName,
            'destination_place_id' => $needsDestinationPlace ? $validated['destination_place_id'] : null,
            'destination_latitude' => $destinationLatitude,
            'destination_longitude' => $destinationLongitude,
            'vehicle_type' => 'To be assigned',
            'service_date' => $validated['service_date'],
            'service_time' => $validated['service_time'],
            'return_date' => $validated['return_date'] ?? null,
            'return_time' => $validated['return_time'] ?? null,
            'passengers' => (int) $validated['passengers'],
            'unit_price' => $unitPrice,
            'flight_number' => $validated['flight_number'] ?? null,
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'customer_note' => $validated['customer_note'] ?? null,
        ];

        $booking = DB::transaction(function () use ($bookingData, $bookingAlerts): AirportTransferBooking {
            if ($bookingData['customer_id'] === null) {
                app(CustomerAccountProvisioner::class)->provision(
                    $bookingData['customer_name'],
                    $bookingData['customer_email'],
                    $bookingData['customer_phone'],
                );
            }
            $booking = AirportTransferBooking::query()->create($bookingData);
            $bookingAlerts->dispatch('Transfer', $booking->booking_number);

            return $booking;
        });

        return redirect()
            ->route('transfer-booking.confirmation')
            ->with('transfer_booking_confirmation_number', $booking->booking_number);
    }

    public function routePrice(Request $request, GooglePlaces $googlePlaces): JsonResponse
    {
        $transferTypeOptions = AirportTransfer::transferTypeOptions();
        $transferType = $request->validate([
            'transfer_type' => ['required', Rule::in(array_keys($transferTypeOptions))],
        ])['transfer_type'];

        $validated = $request->validate([
            'origin_place_id' => [$this->needsOriginPlace($transferType) ? 'required' : 'nullable', 'string', 'max:255'],
            'destination_place_id' => [$this->needsDestinationPlace($transferType) ? 'required' : 'nullable', 'string', 'max:255'],
        ]);

        $matchingTransfers = $this->matchingActiveTransfers(
            $transferType,
            $validated['origin_place_id'] ?? null,
            $validated['destination_place_id'] ?? null,
        )->get();

        if ($matchingTransfers->isEmpty()) {
            if (! $googlePlaces->isConfigured()) {
                return response()->json([
                    'matched' => false,
                    'message' => 'Location search is unavailable. Please try again later.',
                ], 503);
            }

            $originPlace = $this->needsOriginPlace($transferType)
                ? $googlePlaces->getPlaceDetails($validated['origin_place_id'])
                : null;
            $destinationPlace = $this->needsDestinationPlace($transferType)
                ? $googlePlaces->getPlaceDetails($validated['destination_place_id'])
                : null;

            $matchingTransfers = $this->matchingActiveTransfersByAddress(
                $transferType,
                $originPlace['formatted_address'] ?? null,
                $destinationPlace['formatted_address'] ?? null,
            );
        }

        if ($matchingTransfers->count() !== 1) {
            return response()->json([
                'matched' => false,
                'message' => $matchingTransfers->isEmpty()
                    ? 'No active fare matches the selected area.'
                    : 'More than one active fare is configured for this route. Please contact our team.',
            ]);
        }

        $transfer = $matchingTransfers->first();

        return response()->json([
            'matched' => true,
            'airport_transfer_id' => $transfer->getKey(),
            'one_way_price' => $transfer->one_way_price,
            'return_price' => $transfer->return_price,
        ]);
    }

    public function searchPlaces(Request $request, GooglePlaces $googlePlaces): JsonResponse
    {
        if (! $googlePlaces->isConfigured()) {
            return response()->json([
                'message' => 'Location search is unavailable. Please try again later.',
            ], 503);
        }

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        $suggestions = [];

        foreach ($googlePlaces->search($validated['query']) as $placeId => $placeName) {
            $suggestions[] = [
                'place_id' => $placeId,
                'name' => $placeName,
            ];
        }

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }

    public function confirmation(Request $request, CurrencyConverter $currencyConverter): View|RedirectResponse
    {
        $bookingNumber = $request->session()->get('transfer_booking_confirmation_number');

        if (! is_string($bookingNumber) || $bookingNumber === '') {
            return redirect()->route('transfers.index');
        }

        $booking = AirportTransferBooking::query()
            ->where('booking_number', $bookingNumber)
            ->firstOrFail();
        $currencyRates = $currencyConverter->rates();

        return view('transfers.confirmation', [
            'booking' => $booking,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    private function needsOriginPlace(string $transferType): bool
    {
        return in_array($transferType, [
            AirportTransfer::TYPE_AIRPORT_DROPOFF,
            AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        ], true);
    }

    private function needsDestinationPlace(string $transferType): bool
    {
        return in_array($transferType, [
            AirportTransfer::TYPE_AIRPORT_PICKUP,
            AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        ], true);
    }

    private function matchingActiveTransfers(
        string $transferType,
        ?string $originPlaceId,
        ?string $destinationPlaceId,
    ): Builder {
        $query = AirportTransfer::query()
            ->where('is_active', true)
            ->where('transfer_type', $transferType);

        if ($this->needsOriginPlace($transferType)) {
            $query->where('origin_place_id', $originPlaceId);
        }

        if ($this->needsDestinationPlace($transferType)) {
            $query->where('destination_place_id', $destinationPlaceId);
        }

        return $query;
    }

    private function matchingActiveTransfersByAddress(
        string $transferType,
        ?string $originAddress,
        ?string $destinationAddress,
    ): EloquentCollection {
        return AirportTransfer::query()
            ->where('is_active', true)
            ->where('transfer_type', $transferType)
            ->get()
            ->filter(function (AirportTransfer $transfer) use ($transferType, $originAddress, $destinationAddress): bool {
                if ($this->needsOriginPlace($transferType)
                    && ! $this->locationAddressMatchesArea($originAddress, $transfer->origin)) {
                    return false;
                }

                if ($this->needsDestinationPlace($transferType)
                    && ! $this->locationAddressMatchesArea($destinationAddress, $transfer->destination_area)) {
                    return false;
                }

                return true;
            });
    }

    private function locationAddressMatchesArea(?string $address, ?string $area): bool
    {
        if (blank($address) || blank($area)) {
            return false;
        }

        $ignoredAreaTokens = [
            'area',
            'bali',
            'indonesia',
            'regency',
            'kabupaten',
            'kecamatan',
            'district',
            'city',
            'kota',
            'province',
            'provinsi',
            'region',
        ];
        $addressTokens = $this->locationTokens($address, $ignoredAreaTokens);
        $areaTokens = $this->locationTokens($area, $ignoredAreaTokens);

        return $areaTokens !== [] && array_diff($areaTokens, $addressTokens) === [];
    }

    private function routeMismatch(): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors([
                'airport_transfer_id' => 'No unique active transfer fare matches the selected locations. Please choose another location or contact our team.',
            ]);
    }

    /**
     * @param  array<int, string>  $ignoredTokens
     * @return array<int, string>
     */
    private function locationTokens(string $location, array $ignoredTokens): array
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($location), -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($tokens)) {
            return [];
        }

        return array_values(array_unique(array_diff($tokens, $ignoredTokens)));
    }
}
