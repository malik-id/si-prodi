<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class Workspace extends Page
{
    protected static ?string $navigationLabel = 'Ruang Kerja';

    protected static ?string $title = 'Ruang Kerja SI-PRODI';

    protected string $view = 'filament.pages.workspace';
}
