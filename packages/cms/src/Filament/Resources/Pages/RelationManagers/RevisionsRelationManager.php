<?php

namespace Appolo\Cms\Filament\Resources\Pages\RelationManagers;

use Appolo\Cms\Filament\Resources\Pages\PageResource;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\PageRevision;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Les 20 dernières versions d'une page, restaurables en un clic. */
class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    protected static ?string $title = 'Révisions';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')->label('Enregistrée le')->dateTime('d/m/Y à H:i'),
                TextColumn::make('user.name')->label('Par')->placeholder('—'),
                TextColumn::make('title')->label('Titre')->state(fn (PageRevision $record) => $record->data['title'] ?? ''),
                TextColumn::make('resume')->label('Contenu')->state(fn (PageRevision $record) => $record->summary()),
            ])
            ->recordActions([
                Action::make('restaurer')->label('Restaurer')->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->requiresConfirmation()->modalHeading('Restaurer cette version ?')
                    ->modalDescription('La page reprend ce contenu. La version actuelle reste dans les révisions.')
                    ->hidden(fn (PageRevision $record) => $record->is(PageRevision::where('page_id', $record->page_id)->latest('id')->first()))
                    ->action(function (PageRevision $record): void {
                        /** @var Page $page */
                        $page = $this->getOwnerRecord();
                        $page->restore($record);
                        Notification::make()->success()->title('Version restaurée')->send();
                        $this->redirect(PageResource::getUrl('edit', ['record' => $page]));
                    }),
            ]);
    }
}
