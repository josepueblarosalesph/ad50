<?php

use App\Livewire\Admin\Usuarios as AdminUsuarios;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function csvDeUsuarios(Testable $componente): string
{
    return (string) base64_decode((string) data_get($componente->effects, 'download.content'), true);
}

test('el listado filtra por quienes aceptaron la comunidad AD+50', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin', 'name' => 'Super Admin']));

    $acepta = User::factory()->create(['role' => 'postulante', 'name' => 'Carmen Acepta', 'acepta_comunidad' => true, 'acepta_comunidad_at' => now()]);
    $noAcepta = User::factory()->create(['role' => 'postulante', 'name' => 'Rodrigo Declina']);

    Livewire::test(AdminUsuarios::class)
        ->set('comunidad', 'si')
        ->assertSee($acepta->name)
        ->assertDontSee($noAcepta->name)
        ->set('comunidad', 'no')
        ->assertSee($noAcepta->name)
        ->assertDontSee($acepta->name)
        ->call('limpiarFiltros')
        ->assertSet('comunidad', 'todos');
});

test('un valor desconocido del filtro en la url vuelve a mostrar a todos', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']));

    Livewire::withUrlParams(['comunidad' => 'quizas'])
        ->test(AdminUsuarios::class)
        ->assertSet('comunidad', 'todos');
});

test('el csv exporta solo lo filtrado, legible por excel', function () {
    $super = User::factory()->create(['role' => 'superadmin']);

    User::factory()->create(['role' => 'postulante', 'email' => 'carmen@example.com', 'acepta_comunidad' => true, 'acepta_comunidad_at' => now()]);
    User::factory()->create(['role' => 'postulante', 'email' => 'rodrigo@example.com']);

    $componente = Livewire::actingAs($super)
        ->test(AdminUsuarios::class)
        ->set('comunidad', 'si')
        ->call('exportarCsv')
        ->assertFileDownloaded('ad50-usuarios-'.now()->format('Y-m-d').'.csv');

    $csv = csvDeUsuarios($componente);

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Acepta comunidad AD+50')
        ->toContain('carmen@example.com')
        ->not->toContain('rodrigo@example.com');
});

test('el csv neutraliza las fórmulas que escriba un usuario en su nombre', function () {
    $super = User::factory()->create(['role' => 'superadmin']);
    User::factory()->create(['role' => 'postulante', 'nombres' => '=HYPERLINK("http://malo")', 'acepta_comunidad' => true]);

    $csv = csvDeUsuarios(
        Livewire::actingAs($super)->test(AdminUsuarios::class)->set('comunidad', 'si')->call('exportarCsv')
    );

    expect($csv)->toContain("'=HYPERLINK");
});

test('solo el superadministrador puede exportar', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)->test(AdminUsuarios::class)->assertForbidden();
});
