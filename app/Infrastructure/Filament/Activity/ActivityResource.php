<?php

declare(strict_types=1);

namespace App\Infrastructure\Filament\Activity;

use App\Domain\Account\ActivityType;
use App\Infrastructure\Persistence\Eloquent\ActivityRecord;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource as FilamentResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The activity log in the admin panel (the 2015 `et-admin/` log, `tb_atividade`), newest first: when,
 * who and what, filtered by person, type and date, and exported as a PDF.
 *
 * The panel only reads it: the use cases write each entry as the action happens. The actions of closed
 * accounts stay listed, under the name closing keeps.
 *
 * @extends FilamentResource<ActivityRecord>
 */
final class ActivityResource extends FilamentResource
{
    protected static ?string $model = ActivityRecord::class;

    protected static ?string $slug = 'activity';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    /**
     * Returns "Activity", as the panel names one entry.
     */
    #[Override]
    public static function getModelLabel(): string
    {
        return __('admin.activity.label');
    }

    /**
     * Returns "Activity log", as the navigation and the list name it.
     */
    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('admin.activity.plural_label');
    }

    /**
     * Returns the entries with their account, read in one query for the list and the PDF.
     *
     * @return Builder<ActivityRecord>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return ActivityRecord::query()->with('account');
    }

    /**
     * Refuses to write an entry here: the use cases record them.
     */
    #[Override]
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Defines the list: the date, the person and the type, with a filter for each.
     */
    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')->label(__('admin.activity.columns.occurred_at'))->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('account.name')->label(__('admin.activity.columns.person')),
                TextColumn::make('account.email')->label(__('accounts.fields.email')),
                TextColumn::make('type')
                    ->label(__('admin.activity.columns.type'))
                    ->formatStateUsing(static fn (string $state): string => __("accounts.activity.{$state}")),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label(__('admin.activity.columns.person'))
                    ->relationship('account', 'name')
                    ->searchable(),
                SelectFilter::make('type')->label(__('admin.activity.columns.type'))->options(self::types()),
                Filter::make('occurred_at')
                    ->schema([
                        DatePicker::make('from')->label(__('admin.activity.filters.from')),
                        DatePicker::make('until')->label(__('admin.activity.filters.until')),
                    ])
                    ->query(ActivityPeriod::narrow(...)),
            ])
            ->defaultSort(static fn (Builder $query): Builder => $query->orderByDesc('occurred_at')->orderByDesc('id'));
    }

    /**
     * Lists the pages: the list only.
     */
    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }

    /**
     * The types, each with its label.
     *
     * @return array<string, string>
     */
    private static function types(): array
    {
        $types = [];

        foreach (ActivityType::cases() as $type) {
            $types[$type->value] = __("accounts.activity.{$type->value}");
        }

        return $types;
    }
}
