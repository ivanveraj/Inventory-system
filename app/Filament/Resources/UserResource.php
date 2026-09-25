<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-s-users';
    protected static ?string $label = 'Usuarios';

    public static function canViewAny(): bool
    {
        return userCanManageUsers();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nombre Completo')
                    ->placeholder('Ingrese el nombre completo')
                    ->required()->maxLength(255),
                TextInput::make('username')->label('Usuario')
                    ->placeholder('Ingrese el usuario')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('phone_number')->label('Número de Teléfono')
                    ->tel()->maxLength(20)
                    ->hintIcon(...hint_info_tooltip('Formato: +1234567890 o 1234567890')),
                Select::make('roles')->label('Rol')
                    ->relationship(
                        name: 'roles',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn(Builder $query) => $query->where('name', '!=', 'SuperAdmin'),
                    )
                    ->required()
                    ->preload()
                    ->searchable()
                    ->multiple(),
                TextInput::make('password')->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->required(fn(string $operation): bool => $operation === 'create')
                    ->dehydrated(fn(?string $state): bool => filled($state))
                    ->confirmed()
                    ->minLength(8)
                    ->live(onBlur: true)
                    ->helperText(fn(string $operation): ?string => $operation === 'edit'
                        ? 'Déjalo vacío para mantener la contraseña actual.'
                        : null),
                TextInput::make('password_confirmation')->label('Confirmar Contraseña')
                    ->password()
                    ->revealable()
                    ->required(fn(string $operation): bool => $operation === 'create')
                    ->dehydrated(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'SuperAdmin');
            }))
            ->columns([
                TextColumn::make('id')->label('ID')
                    ->sortable()->searchable()->toggleable(),
                TextColumn::make('name')->label('Nombre')
                    ->searchable()->sortable()->weight('bold'),
                TextColumn::make('username')->label('Usuario')
                    ->searchable()->sortable(),
                TextColumn::make('phone_number')->label('Teléfono')
                    ->searchable()->sortable()->placeholder('—')
                    ->alignCenter()->toggleable(),
                TextColumn::make('roles.name')->label('Rol')
                    ->badge()->searchable()->alignCenter()
                    ->color('primary')
                    ->formatStateUsing(fn($record) => $record->roles->pluck('name')->join(', ')),
                ToggleColumn::make('status')->label('Estado')
                    ->disabled(fn(User $record): bool => $record->id === Auth::id()),
                TextColumn::make('created_at')->label('Creado el')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()->toggleable(),
                TextColumn::make('updated_at')->label('Actualizado el')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')
                    ->options([
                        1 => 'Activo',
                        0 => 'Inactivo',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'] !== null,
                            fn(Builder $query, $value): Builder => $query->where('status', $value),
                        );
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make()->slideOver()
                    ->modalHeading('Editar Usuario'),
                Action::make('resetPassword')
                    ->label('Restablecer contraseña')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->slideOver()
                    ->modalHeading(fn(User $record) => "Restablecer contraseña de {$record->name}")
                    ->modalSubmitActionLabel('Guardar contraseña')
                    ->schema([
                        TextInput::make('password')->label('Nueva Contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            ->confirmed()
                            ->minLength(8),
                        TextInput::make('password_confirmation')->label('Confirmar Contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            ->dehydrated(false),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update([
                            'password' => $data['password'],
                        ]);

                        Notification::make()
                            ->title('Contraseña actualizada')
                            ->body("Se restableció la contraseña de {$record->name}.")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->modalHeading('Eliminar Usuario')
                    ->hidden(fn(User $record): bool => $record->id === Auth::id()),
            ])
            ->emptyStateHeading('No hay usuarios')
            ->emptyStateDescription('Comience creando su primer usuario.')
            ->emptyStateIcon('heroicon-o-users');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
