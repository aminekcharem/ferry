<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCtnReservationMessageRequest;
use App\Http\Requests\UpdateCtnReservationMessageRequest;
use App\Http\Requests\UpdateCtnReservationStatusRequest;
use App\Mail\FerryReservationReceived;
use App\Models\CtnReservationMessage;
use App\Services\ApplicationSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CtnReservationMessageController extends Controller
{
    public function __construct(private readonly ApplicationSettingService $settings) {}

    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:d/m/Y'],
            'date_to' => ['nullable', 'date_format:d/m/Y'],
            'status' => ['nullable', 'string', 'in:pending,reserved,cancelled'],
        ]);
        $dateFrom = $this->dateFilterForQuery($filters['date_from'] ?? null);
        $dateTo = $this->dateFilterForQuery($filters['date_to'] ?? null);

        if ($dateFrom !== null && $dateTo !== null && $dateTo < $dateFrom) {
            return back()
                ->withInput()
                ->withErrors(['date_to' => 'The received to date must be after or equal to the received from date.']);
        }

        $messagesQuery = CtnReservationMessage::query()
            ->when($dateFrom, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($dateTo, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));

        $unreadCount = CtnReservationMessage::unread()->count();

        return view('backoffice.ctn-reservations.index', [
            'messages' => $messagesQuery->latest()->paginate(15)->withQueryString(),
            'unreadCount' => $unreadCount,
            'filters' => $filters,
            'statuses' => CtnReservationMessage::STATUSES,
        ]);
    }

    public function show(CtnReservationMessage $ctnReservationMessage): View
    {
        if ($ctnReservationMessage->viewed_at === null) {
            $ctnReservationMessage->forceFill(['viewed_at' => now()])->save();
        }

        return view('backoffice.ctn-reservations.show', [
            'message' => $ctnReservationMessage->load(['statusNotes.user']),
            'statuses' => CtnReservationMessage::STATUSES,
            'isEditing' => false,
        ]);
    }

    public function edit(CtnReservationMessage $ctnReservationMessage): View
    {
        if ($ctnReservationMessage->viewed_at === null) {
            $ctnReservationMessage->forceFill(['viewed_at' => now()])->save();
        }

        return view('backoffice.ctn-reservations.show', [
            'message' => $ctnReservationMessage->load(['statusNotes.user']),
            'statuses' => CtnReservationMessage::STATUSES,
            'isEditing' => true,
        ]);
    }

    public function updateStatus(
        UpdateCtnReservationStatusRequest $request,
        CtnReservationMessage $ctnReservationMessage
    ): RedirectResponse {
        $data = $request->validated();
        $previousStatus = $ctnReservationMessage->status;

        DB::transaction(function () use ($ctnReservationMessage, $data, $previousStatus, $request): void {
            $ctnReservationMessage->forceFill([
                'status' => $data['status'],
            ])->save();

            $ctnReservationMessage->statusNotes()->create([
                'user_id' => $request->user()->id,
                'from_status' => $previousStatus,
                'to_status' => $data['status'],
                'note' => $data['note'],
            ]);
        });

        return redirect()
            ->route('backoffice.ctn-reservations.show', $ctnReservationMessage)
            ->with('status', 'The reservation status has been updated.');
    }

    public function update(
        UpdateCtnReservationMessageRequest $request,
        CtnReservationMessage $ctnReservationMessage
    ): RedirectResponse {
        $data = $request->validatedForStorage();
        $isRoundTrip = $data['journey_type'] === 'round_trip';
        $hasTrailer = $request->boolean('has_trailer');
        $hasVehicleDimensions = $request->boolean('vehicle_custom_dimensions');
        $hasRoofBox = $request->boolean('has_roof_box');
        $hasRoofExtra = $request->boolean('has_roof_extra');
        $hasBackExtra = $request->boolean('has_back_extra');

        $reservationData = array_merge($data, [
            'return_country' => $isRoundTrip ? ($data['return_country'] ?? null) : null,
            'return_date' => $isRoundTrip ? ($data['return_date'] ?? null) : null,
            'return_passengers' => $isRoundTrip ? ($data['return_passengers'] ?? null) : null,
            'outward_cabins' => $data['outward_cabins'] ?? [],
            'return_cabins' => $isRoundTrip ? ($data['return_cabins'] ?? []) : null,
            'vehicle_custom_dimensions' => $hasVehicleDimensions,
            'vehicle_length' => $hasVehicleDimensions ? ($data['vehicle_length'] ?? null) : null,
            'vehicle_width' => $hasVehicleDimensions ? ($data['vehicle_width'] ?? null) : null,
            'vehicle_height' => $hasVehicleDimensions ? ($data['vehicle_height'] ?? null) : null,
            'has_roof_box' => $hasRoofBox,
            'has_roof_extra' => $hasRoofExtra,
            'roof_extra_height' => $hasRoofExtra ? ($data['roof_extra_height'] ?? null) : null,
            'roof_extra_outward' => $hasRoofExtra && $request->boolean('roof_extra_outward'),
            'has_back_extra' => $hasBackExtra,
            'back_extra_length' => $hasBackExtra ? ($data['back_extra_length'] ?? null) : null,
            'back_extra_outward' => $hasBackExtra && $request->boolean('back_extra_outward'),
            'has_trailer' => $hasTrailer,
            'trailer_outward' => $hasTrailer && $request->boolean('trailer_outward'),
            'trailer_return' => $hasTrailer && $isRoundTrip && $request->boolean('trailer_return'),
            'trailer_type' => $hasTrailer ? ($data['trailer_type'] ?? null) : null,
            'trailer_length' => $hasTrailer ? ($data['trailer_length'] ?? null) : null,
            'trailer_width' => $hasTrailer ? ($data['trailer_width'] ?? null) : null,
            'trailer_height' => $hasTrailer ? ($data['trailer_height'] ?? null) : null,
            'trailer_license_number' => $hasTrailer ? ($data['trailer_license_number'] ?? null) : null,
            'trailer_owner' => $hasTrailer ? ($data['trailer_owner'] ?? null) : null,
            'height_acceptance' => true,
        ]);

        unset($reservationData['booking_website']);
        $trackedAttributes = array_keys($reservationData);
        $changes = [];

        foreach ($trackedAttributes as $attribute) {
            $oldValue = $ctnReservationMessage->getAttribute($attribute);
            $newValue = $reservationData[$attribute];

            if ($oldValue instanceof \DateTimeInterface) {
                $oldValue = $oldValue->format('Y-m-d');
            }

            if (in_array($attribute, ['outward_cabins', 'return_cabins'], true)) {
                $oldValue = $oldValue ?? [];
                $newValue = $newValue ?? [];
            }

            if ($this->valuesDiffer($attribute, $oldValue, $newValue)) {
                $changes[$attribute] = [
                    'old' => $this->formatChangeValue($oldValue, $attribute),
                    'new' => $this->formatChangeValue($newValue, $attribute),
                ];
            }
        }

        DB::transaction(function () use ($ctnReservationMessage, $reservationData, $changes, $request): void {
            $ctnReservationMessage->forceFill($reservationData)->save();

            if ($changes === []) {
                return;
            }

            $changeLines = collect($changes)
                ->map(fn (array $change, string $attribute): string => "- {$attribute}: {$change['old']} -> {$change['new']}")
                ->implode("\n");

            $ctnReservationMessage->statusNotes()->create([
                'user_id' => $request->user()->id,
                'from_status' => $ctnReservationMessage->status,
                'to_status' => $ctnReservationMessage->status,
                'note' => "Reservation details updated:\n{$changeLines}",
            ]);
        });

        return redirect()
            ->route('backoffice.ctn-reservations.show', $ctnReservationMessage)
            ->with('status', $changes === [] ? 'No reservation changes were detected.' : 'The reservation has been updated.');
    }

    public function store(StoreCtnReservationMessageRequest $request): RedirectResponse
    {
        $data = $request->validatedForStorage();
        $isRoundTrip = $data['journey_type'] === 'round_trip';
        $hasTrailer = $request->boolean('has_trailer');
        $hasVehicleDimensions = $request->boolean('vehicle_custom_dimensions');
        $hasRoofBox = $request->boolean('has_roof_box');
        $hasRoofExtra = $request->boolean('has_roof_extra');
        $hasBackExtra = $request->boolean('has_back_extra');

        $reservationData = array_merge($data, [
            'return_country' => $isRoundTrip ? ($data['return_country'] ?? null) : null,
            'return_date' => $isRoundTrip ? ($data['return_date'] ?? null) : null,
            'return_passengers' => $isRoundTrip ? ($data['return_passengers'] ?? null) : null,
            'outward_cabins' => $data['outward_cabins'] ?? [],
            'return_cabins' => $isRoundTrip ? ($data['return_cabins'] ?? []) : null,
            'vehicle_custom_dimensions' => $hasVehicleDimensions,
            'vehicle_length' => $hasVehicleDimensions ? ($data['vehicle_length'] ?? null) : null,
            'vehicle_width' => $hasVehicleDimensions ? ($data['vehicle_width'] ?? null) : null,
            'vehicle_height' => $hasVehicleDimensions ? ($data['vehicle_height'] ?? null) : null,
            'has_roof_box' => $hasRoofBox,
            'has_roof_extra' => $hasRoofExtra,
            'roof_extra_height' => $hasRoofExtra ? ($data['roof_extra_height'] ?? null) : null,
            'roof_extra_outward' => $hasRoofExtra && $request->boolean('roof_extra_outward'),
            'has_back_extra' => $hasBackExtra,
            'back_extra_length' => $hasBackExtra ? ($data['back_extra_length'] ?? null) : null,
            'back_extra_outward' => $hasBackExtra && $request->boolean('back_extra_outward'),
            'has_trailer' => $hasTrailer,
            'trailer_outward' => $hasTrailer && $request->boolean('trailer_outward'),
            'trailer_return' => $hasTrailer && $isRoundTrip && $request->boolean('trailer_return'),
            'trailer_type' => $hasTrailer ? ($data['trailer_type'] ?? null) : null,
            'trailer_length' => $hasTrailer ? ($data['trailer_length'] ?? null) : null,
            'trailer_width' => $hasTrailer ? ($data['trailer_width'] ?? null) : null,
            'trailer_height' => $hasTrailer ? ($data['trailer_height'] ?? null) : null,
            'trailer_license_number' => $hasTrailer ? ($data['trailer_license_number'] ?? null) : null,
            'trailer_owner' => $hasTrailer ? ($data['trailer_owner'] ?? null) : null,
            'height_acceptance' => true,
            'submitted_ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $this->dropUnsupportedVehicleExtraEquipmentColumns($reservationData);

        if (! $this->supportsReturnCountryColumn()) {
            unset($reservationData['return_country']);
        }

        if (! $this->supportsFavoriteFerryCompanyColumn()) {
            unset($reservationData['favorite_ferry_company']);
        }

        $reservation = CtnReservationMessage::create($reservationData);
        $reservation->setAttribute('favorite_ferry_company', $data['favorite_ferry_company']);

        $this->sendBookingNotifications($reservation);

        $locale = in_array($request->route('locale'), ['en', 'fr', 'de'], true)
            ? $request->route('locale')
            : 'en';

        $redirectParameters = $request->boolean('embed')
            ? ['embed' => 1, 'reservation_sent' => 1]
            : [];

        $successMessages = [
            'en' => 'Your ferry reservation request has been sent.',
            'fr' => 'Votre demande de reservation ferry a bien ete envoyee.',
            'de' => 'Ihre Faehrreservierungsanfrage wurde gesendet.',
        ];

        if ($locale === 'en' && ! $request->route('locale')) {
            return redirect()
                ->route('reservation.ctn', $redirectParameters)
                ->with('status', $successMessages[$locale]);
        }

        return redirect()
            ->route('reservation.ctn.localized', array_merge(['locale' => $locale], $redirectParameters))
            ->with('status', $successMessages[$locale]);
    }

    private function sendBookingNotifications(CtnReservationMessage $reservation): void
    {
        $this->sendAdminBookingNotification($reservation);
        $this->sendCustomerBookingNotification($reservation);
    }

    private function formatChangeValue(mixed $value, ?string $attribute = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            if (in_array($attribute, ['outward_cabins', 'return_cabins'], true)) {
                $cabinLabels = [
                    'suite_office_lounge' => 'Suite office or lounge, large bed with 2+2 separate beds',
                    'exclusive_4_window' => 'Cabin with private bathroom - 4 beds - with porthole',
                    'exclusive_4_no_window' => 'Cabin with private bathroom - 4 beds - without porthole',
                    'exclusive_2_lower_no_window' => 'Private bathroom cabin - 2 lower beds - without porthole',
                    'shared_4_no_window_female' => 'One bed in a 4-berth cabin - without porthole - female',
                    'shared_4_no_window_male' => 'One bed in a 4-berth cabin - without porthole - male',
                    'shared_4_window_female' => 'One bed in a 4-berth cabin - with porthole - female',
                    'shared_4_window_male' => 'One bed in a 4-berth cabin - with porthole - male',
                    'shared_2_no_window_female' => 'One bed in a 2-berth cabin - without porthole - female',
                    'shared_2_no_window_male' => 'One bed in a 2-berth cabin - without porthole - male',
                    'armchair_deck_7_front' => 'Seat in lounge armchair, deck 7 front (Faut)',
                ];

                $formattedCabins = collect($value)
                    ->filter(fn ($count) => (int) $count > 0)
                    ->map(fn ($count, $cabin) => ($cabinLabels[$cabin] ?? $cabin) . ' x ' . $count)
                    ->values()
                    ->implode(', ');

                return $formattedCabins !== '' ? $formattedCabins : '-';
            }

            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '-';
        }

        return (string) $value;
    }

    private function valuesDiffer(string $attribute, mixed $oldValue, mixed $newValue): bool
    {
        if (in_array($attribute, ['outward_cabins', 'return_cabins'], true)) {
            return $this->normalizeCabinSelections($oldValue) !== $this->normalizeCabinSelections($newValue);
        }

        $booleanAttributes = [
            'vehicle_custom_dimensions',
            'has_roof_box',
            'has_roof_extra',
            'roof_extra_outward',
            'has_back_extra',
            'back_extra_outward',
            'has_trailer',
            'trailer_outward',
            'trailer_return',
            'height_acceptance',
        ];

        if (in_array($attribute, $booleanAttributes, true)) {
            return (bool) $oldValue !== (bool) $newValue;
        }

        if (is_array($oldValue) || is_array($newValue)) {
            return $this->normalizeComparableArray($oldValue) != $this->normalizeComparableArray($newValue);
        }

        if (($oldValue === null || $oldValue === '') && ($newValue === null || $newValue === '')) {
            return false;
        }

        return $oldValue != $newValue;
    }

    private function normalizeCabinSelections(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->filter(fn ($count) => (int) $count > 0)
            ->map(fn ($count) => (int) $count)
            ->sortKeys()
            ->all();
    }

    private function normalizeComparableArray(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value === '' ? null : $value;
        }

        $normalized = [];
        foreach ($value as $key => $nestedValue) {
            $normalized[$key] = $this->normalizeComparableArray($nestedValue);
        }

        return $normalized;
    }

    private function sendAdminBookingNotification(CtnReservationMessage $reservation): void
    {
        $recipients = $this->settings->bookingNotificationEmails();

        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send(new FerryReservationReceived($reservation));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function sendCustomerBookingNotification(CtnReservationMessage $reservation): void
    {
        try {
            Mail::to($reservation->customer_email)->send(new FerryReservationReceived($reservation, customerCopy: true));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function dropUnsupportedVehicleExtraEquipmentColumns(array &$reservationData): void
    {
        foreach (['has_roof_box', 'has_roof_extra', 'roof_extra_height', 'roof_extra_outward', 'has_back_extra', 'back_extra_length', 'back_extra_outward'] as $column) {
            if (! Schema::hasColumn('ctn_reservation_messages', $column)) {
                unset($reservationData[$column]);
            }
        }
    }

    private function supportsReturnCountryColumn(): bool
    {
        return Schema::hasColumn('ctn_reservation_messages', 'return_country');
    }

    private function supportsFavoriteFerryCompanyColumn(): bool
    {
        return Schema::hasColumn('ctn_reservation_messages', 'favorite_ferry_company');
    }

    private function dateFilterForQuery(?string $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        return CarbonImmutable::createFromFormat('!d/m/Y', $date)->format('Y-m-d');
    }
}
