<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $modelLabel = 'comentario';

    protected static ?string $pluralModelLabel = 'Comentarios';

    protected static string|\UnitEnum|null $navigationGroup = 'Comunidad';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = Comment::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Comentarios pendientes de moderación';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Autor')->searchable(),
                TextColumn::make('media.title')->label('Título')->placeholder('Título retirado'),
                TextColumn::make('body')->label('Comentario')->wrap()->limit(180)->tooltip(fn (Comment $record): string => $record->body),
                TextColumn::make('status')->label('Estado')->formatStateUsing(fn (string $state): string => Comment::STATUSES[$state] ?? $state)->badge()->color(fn (string $state): string => match ($state) {
                    'approved' => 'success', 'rejected' => 'danger', default => 'warning'
                }),
                TextColumn::make('created_at')->label('Enviado')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(Comment::STATUSES),
            ])
            ->recordActions([
                Action::make('approved')
                    ->label('Aprobar')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Comment $record): bool => $record->status !== 'approved' && (bool) auth()->user()?->is_admin)
                    ->requiresConfirmation()
                    ->action(fn (Comment $record) => $record->update(['status' => 'approved'])),
                Action::make('rejected')
                    ->label('Rechazar')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (Comment $record): bool => $record->status !== 'rejected' && (bool) auth()->user()?->is_admin)
                    ->requiresConfirmation()
                    ->action(fn (Comment $record) => $record->update(['status' => 'rejected'])),
                Action::make('pending')
                    ->label('Retirar de publicación')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('gray')
                    ->visible(fn (Comment $record): bool => $record->status !== 'pending' && (bool) auth()->user()?->is_admin)
                    ->requiresConfirmation()
                    ->action(fn (Comment $record) => $record->update(['status' => 'pending'])),
                DeleteAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'media']))
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageComments::route('/'),
        ];
    }
}
