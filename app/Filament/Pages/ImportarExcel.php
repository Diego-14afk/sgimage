<?php

namespace App\Filament\Pages;

use App\Services\Importacion\ImportacionService;
use App\Services\Importacion\ResultadoHoja;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Importación de empleados y equipos desde Excel (solo Administrador).
 * Se procesa en la misma petición, sin colas ni workers.
 */
class ImportarExcel extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Importar desde Excel';

    protected static ?string $title = 'Importar desde Excel';

    protected static ?string $slug = 'importar-excel';

    protected static ?int $navigationSort = 90;

    public ?array $data = [];

    /** @var array<string, array{tipo: ?string, filas: int}> */
    public array $hojasDetectadas = [];

    /** @var array<int, array>|null */
    public ?array $resultado = null;

    // Solo el Administrador importa datos (ERS).
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esAdministrador();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Archivo')
                    ->description('Libro .xlsx con una hoja de Empleados (numero_empleado, nombre, correo, departamento) '
                        .'y/o hojas de Equipos (numero_serie, numero_activo, tipo, marca, modelo, fecha_adquisicion, '
                        .'ubicacion_almacen, empleado, observaciones). Los empleados se importan siempre antes que los equipos.')
                    ->schema([
                        FileUpload::make('archivo')
                            ->label('Archivo de Excel')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->maxSize(10240)
                            ->storeFiles(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state) => $this->detectarHojas($state)),
                        CheckboxList::make('hojas')
                            ->label('Hojas a importar')
                            ->options(fn () => collect($this->hojasDetectadas)
                                ->filter(fn ($h) => $h['tipo'] !== null)
                                ->mapWithKeys(fn ($h, $nombre) => [
                                    $nombre => "{$nombre} — ".($h['tipo'] === 'empleados' ? 'Empleados' : 'Equipos')." ({$h['filas']} filas)",
                                ]))
                            ->helperText(fn () => ($ignoradas = collect($this->hojasDetectadas)->filter(fn ($h) => $h['tipo'] === null)->keys())->isNotEmpty()
                                ? 'Se ignoran por no tener columnas reconocibles: '.$ignoradas->implode(', ').'.'
                                : null)
                            ->visible(fn () => $this->hojasDetectadas !== [])
                            ->required(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('importar')
                ->footer([
                    Actions::make([
                        Action::make('importar')
                            ->label('Importar')
                            ->icon(Heroicon::OutlinedArrowUpTray)
                            ->submit('importar'),
                    ]),
                ]),
            View::make('filament.pages.importar-excel-resultado')
                ->viewData(fn () => ['resultado' => $this->resultado])
                ->visible(fn () => $this->resultado !== null),
        ]);
    }

    public function detectarHojas(mixed $state): void
    {
        $this->hojasDetectadas = [];
        $this->resultado = null;

        $archivo = $this->archivo($state);
        if (! $archivo) {
            $this->data['hojas'] = [];

            return;
        }

        try {
            $this->hojasDetectadas = app(ImportacionService::class)->detectarHojas($archivo->getRealPath());
        } catch (Throwable) {
            Notification::make()->title('No se pudo leer el archivo')->body('Verifique que sea un Excel .xlsx válido.')->danger()->send();
        }

        // Por defecto se marcan todas las hojas reconocidas.
        $this->data['hojas'] = collect($this->hojasDetectadas)->filter(fn ($h) => $h['tipo'] !== null)->keys()->all();
    }

    public function importar(): void
    {
        $datos = $this->form->getState();
        $archivo = $this->archivo($datos['archivo'] ?? null);

        if (! $archivo) {
            Notification::make()->title('Seleccione un archivo de Excel')->danger()->send();

            return;
        }

        try {
            $resultados = app(ImportacionService::class)->importar($archivo->getRealPath(), $datos['hojas'] ?? []);
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('No se pudo importar el archivo')->body('Verifique que sea un Excel .xlsx válido.')->danger()->send();

            return;
        }

        $this->resultado = array_map(fn (ResultadoHoja $r) => $r->toArray(), $resultados);

        $importadas = array_sum(array_column($this->resultado, 'importadas'));
        $rechazadas = array_sum(array_map(fn ($r) => count($r['rechazadas']), $this->resultado));

        Notification::make()
            ->title('Importación terminada')
            ->body("{$importadas} filas importadas, {$rechazadas} rechazadas. Revise el resumen.")
            ->{$rechazadas > 0 ? 'warning' : 'success'}()
            ->send();

        // Actualiza los conteos de filas para una siguiente importación.
        $this->hojasDetectadas = app(ImportacionService::class)->detectarHojas($archivo->getRealPath());
    }

    private function archivo(mixed $state): ?TemporaryUploadedFile
    {
        $archivo = Arr::first(Arr::wrap($state));

        return $archivo instanceof TemporaryUploadedFile ? $archivo : null;
    }
}
