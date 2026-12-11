<?php

namespace App\Filament\Resources\Reports\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('reason')
                    ->label('Motivo')
                    ->options([
                        'dead_link' => 'Enlace caído',
                        'fake' => 'Falso / sin contenido real',
                        'bad_audio' => 'Audio defectuoso',
                        'wrong_movie' => 'Película incorrecta',
                    ])
                    ->required()
                    ->native(false),

                Textarea::make('comment')
                    ->label('Comentario')
                    ->rows(3)
                    ->maxLength(500),
            ]);
    }
}
