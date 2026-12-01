<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * ERS: la sesión expira a los 30 minutos de inactividad, y respaldo de la BD con mysqldump.
 */
class SesionYRespaldoTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = storage_path('framework/testing/respaldos-'.uniqid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    // ---- Sesión ----

    public function test_la_sesion_expira_a_los_30_minutos(): void
    {
        $this->assertSame(30, config('session.lifetime'));
        $this->assertFalse(config('session.expire_on_close'));
    }

    public function test_el_login_no_ofrece_recordarme(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('data.remember', escape: false);

        $usuario = User::factory()->encargado()->create(['password' => 'secreto123']);

        // Aunque se envíe "remember", no se crea la cookie de recordarme.
        Livewire::test(Login::class)
            ->set('data.email', $usuario->email)
            ->set('data.password', 'secreto123')
            ->set('data.remember', true)
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($usuario);
        $this->assertFalse(Cookie::hasQueued(Auth::guard()->getRecallerName()), 'No debe enviarse la cookie de recordarme.');
        $this->assertFalse(Auth::viaRemember());
    }

    // ---- Respaldo ----

    private function requiereMysqldump(): void
    {
        $ruta = config('respaldos.mysqldump');
        if ($ruta !== 'mysqldump' && ! File::exists($ruta)) {
            $this->markTestSkipped("mysqldump no está disponible en {$ruta}.");
        }
    }

    public function test_el_comando_genera_un_respaldo_con_fecha_en_el_nombre(): void
    {
        $this->requiereMysqldump();

        $this->artisan('bd:respaldar', ['--carpeta' => $this->carpeta, '--conservar' => 0])
            ->expectsOutputToContain('Respaldo creado')
            ->assertSuccessful();

        $archivos = File::glob($this->carpeta.'/inventario_test_*.sql');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/inventario_test_'.now()->format('Y-m-d').'_\d{6}\.sql$/', $archivos[0]);

        $contenido = File::get($archivos[0]);
        $this->assertStringContainsString('CREATE TABLE `equipos`', $contenido);
        // (Los datos de la prueba no aparecen: viven en una transacción sin confirmar.)
        $this->assertStringContainsString('INSERT INTO `migrations`', $contenido);
        $this->assertStringContainsString('-- Dump completed', $contenido);
    }

    public function test_conserva_solo_los_respaldos_mas_recientes(): void
    {
        $this->requiereMysqldump();
        File::ensureDirectoryExists($this->carpeta);
        foreach (['2026-01-04_020000', '2026-01-11_020000', '2026-01-18_020000'] as $fecha) {
            File::put($this->carpeta."/inventario_test_{$fecha}.sql", '-- viejo');
        }
        File::put($this->carpeta.'/otro_archivo.sql', 'no se toca');

        $this->artisan('bd:respaldar', ['--carpeta' => $this->carpeta, '--conservar' => 2])->assertSuccessful();

        $restantes = collect(File::glob($this->carpeta.'/inventario_test_*.sql'))->map(fn ($r) => basename($r));
        $this->assertCount(2, $restantes);
        $this->assertContains('inventario_test_2026-01-18_020000.sql', $restantes);
        $this->assertFileExists($this->carpeta.'/otro_archivo.sql');
    }

    public function test_si_mysqldump_falla_no_deja_archivo_y_termina_con_error(): void
    {
        config(['respaldos.mysqldump' => 'C:/no/existe/mysqldump.exe']);

        $this->artisan('bd:respaldar', ['--carpeta' => $this->carpeta])->assertFailed();

        $this->assertSame([], File::glob($this->carpeta.'/*'));
    }
}
