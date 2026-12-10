<x-layouts.app title="Ferry Request Details">
    @php
        $labels = ['Senior', 'Adult', 'Youth', 'Child', 'Baby', 'Newborn'];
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
        $routeOptions = [
            'Tunisia - Gênes',
            'Tunisia - Civitavecchia',
            'Tunisia - Palerme (Sicile)',
            'Tunisia - Marseille',
            'Gênes - Tunisia',
            'Civitavecchia - Tunisia',
            'Palerme (Sicile) - Tunisia',
            'Marseille - Tunisia',
        ];
        $passengerFields = [
            ['last_name', 'Last name', 'text'],
            ['first_name', 'First name', 'text'],
            ['date_of_birth', 'Date of birth', 'date'],
            ['sexe', 'Gender', 'select'],
            ['passport_number', 'Passport number', 'text'],
            ['passport_availability_date', 'Passport availability date', 'date'],
        ];
        $vehicleOptionFields = [
            'vehicle_custom_dimensions' => 'Custom dimensions',
            'has_roof_box' => 'Roof box',
            'has_roof_extra' => 'Extra on roof',
            'roof_extra_outward' => 'Roof extra outward',
            'has_back_extra' => 'Extra on back',
            'back_extra_outward' => 'Back extra outward',
            'has_trailer' => 'Trailer reservation',
            'trailer_outward' => 'Trailer outward',
            'trailer_return' => 'Trailer return',
        ];
        $formatCabins = fn ($cabins) => collect($cabins ?? [])->filter(fn ($count) => (int) $count > 0)->map(fn ($count, $cabin) => ($cabinLabels[$cabin] ?? $cabin) . ' x ' . $count)->implode(', ') ?: '-';
        $brand = $message->vehicle_brand === 'Other' ? $message->vehicle_brand_other : $message->vehicle_brand;
        $model = $message->vehicle_model === 'Other' ? $message->vehicle_model_other : $message->vehicle_model;
        $infoClass = 'rounded-lg border border-primary-100 bg-white p-4 shadow-sm shadow-primary-900/5';
        $statusClasses = [
            'pending' => 'border-amber-200 bg-amber-50 text-amber-800',
            'reserved' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'cancelled' => 'border-red-200 bg-red-50 text-red-800',
        ];
        $formatPassengerDate = function (?string $date): string {
            if (blank($date)) {
                return '-';
            }

            foreach (['d/m/Y', 'Y-m-d'] as $format) {
                try {
                    $parsedDate = \Carbon\CarbonImmutable::createFromFormat('!' . $format, $date);
                } catch (\InvalidArgumentException) {
                    continue;
                }

                if ($parsedDate->format($format) === $date) {
                    return $parsedDate->format('d/m/Y');
                }
            }

            return $date;
        };
    @endphp

    <section class="ui-shell backoffice-surface py-8 lg:py-10">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <span class="ui-badge"><x-icon name="ship" /> Ferry Reservation #{{ $message->id }}</span>
                <h1 class="mt-3 flex flex-wrap items-center gap-3 text-3xl font-bold text-slate-950">
                    {{ $message->customer_name }}
                    <span class="inline-flex rounded-full border px-3 py-1 text-sm font-bold {{ $statusClasses[$message->status] ?? $statusClasses['pending'] }}">
                        {{ $message->statusLabel() }}
                    </span>
                </h1>
                <p class="mt-2 text-sm text-slate-600">Received on {{ $message->created_at->format('d/m/Y \a\t H:i') }}</p>
            </div>
            <a href="{{ route('backoffice.ctn-reservations.index') }}" class="ui-button-secondary">
                <x-icon name="chevron-left" />
                <span>Back to list</span>
            </a>
        </div>

        @if ($isEditing ?? false)
        <section id="edit-reservation" class="ui-card backoffice-card mb-6 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-950">Edit reservation</h2>
                    <p class="mt-1 text-sm text-slate-600">Update all submitted reservation details. Each saved change is added to the history below.</p>
                </div>
                <span class="ui-badge">Editable request</span>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-semibold">Please check the reservation information.</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="backoffice-reservation-edit-form" method="POST" action="{{ route('backoffice.ctn-reservations.update', $message) }}" class="mt-6 space-y-6">
                @csrf
                @method('PATCH')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="edit_customer_name" class="ui-label">Full name</label><input id="edit_customer_name" name="customer_name" value="{{ old('customer_name', $message->customer_name) }}" required class="ui-input"></div>
                    <div><label for="edit_customer_email" class="ui-label">Email</label><input id="edit_customer_email" name="customer_email" type="email" value="{{ old('customer_email', $message->customer_email) }}" required class="ui-input"></div>
                    <div><label for="edit_customer_phone" class="ui-label">Phone</label><input id="edit_customer_phone" name="customer_phone" value="{{ old('customer_phone', $message->customer_phone) }}" required class="ui-input"></div>
                    <div><label for="edit_customer_message" class="ui-label">Message</label><textarea id="edit_customer_message" name="customer_message" rows="3" class="ui-input">{{ old('customer_message', $message->customer_message) }}</textarea></div>
                </div>

                <div class="ui-panel p-4">
                    <h3 class="text-base font-bold text-slate-950">Itinerary</h3>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div><label for="edit_favorite_ferry_company" class="ui-label">Favorite ferry company</label><select id="edit_favorite_ferry_company" name="favorite_ferry_company" required class="ui-input"><option value="CTN" @selected(old('favorite_ferry_company', $message->favorite_ferry_company) === 'CTN')>CTN</option><option value="GNV" @selected(old('favorite_ferry_company', $message->favorite_ferry_company) === 'GNV')>GNV</option></select></div>
                        <div class="sm:col-span-2"><span class="ui-label">Trip type</span><div class="mt-2 flex flex-wrap gap-4"><label class="flex items-center gap-2 text-sm font-semibold"><input type="radio" name="journey_type" value="one_way" @checked(old('journey_type', $message->journey_type) === 'one_way')> One way</label><label class="flex items-center gap-2 text-sm font-semibold"><input type="radio" name="journey_type" value="round_trip" @checked(old('journey_type', $message->journey_type) === 'round_trip')> Round trip</label></div></div>
                        @php
                            $selectedDepartureRoute = old('departure_country', $message->departure_country);
                            $selectedReturnRoute = old('return_country', $message->return_country);
                        @endphp
                        <div>
                            <label for="edit_departure_country" class="ui-label">Departure country / route</label>
                            <select id="edit_departure_country" name="departure_country" required class="ui-input">
                                <option value="">Select</option>
                                @if ($selectedDepartureRoute && ! in_array($selectedDepartureRoute, $routeOptions, true))
                                    <option value="{{ $selectedDepartureRoute }}" selected>{{ $selectedDepartureRoute }}</option>
                                @endif
                                @foreach ($routeOptions as $routeOption)
                                    <option value="{{ $routeOption }}" @selected($selectedDepartureRoute === $routeOption)>{{ $routeOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_return_country" class="ui-label">Return country / route</label>
                            <select id="edit_return_country" name="return_country" class="ui-input">
                                <option value="">Select</option>
                                @if ($selectedReturnRoute && ! in_array($selectedReturnRoute, $routeOptions, true))
                                    <option value="{{ $selectedReturnRoute }}" selected>{{ $selectedReturnRoute }}</option>
                                @endif
                                @foreach ($routeOptions as $routeOption)
                                    <option value="{{ $routeOption }}" @selected($selectedReturnRoute === $routeOption)>{{ $routeOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label for="edit_outward_date" class="ui-label">Outward date</label><input id="edit_outward_date" name="outward_date" type="date" value="{{ old('outward_date', $message->outward_date?->format('Y-m-d')) }}" required class="ui-input"></div>
                        <div><label for="edit_return_date" class="ui-label">Return date</label><input id="edit_return_date" name="return_date" type="date" value="{{ old('return_date', $message->return_date?->format('Y-m-d')) }}" class="ui-input"></div>
                    </div>
                </div>

                <div class="ui-panel p-4">
                    <h3 class="text-base font-bold text-slate-950">Passengers and cabins</h3>
                    <div class="mt-4 grid gap-5 lg:grid-cols-2">
                        @foreach (['outward' => 'Outward', 'return' => 'Return'] as $direction => $directionLabel)
                            <div>
                                <h4 class="text-sm font-bold text-slate-950">{{ $directionLabel }} passengers</h4>
                                <div class="mt-2 space-y-2">
                                    @foreach ($labels as $index => $label)
                                        <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-md border border-slate-200 bg-white px-3 py-2"><span class="text-sm font-semibold text-slate-800">{{ $label }}</span><input name="{{ $direction }}_passengers[]" type="number" min="0" max="99" value="{{ old($direction . '_passengers.' . $index, $message->{$direction . '_passengers'}[$index] ?? 0) }}" class="h-9 w-20 rounded-md border border-slate-300 text-center text-sm font-bold"></div>
                                    @endforeach
                                </div>
                                <h4 class="mt-5 text-sm font-bold text-slate-950">{{ $directionLabel }} cabins</h4>
                                <div class="mt-2 space-y-2">
                                    @foreach ($cabinLabels as $cabin => $label)
                                        <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-md border border-slate-200 bg-white px-3 py-2"><span class="text-sm font-semibold text-slate-800">{{ $label }}</span><input name="{{ $direction }}_cabins[{{ $cabin }}]" type="number" min="0" max="99" value="{{ old($direction . '_cabins.' . $cabin, $message->{$direction . '_cabins'}[$cabin] ?? 0) }}" class="h-9 w-20 rounded-md border border-slate-300 text-center text-sm font-bold"></div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if (! empty($message->passenger_details))
                        <div class="mt-5 space-y-4">
                            <h4 class="text-sm font-bold text-slate-950">Passenger details</h4>
                            @foreach ($message->passenger_details as $direction => $categories)
                                @foreach ($categories as $categoryIndex => $passengers)
                                    @foreach ($passengers as $passengerIndex => $passenger)
                                        @php
                                            $passengerPrefix = "passenger_details[{$direction}][{$categoryIndex}][{$passengerIndex}]";
                                        @endphp
                                        <div class="rounded-md border border-slate-200 bg-white p-4">
                                            <p class="text-sm font-bold text-slate-950">{{ ucfirst(str_replace('_', ' ', $direction)) }} - {{ $labels[$categoryIndex] ?? 'Passenger' }} #{{ $passengerIndex + 1 }}</p>
                                            <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                                @foreach ($passengerFields as $fieldDefinition)
                                                    @php
                                                        $field = $fieldDefinition[0];
                                                        $label = $fieldDefinition[1];
                                                        $type = $fieldDefinition[2];
                                                    @endphp
                                                    <div>
                                                        <label class="ui-label">{{ $label }}</label>
                                                        @if ($type === 'select')
                                                            <select name="{{ $passengerPrefix }}[{{ $field }}]" required class="ui-input">
                                                                <option value="male" @selected(old($passengerPrefix . '[' . $field . ']', $passenger[$field] ?? '') === 'male')>Male</option>
                                                                <option value="female" @selected(old($passengerPrefix . '[' . $field . ']', $passenger[$field] ?? '') === 'female')>Female</option>
                                                            </select>
                                                        @else
                                                            <input name="{{ $passengerPrefix }}[{{ $field }}]" type="{{ $type }}" value="{{ old($passengerPrefix . '[' . $field . ']', $passenger[$field] ?? '') }}" required class="ui-input">
                                                        @endif
                                                    </div>
                                                @endforeach
                                                @if ($direction === 'outward' && isset($passenger['will_return']))
                                                    <div><label class="ui-label">Will return?</label><select name="{{ $passengerPrefix }}[will_return]" class="ui-input"><option value="yes" @selected(old($passengerPrefix . '[will_return]', $passenger['will_return']) === 'yes')>Yes</option><option value="no" @selected(old($passengerPrefix . '[will_return]', $passenger['will_return']) === 'no')>No</option></select></div>
                                                @endif
                                            </div>
                                            @if ($direction === 'outward' && ! empty($passenger['return_replacement']))
                                                @php
                                                    $replacementPrefix = $passengerPrefix . '[return_replacement]';
                                                @endphp
                                                <p class="mt-4 text-sm font-bold text-primary-700">Different return passenger</p>
                                                <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                                    @foreach ($passengerFields as $fieldDefinition)
                                                        @php
                                                            $field = $fieldDefinition[0];
                                                            $label = $fieldDefinition[1];
                                                            $type = $fieldDefinition[2];
                                                        @endphp
                                                        <div>
                                                            <label class="ui-label">{{ $label }}</label>
                                                            @if ($type === 'select')
                                                                <select name="{{ $replacementPrefix }}[{{ $field }}]" required class="ui-input">
                                                                    <option value="male" @selected(old($replacementPrefix . '[' . $field . ']', $passenger['return_replacement'][$field] ?? '') === 'male')>Male</option>
                                                                    <option value="female" @selected(old($replacementPrefix . '[' . $field . ']', $passenger['return_replacement'][$field] ?? '') === 'female')>Female</option>
                                                                </select>
                                                            @else
                                                                <input name="{{ $replacementPrefix }}[{{ $field }}]" type="{{ $type }}" value="{{ old($replacementPrefix . '[' . $field . ']', $passenger['return_replacement'][$field] ?? '') }}" required class="ui-input">
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="ui-panel p-4">
                    <h3 class="text-base font-bold text-slate-950">Vehicle and trailer</h3>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div><label for="edit_vehicle_brand" class="ui-label">Brand</label><select id="edit_vehicle_brand" name="vehicle_brand" data-selected-value="{{ old('vehicle_brand', $message->vehicle_brand) }}" required class="ui-input"><option value="{{ old('vehicle_brand', $message->vehicle_brand) }}">{{ old('vehicle_brand', $message->vehicle_brand) }}</option></select></div>
                        <div><label for="edit_vehicle_brand_other" class="ui-label">Other brand</label><input id="edit_vehicle_brand_other" name="vehicle_brand_other" value="{{ old('vehicle_brand_other', $message->vehicle_brand_other) }}" class="ui-input"></div>
                        <div><label for="edit_vehicle_model" class="ui-label">Model</label><select id="edit_vehicle_model" name="vehicle_model" data-selected-value="{{ old('vehicle_model', $message->vehicle_model) }}" required disabled class="ui-input"><option value="{{ old('vehicle_model', $message->vehicle_model) }}">{{ old('vehicle_model', $message->vehicle_model) }}</option></select></div>
                        <div><label for="edit_vehicle_model_other" class="ui-label">Other model</label><input id="edit_vehicle_model_other" name="vehicle_model_other" value="{{ old('vehicle_model_other', $message->vehicle_model_other) }}" class="ui-input"></div>
                        <div><label for="edit_vehicle_year" class="ui-label">Model year</label><select id="edit_vehicle_year" name="vehicle_year" data-selected-year="{{ old('vehicle_year', $message->vehicle_year) }}" disabled class="ui-input"><option value="">Select year</option></select></div>
                        <div><label for="edit_vehicle_license_number" class="ui-label">License plate</label><input id="edit_vehicle_license_number" name="vehicle_license_number" value="{{ old('vehicle_license_number', $message->vehicle_license_number) }}" required class="ui-input"></div>
                        <div><label for="edit_vehicle_owner" class="ui-label">Owner</label><input id="edit_vehicle_owner" name="vehicle_owner" value="{{ old('vehicle_owner', $message->vehicle_owner) }}" required class="ui-input"></div>
                        <div><label for="edit_vehicle_length" class="ui-label">Length</label><input id="edit_vehicle_length" name="vehicle_length" type="number" step="0.01" min="0" value="{{ old('vehicle_length', $message->vehicle_length) }}" class="ui-input"></div>
                        <div><label for="edit_vehicle_height" class="ui-label">Height</label><input id="edit_vehicle_height" name="vehicle_height" type="number" step="0.01" min="0" value="{{ old('vehicle_height', $message->vehicle_height) }}" class="ui-input"></div>
                        <div><label for="edit_vehicle_width" class="ui-label">Width</label><input id="edit_vehicle_width" name="vehicle_width" type="number" step="0.01" min="0" value="{{ old('vehicle_width', $message->vehicle_width) }}" class="ui-input"></div>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($vehicleOptionFields as $field => $label)
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-800"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $message->{$field})) class="h-4 w-4 rounded border-slate-300 text-primary">{{ $label }}</label>
                        @endforeach
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div><label for="edit_roof_extra_height" class="ui-label">Extra roof height</label><select id="edit_roof_extra_height" name="roof_extra_height" class="ui-input"><option value="0.50" @selected(old('roof_extra_height', $message->roof_extra_height) === '0.50')>Up to 0.50 m</option><option value="1.00" @selected(old('roof_extra_height', $message->roof_extra_height) === '1.00')>Up to 1.00 m</option></select></div>
                        <div><label for="edit_back_extra_length" class="ui-label">Extra back length</label><select id="edit_back_extra_length" name="back_extra_length" class="ui-input"><option value="0.50" @selected(old('back_extra_length', $message->back_extra_length) === '0.50')>Up to 0.50 m</option><option value="1.00" @selected(old('back_extra_length', $message->back_extra_length) === '1.00')>Up to 1.00 m</option></select></div>
                        <div><label for="edit_trailer_type" class="ui-label">Trailer type</label><select id="edit_trailer_type" name="trailer_type" class="ui-input"><option value="Trailer" @selected(old('trailer_type', $message->trailer_type) === 'Trailer')>Trailer</option><option value="Boat trailer" @selected(old('trailer_type', $message->trailer_type) === 'Boat trailer')>Boat trailer</option><option value="Caravan" @selected(old('trailer_type', $message->trailer_type) === 'Caravan')>Caravan</option></select></div>
                        <div><label for="edit_trailer_length" class="ui-label">Trailer length</label><input id="edit_trailer_length" name="trailer_length" type="number" step="0.01" min="0" value="{{ old('trailer_length', $message->trailer_length) }}" class="ui-input"></div>
                        <div><label for="edit_trailer_height" class="ui-label">Trailer height</label><input id="edit_trailer_height" name="trailer_height" type="number" step="0.01" min="0" value="{{ old('trailer_height', $message->trailer_height) }}" class="ui-input"></div>
                        <div><label for="edit_trailer_width" class="ui-label">Trailer width</label><input id="edit_trailer_width" name="trailer_width" type="number" step="0.01" min="0" value="{{ old('trailer_width', $message->trailer_width) }}" class="ui-input"></div>
                        <div><label for="edit_trailer_license_number" class="ui-label">Trailer license plate</label><input id="edit_trailer_license_number" name="trailer_license_number" value="{{ old('trailer_license_number', $message->trailer_license_number) }}" class="ui-input"></div>
                        <div><label for="edit_trailer_owner" class="ui-label">Trailer owner</label><input id="edit_trailer_owner" name="trailer_owner" value="{{ old('trailer_owner', $message->trailer_owner) }}" class="ui-input"></div>
                    </div>
                </div>

                <input type="hidden" name="height_acceptance" value="1">
                <button type="submit" class="ui-button-primary w-full sm:w-auto"><x-icon name="save" /><span>Save reservation changes</span></button>
            </form>
        </section>
        @endif

        @if (! ($isEditing ?? false))
        <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
            <div class="space-y-6">
                <section class="ui-card backoffice-card p-5">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-slate-950">Request status</h2>
                            <p class="mt-1 text-sm text-slate-600">Every status change is recorded with a dated note.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($statuses as $value => $label)
                                <button
                                    type="button"
                                    class="{{ $message->status === $value ? 'ui-button-primary' : 'ui-button-secondary' }}"
                                    data-status-button
                                    data-status-value="{{ $value }}"
                                    data-status-label="{{ $label }}"
                                >
                                    @if ($value === 'reserved')
                                        <x-icon name="check" />
                                    @elseif ($value === 'cancelled')
                                        <x-icon name="x" />
                                    @else
                                        <x-icon name="calendar" />
                                    @endif
                                    {{ $label }}
                                </button>
                            @endforeach
                            <a href="{{ route('backoffice.ctn-reservations.edit', $message) }}#edit-reservation" class="ui-button-secondary">
                                <x-icon name="pencil" />
                                <span>Edit</span>
                            </a>
                        </div>
                    </div>
                    @if ($errors->any())
                        <p class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
                            Please select a status and add a note before saving.
                        </p>
                    @endif
                </section>

                <section class="ui-card backoffice-card p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-950">Client</h2>
                            <p class="mt-1 text-sm text-slate-600">Contact details and initial message.</p>
                        </div>
                    </div>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Email</dt><dd class="mt-1 font-semibold text-primary"><a href="mailto:{{ $message->customer_email }}">{{ $message->customer_email }}</a></dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Phone</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->customer_phone }}</dd></div>
                        <div class="{{ $infoClass }} sm:col-span-2"><dt class="text-xs font-bold uppercase text-slate-500">Message</dt><dd class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-800">{{ $message->customer_message ?: 'No message.' }}</dd></div>
                    </dl>
                </section>

                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Trip</h2>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Favorite ferry company</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->favorite_ferry_company ?: '-' }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Type</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->journey_type === 'round_trip' ? 'Round trip' : 'One way' }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Departure</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->departure_country }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Return country</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->displayReturnCountry() ?: '-' }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Outward date</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->outward_date->format('d/m/Y') }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Return date</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->return_date?->format('d/m/Y') ?: '-' }}</dd></div>
                    </dl>
                </section>

                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Passengers</h2>
                    <div class="mt-5 overflow-hidden rounded-lg border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Category</th>
                                    <th class="px-4 py-3">Outward</th>
                                    <th class="px-4 py-3">Return</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($labels as $index => $label)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $label }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $message->outward_passengers[$index] ?? 0 }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $message->return_passengers[$index] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Cabin types</h2>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Outward</dt><dd class="mt-1 text-sm font-semibold text-slate-950">{{ $formatCabins($message->outward_cabins) }}</dd></div>
                        <div class="{{ $infoClass }}"><dt class="text-xs font-bold uppercase text-slate-500">Return</dt><dd class="mt-1 text-sm font-semibold text-slate-950">{{ $formatCabins($message->return_cabins) }}</dd></div>
                    </dl>
                </section>

                @if (! empty($message->passenger_details))
                    <section class="ui-card backoffice-card p-5">
                        <h2 class="text-xl font-bold text-slate-950">Passenger details</h2>
                        <div class="mt-5 space-y-4">
                            @foreach ($message->passenger_details as $direction => $categories)
                                @foreach ($categories as $categoryIndex => $passengers)
                                    @foreach ($passengers as $passengerIndex => $passenger)
                                        @php
                                            $passengerCopyLine = collect([
                                                $passenger['last_name'] ?? null,
                                                $passenger['first_name'] ?? null,
                                                $formatPassengerDate($passenger['date_of_birth'] ?? null),
                                                $passenger['passport_number'] ?? null,
                                            ])->filter(fn ($value) => filled($value) && $value !== '-')->implode("\t");
                                        @endphp
                                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                            <div class="flex items-center gap-3">
                                                <button
                                                    type="button"
                                                    class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-primary-200 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-200"
                                                    data-copy-passenger="{{ $passengerCopyLine ?? '' }}"
                                                    aria-label="Copy passenger information"
                                                    title="Copy passenger information"
                                                >
                                                    <x-icon name="copy" />
                                                </button>
                                                <h3 class="text-sm font-bold text-slate-950">
                                                    {{ $direction === 'return_extra' ? 'Return only' : ucfirst($direction) }}
                                                    - {{ $labels[$categoryIndex] ?? 'Passenger' }} #{{ $passengerIndex + 1 }}
                                                </h3>
                                            </div>
                                            <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">Last name</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['last_name'] ?? '-' }}</dd></div>
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">First name</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['first_name'] ?? '-' }}</dd></div>
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">Date of birth</dt><dd class="text-sm font-semibold text-slate-950">{{ $formatPassengerDate($passenger['date_of_birth'] ?? null) }}</dd></div>
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">Gender</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['sexe'] ?? '-' }}</dd></div>
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">Passport</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['passport_number'] ?? '-' }}</dd></div>
                                                <div><dt class="text-xs font-bold uppercase text-slate-500">Passport availability date</dt><dd class="text-sm font-semibold text-slate-950">{{ $formatPassengerDate($passenger['passport_availability_date'] ?? null) }}</dd></div>
                                                @if (isset($passenger['will_return']))
                                                    <div><dt class="text-xs font-bold uppercase text-slate-500">Return</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['will_return'] === 'no' ? 'Different passenger' : 'Same passenger' }}</dd></div>
                                                @endif
                                            </dl>

                                            @if (! empty($passenger['return_replacement']))
                                                @php
                                                    $returnPassengerCopyLine = collect([
                                                        $passenger['return_replacement']['last_name'] ?? null,
                                                        $passenger['return_replacement']['first_name'] ?? null,
                                                        $formatPassengerDate($passenger['return_replacement']['date_of_birth'] ?? null),
                                                        $passenger['return_replacement']['passport_number'] ?? null,
                                                    ])->filter(fn ($value) => filled($value) && $value !== '-')->implode("\t");
                                                @endphp
                                                <div class="mt-4 rounded-lg border border-primary-100 bg-white p-4">
                                                    <div class="flex items-center gap-3">
                                                        <button
                                                            type="button"
                                                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-primary-200 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-200"
                                                            data-copy-passenger="{{ $returnPassengerCopyLine ?? '' }}"
                                                            aria-label="Copy passenger information"
                                                            title="Copy passenger information"
                                                        >
                                                            <x-icon name="copy" />
                                                        </button>
                                                        <h4 class="text-sm font-bold text-slate-950">Different return passenger</h4>
                                                    </div>
                                                    <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">Last name</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['return_replacement']['last_name'] ?? '-' }}</dd></div>
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">First name</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['return_replacement']['first_name'] ?? '-' }}</dd></div>
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">Date of birth</dt><dd class="text-sm font-semibold text-slate-950">{{ $formatPassengerDate($passenger['return_replacement']['date_of_birth'] ?? null) }}</dd></div>
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">Gender</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['return_replacement']['sexe'] ?? '-' }}</dd></div>
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">Passport</dt><dd class="text-sm font-semibold text-slate-950">{{ $passenger['return_replacement']['passport_number'] ?? '-' }}</dd></div>
                                                        <div><dt class="text-xs font-bold uppercase text-slate-500">Passport availability date</dt><dd class="text-sm font-semibold text-slate-950">{{ $formatPassengerDate($passenger['return_replacement']['passport_availability_date'] ?? null) }}</dd></div>
                                                    </dl>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endforeach
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Follow-up notes</h2>
                    @if ($message->statusNotes->isEmpty())
                        <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">No notes have been added for this reservation yet.</p>
                    @else
                        <div class="mt-5 space-y-4">
                            @foreach ($message->statusNotes->sortByDesc('created_at') as $note)
                                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <p class="text-sm font-bold text-slate-950">
                                            @if ($note->from_status === $note->to_status)
                                                Reservation details updated
                                            @else
                                                {{ $statuses[$note->from_status] ?? 'New' }} -> {{ $statuses[$note->to_status] ?? $note->to_status }}
                                            @endif
                                        </p>
                                        <p class="text-xs font-semibold uppercase text-slate-500">
                                            {{ $note->created_at->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                    <p class="mt-2 text-sm font-semibold text-primary-700">{{ $note->user?->name ?? 'Deleted user' }}</p>
                                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $note->note }}</p>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Vehicle</h2>
                    <dl class="mt-5 space-y-4">
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Brand / Model</dt><dd class="mt-1 font-semibold text-slate-950">{{ $brand }} {{ $model }}{{ $message->vehicle_year ? ' (' . $message->vehicle_year . ')' : '' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">License plate</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->vehicle_license_number }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Owner</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->vehicle_owner }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Dimensions</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->vehicle_custom_dimensions ? "{$message->vehicle_length} x {$message->vehicle_height} x {$message->vehicle_width}" : 'Standard dimensions' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Roof box</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->has_roof_box ? 'Yes' : 'No' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Extra height</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->has_roof_extra ? $message->roof_extra_height : '-' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Extra roof trip</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->has_roof_extra && $message->roof_extra_outward ? 'Outward' : '-' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Extra length</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->has_back_extra ? $message->back_extra_length : '-' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Extra back trip</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->has_back_extra && $message->back_extra_outward ? 'Outward' : '-' }}</dd></div>
                    </dl>
                </section>

                <section class="ui-card backoffice-card p-5">
                    <h2 class="text-xl font-bold text-slate-950">Trailer</h2>
                    @if ($message->has_trailer)
                        <dl class="mt-5 space-y-4">
                            <div><dt class="text-xs font-bold uppercase text-slate-500">Type</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->trailer_type }}</dd></div>
                            <div><dt class="text-xs font-bold uppercase text-slate-500">Trip</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->trailer_outward ? 'Outward' : '' }} {{ $message->trailer_return ? 'Return' : '' }}</dd></div>
                            <div><dt class="text-xs font-bold uppercase text-slate-500">Dimensions</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->trailer_length }} x {{ $message->trailer_height }} x {{ $message->trailer_width }}</dd></div>
                            <div><dt class="text-xs font-bold uppercase text-slate-500">License plate</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->trailer_license_number ?: '-' }}</dd></div>
                            <div><dt class="text-xs font-bold uppercase text-slate-500">Owner</dt><dd class="mt-1 font-semibold text-slate-950">{{ $message->trailer_owner ?: '-' }}</dd></div>
                        </dl>
                    @else
                        <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">No trailer reservation.</p>
                    @endif
                </section>
            </aside>
        </div>
        @endif

        <dialog class="ui-modal w-[min(92vw,34rem)] rounded-lg border border-slate-200 bg-white p-0 shadow-xl" data-status-modal @if ($errors->has('status') || $errors->has('note')) open @endif>
            <form method="POST" action="{{ route('backoffice.ctn-reservations.update-status', $message) }}" class="p-5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ old('status', $message->status) }}" data-status-input>

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Add a status note</h2>
                        <p class="mt-1 text-sm text-slate-600">New status: <span class="font-bold text-slate-950" data-status-modal-label>{{ $statuses[old('status', $message->status)] ?? $message->statusLabel() }}</span></p>
                    </div>
                    <button type="button" class="ui-button-secondary min-h-9 px-3" data-status-modal-close>
                        <x-icon name="x" />
                        <span>Close</span>
                    </button>
                </div>

                <label for="note" class="ui-label mt-5">Note</label>
                <textarea id="note" name="note" rows="5" required class="ui-input resize-y">{{ old('note') }}</textarea>
                @error('note')
                    <p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>
                @enderror

                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="ui-button-secondary" data-status-modal-close>
                        <x-icon name="x" />
                        <span>Cancel</span>
                    </button>
                    <button type="submit" class="ui-button-primary">
                        <x-icon name="save" />
                        <span>Save changes</span>
                    </button>
                </div>
            </form>
        </dialog>
    </section>
</x-layouts.app>
