<?php

namespace App\Filament\Resources\Properties\Schemas;

use App\Models\DlsLocation;
use App\Models\Property;
use App\Models\PropertyType;
use App\Support\DlsCoordinates;
use App\Support\ImageUpload;
use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class PropertyForm
{
    /**
     * Form state keys that make up the DLS cascade, in the column order of
     * tablecodingvillages.xlsx: governorate → district → village → basin →
     * neighborhood. Never persisted as-is (plot number is the only manual
     * entry and has no dls_ key).
     */
    private const DLS_FIELDS = [
        'dls_governorate',
        'dls_district',
        'dls_village',
        'dls_basin',
        'dls_neighborhood',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.form.basic_information'))
                    ->schema([
                        TextInput::make('title')
                            ->label(__('admin.form.title'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        TextInput::make('title_en')
                            ->label(__('admin.form.title_en'))
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label(__('admin.form.description'))
                            ->required()
                            ->rows(6)
                            ->columnSpanFull(),

                        Textarea::make('description_en')
                            ->label(__('admin.form.description_en'))
                            ->rows(6)
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('price')
                                    ->label(__('admin.form.price'))
                                    ->required()
                                    ->numeric()
                                    ->prefix('JOD')
                                    ->minValue(0)
                                    // decimal(12,2) holds 10 integer digits.
                                    ->maxValue(9999999999.99),

                                TextInput::make('size')
                                    ->label(__('admin.form.area'))
                                    ->required()
                                    ->numeric()
                                    ->minValue(1)
                                    // unsignedInteger ceiling.
                                    ->maxValue(4294967295),

                                Select::make('property_type_id')
                                    ->label(__('admin.form.type'))
                                    ->options(fn () => PropertyType::query()->pluck('name_ar', 'id'))
                                    ->required()
                                    ->searchable()
                                    ->native(false),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.form.location_dls'))
                    ->description(__('admin.form.location_dls_description'))
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('dls_governorate')
                                    ->label(__('admin.form.dls_governorate'))
                                    ->options(fn (): array => self::governorateOptions())
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set, $old) => self::clearBelow($set, $old, [
                                        'dls_district', 'dls_village', 'dls_basin', 'dls_neighborhood',
                                    ]))
                                    ->required(fn (?Property $record) => $record === null)
                                    ->default(fn (?Property $record) => self::prefillDls($record)['dls_governorate'] ?? null),

                                Select::make('dls_district')
                                    ->label(__('admin.form.cadastral_district'))
                                    ->options(fn (Get $get): array => self::districtOptions($get('dls_governorate')))
                                    ->native(false)
                                    ->searchable()
                                    ->live()
                                    ->disabled(fn (Get $get): bool => blank($get('dls_governorate')))
                                    ->afterStateUpdated(fn (Set $set, $old) => self::clearBelow($set, $old, [
                                        'dls_village', 'dls_basin', 'dls_neighborhood',
                                    ]))
                                    ->required(fn (?Property $record) => $record === null)
                                    ->default(fn (?Property $record) => self::prefillDls($record)['dls_district'] ?? null),

                                Select::make('dls_village')
                                    ->label(__('admin.form.dls_village'))
                                    ->options(fn (Get $get): array => self::villageOptions($get('dls_governorate'), $get('dls_district')))
                                    ->native(false)
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set, $old) => self::clearBelow($set, $old, [
                                        'dls_basin', 'dls_neighborhood',
                                    ]))
                                    ->disabled(fn (Get $get): bool => blank($get('dls_governorate')) || blank($get('dls_district')))
                                    ->required(fn (?Property $record) => $record === null)
                                    ->default(fn (?Property $record) => self::prefillDls($record)['dls_village'] ?? null),

                                Select::make('dls_basin')
                                    ->label(__('admin.form.dls_basin'))
                                    ->options(fn (Get $get): array => self::basinOptions($get('dls_governorate'), $get('dls_district'), $get('dls_village')))
                                    ->native(false)
                                    ->searchable()
                                    ->live()
                                    ->disabled(fn (Get $get): bool => blank($get('dls_governorate')) || blank($get('dls_district')) || blank($get('dls_village')))
                                    ->afterStateUpdated(fn (Set $set, $old) => self::clearBelow($set, $old, [
                                        'dls_neighborhood',
                                    ]))
                                    ->required(fn (?Property $record) => $record === null)
                                    ->default(fn (?Property $record) => self::prefillDls($record)['dls_basin'] ?? null),

                                Select::make('dls_neighborhood')
                                    ->label(__('admin.form.neighborhood'))
                                    ->options(fn (Get $get): array => self::neighborhoodOptions(
                                        $get('dls_governorate'), $get('dls_district'), $get('dls_village'), $get('dls_basin'),
                                    ))
                                    ->native(false)
                                    ->searchable()
                                    ->disabled(fn (Get $get): bool => blank($get('dls_basin')))
                                    ->required(fn (?Property $record) => $record === null)
                                    ->helperText(__('admin.form.helper_neighborhood'))
                                    ->default(fn (?Property $record) => self::prefillDls($record)['dls_neighborhood'] ?? null),

                                TextInput::make('plot_number')
                                    ->label(__('admin.form.plot_number'))
                                    ->helperText(__('admin.form.helper_plot_number')),

                                TextInput::make('latitude')
                                    ->label(__('admin.form.latitude'))
                                    ->numeric()
                                    ->minValue(-90)
                                    ->maxValue(90)
                                    ->helperText(__('admin.form.helper_coordinates')),

                                TextInput::make('longitude')
                                    ->label(__('admin.form.longitude'))
                                    ->numeric()
                                    ->minValue(-180)
                                    ->maxValue(180)
                                    ->helperText(__('admin.form.helper_coordinates')),
                            ])
                            ->columnSpanFull(),

                        Actions::make([
                            Action::make('fetchDlsCoordinates')
                                ->label(__('admin.form.fetch_dls_coordinates'))
                                ->action(function (Get $get, Set $set): void {
                                    $villageCode = $get('dls_village');
                                    $basinKey = $get('dls_basin');
                                    $neighborhoodKey = $get('dls_neighborhood');
                                    $plotNumber = $get('plot_number');

                                    if (blank($villageCode) || blank($basinKey) || blank($plotNumber)) {
                                        Notification::make()
                                            ->warning()
                                            ->title(__('admin.form.fetch_dls_incomplete'))
                                            ->send();

                                        return;
                                    }

                                    $basinNumber = (int) (explode('|', (string) $basinKey, 2)[0] ?? '');
                                    $neighborhoodNumber = blank($neighborhoodKey)
                                        ? null
                                        : (int) (explode('|', (string) $neighborhoodKey, 2)[0] ?? '');

                                    $where = DlsCoordinates::whereClause(
                                        (int) $villageCode,
                                        $basinNumber,
                                        $neighborhoodNumber,
                                        (string) $plotNumber,
                                    );

                                    if ($where === null) {
                                        Notification::make()
                                            ->warning()
                                            ->title(__('admin.form.fetch_dls_bad_plot'))
                                            ->send();

                                        return;
                                    }

                                    $centroid = DlsCoordinates::queryCentroid($where);

                                    if ($centroid === null) {
                                        Notification::make()
                                            ->warning()
                                            ->title(DlsCoordinates::isConfigured()
                                                ? __('admin.form.fetch_dls_no_match')
                                                : __('admin.form.fetch_dls_unconfigured'))
                                            ->send();

                                        return;
                                    }

                                    $set('latitude', round($centroid[1], 7));
                                    $set('longitude', round($centroid[0], 7));

                                    Notification::make()
                                        ->success()
                                        ->title(__('admin.form.fetch_dls_success'))
                                        ->send();
                                }),
                        ])
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.form.media_visibility'))
                    ->schema([
                        FileUpload::make('image')
                            ->label(__('admin.form.cover_photo'))
                            ->acceptedFileTypes(array_keys(ImageUpload::ALLOWED_MIMES))
                            ->maxFiles(1)
                            ->maxSize(8192)
                            ->disk('public')
                            ->directory('properties')
                            ->imageEditor()
                            ->getUploadedFileNameForStorageUsing(
                                fn (BaseFileUpload $component, TemporaryUploadedFile $file): string => ImageUpload::storageName($file),
                            )
                            ->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
                                $path = $component->saveUploadedFile($file);

                                return ImageUpload::watermarkStored($path, $component->getDiskName());
                            })
                            ->helperText(__('admin.form.helper_cover'))
                            ->columnSpanFull(),

                        FileUpload::make('images')
                            ->label(__('admin.form.photos'))
                            ->acceptedFileTypes(array_keys(ImageUpload::ALLOWED_MIMES))
                            ->multiple()
                            ->maxFiles(15)
                            ->maxSize(8192)
                            ->disk('public')
                            ->directory('properties')
                            ->imageEditor()
                            ->getUploadedFileNameForStorageUsing(
                                fn (BaseFileUpload $component, TemporaryUploadedFile $file): string => ImageUpload::storageName($file),
                            )
                            ->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
                                $path = $component->saveUploadedFile($file);

                                return ImageUpload::watermarkStored($path, $component->getDiskName());
                            })
                            ->reorderable()
                            ->columnSpanFull(),

                        Toggle::make('is_published')
                            ->label(__('admin.form.published'))
                            ->default(true)
                            ->helperText(__('admin.form.helper_unpublished')),

                        Toggle::make('is_featured')
                            ->label(__('admin.form.featured'))
                            ->helperText(__('admin.form.helper_featured')),
                    ]),
            ]);
    }

    /** @return array<string, string> */
    public static function governorateOptions(): array
    {
        return DlsLocation::query()
            ->distinct()
            ->orderBy('dls_governorate')
            ->pluck('dls_governorate', 'dls_governorate')
            ->all();
    }

    /** @return array<string, string> */
    public static function districtOptions(?string $governorate): array
    {
        if (blank($governorate)) {
            return [];
        }

        return DlsLocation::query()
            ->where('dls_governorate', $governorate)
            ->distinct()
            ->orderBy('district')
            ->pluck('district', 'district')
            ->all();
    }

    /**
     * Village names repeat inside a district (26 cases in the source file),
     * so the option key is the village code — unique per district — with the
     * code shown in the label to keep same-named options apart.
     *
     * @return array<int, string> village_code => label
     */
    public static function villageOptions(?string $governorate, ?string $district): array
    {
        if (blank($governorate) || blank($district)) {
            return [];
        }

        return DlsLocation::query()
            ->where('dls_governorate', $governorate)
            ->where('district', $district)
            ->distinct()
            ->orderBy('village')
            ->get(['village', 'village_code'])
            ->mapWithKeys(fn (DlsLocation $row): array => [
                (int) $row->village_code => $row->village.' ('.$row->village_code.')',
            ])
            ->all();
    }

    /**
     * Basin names repeat inside a village (36 cases) and one number is
     * shared by two names, so the option key is "number|name".
     *
     * @return array<string, string> "number|name" => label
     */
    public static function basinOptions(?string $governorate, ?string $district, mixed $villageCode): array
    {
        if (blank($governorate) || blank($district) || blank($villageCode)) {
            return [];
        }

        return DlsLocation::query()
            ->where('dls_governorate', $governorate)
            ->where('district', $district)
            ->where('village_code', (int) $villageCode)
            ->distinct()
            ->orderBy('basin_number')
            ->get(['basin', 'basin_number'])
            ->mapWithKeys(fn (DlsLocation $row): array => [
                $row->basin_number.'|'.$row->basin => $row->basin.' ('.$row->basin_number.')',
            ])
            ->all();
    }

    /**
     * Neighborhood names repeat inside a basin (26 cases in the source
     * file), so the option key is "number|name", like the basin options.
     *
     * @return array<string, string> "number|name" => label
     */
    public static function neighborhoodOptions(
        ?string $governorate,
        ?string $district,
        mixed $villageCode,
        mixed $basinKey,
    ): array {
        if (blank($governorate) || blank($district) || blank($villageCode) || blank($basinKey)) {
            return [];
        }

        [$basinNumber, $basinName] = explode('|', (string) $basinKey, 2) + [1 => ''];

        return DlsLocation::query()
            ->where('dls_governorate', $governorate)
            ->where('district', $district)
            ->where('village_code', (int) $villageCode)
            ->where('basin_number', (int) $basinNumber)
            ->where('basin', $basinName)
            ->distinct()
            ->orderBy('neighborhood_number')
            ->get(['neighborhood', 'neighborhood_number'])
            ->mapWithKeys(fn (DlsLocation $row): array => [
                $row->neighborhood_number.'|'.$row->neighborhood => $row->neighborhood.' ('.$row->neighborhood_number.')',
            ])
            ->all();
    }

    /**
     * Turns the DLS cascade (gov → district → village → basin →
     * neighborhood) into the stored columns. Shared by Create and
     * Edit — called after validation, so required fields have already
     * passed; a half-finished or unmatched combination still fails loudly.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function resolveDls(array $data): array
    {
        $cascade = array_intersect_key($data, array_flip(self::DLS_FIELDS));
        $cascade = array_filter($cascade, fn ($value): bool => ! blank($value));

        if ($cascade === []) {
            // Create: required() already rejected an empty cascade. Edit of a
            // pre-DLS row: keep the stored location untouched.
            return array_diff_key($data, array_flip(self::DLS_FIELDS));
        }

        if (count($cascade) < count(self::DLS_FIELDS)) {
            throw ValidationException::withMessages([
                'dls_governorate' => __('admin.form.error_incomplete_cascade'),
            ]);
        }

        [$basinNumber, $basinName] = explode('|', (string) $data['dls_basin'], 2) + [1 => ''];
        [$neighborhoodNumber, $neighborhoodName] = explode('|', (string) $data['dls_neighborhood'], 2) + [1 => ''];

        $row = DlsLocation::query()
            ->where('dls_governorate', $data['dls_governorate'])
            ->where('district', $data['dls_district'])
            ->where('village_code', (int) $data['dls_village'])
            ->where('basin_number', (int) $basinNumber)
            ->where('basin', $basinName)
            ->where('neighborhood_number', (int) $neighborhoodNumber)
            ->where('neighborhood', $neighborhoodName)
            ->orderBy('id')
            ->first();

        if ($row === null) {
            throw ValidationException::withMessages([
                'dls_neighborhood' => __('admin.form.error_no_dls_match'),
            ]);
        }

        unset($data['dls_governorate'], $data['dls_district'], $data['dls_village'],
            $data['dls_basin'], $data['dls_neighborhood']);

        $data['governorate_id'] = $row->governorate_id;
        $data['dls_district'] = $row->district;
        $data['village'] = $row->village;
        $data['village_code'] = $row->village_code;
        $data['basin'] = $row->basin;
        $data['basin_number'] = $row->basin_number;
        $data['neighborhood'] = $row->neighborhood;
        $data['neighborhood_number'] = $row->neighborhood_number;
        // DLS location model: cards show governorate — village, no site directorate.
        $data['directorate_id'] = null;

        return $data;
    }

    /**
     * Reconstructs the cascade for the edit form from the stored columns.
     * Returns nothing for pre-DLS rows (missing codes) or a governorate
     * outside the config map, which then pass through resolveDls untouched.
     * Public so the resolve → save → reopen round trip is testable.
     *
     * @return array<string, mixed>
     */
    public static function prefillDls(?Property $record): array
    {
        if ($record === null
            || $record->dls_district === null
            || $record->village_code === null
            || $record->basin_number === null
            || $record->basin === null
            || $record->neighborhood === null
            || $record->neighborhood_number === null
        ) {
            return [];
        }

        $dlsGovernorate = array_search(
            $record->governorate?->name_ar,
            config('dls.governorate_map', []),
            true,
        );

        if ($dlsGovernorate === false) {
            return [];
        }

        return [
            'dls_governorate' => $dlsGovernorate,
            'dls_district' => $record->dls_district,
            'dls_village' => $record->village_code,
            'dls_basin' => $record->basin_number.'|'.$record->basin,
            'dls_neighborhood' => $record->neighborhood_number.'|'.$record->neighborhood,
        ];
    }

    /**
     * A parent changed: blank every child so a stale pick can never be
     * submitted against new parent values.
     *
     * Filament also fires `afterStateUpdated` while it applies defaults on the
     * first hydration of an edit form, where `old` is still null. That is not a
     * user change, so it must not wipe the children prefilled from the stored
     * cascade — only a genuine re-pick (a non-null previous value) clears below.
     *
     * @param  array<int, string>  $fields
     */
    private static function clearBelow(Set $set, mixed $old, array $fields): void
    {
        if (blank($old)) {
            return;
        }

        foreach ($fields as $field) {
            $set($field, null);
        }
    }
}
