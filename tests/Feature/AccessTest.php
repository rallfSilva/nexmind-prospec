<?php

namespace Tests\Feature;

use App\Models\User;
use App\Pntp\Importer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\PntpSheets;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use PntpSheets, RefreshDatabase;

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Desenvolvido por')->assertSee('https://nexmind.net.br/', false);
    }

    public function test_login_e_saida(): void
    {
        $user = User::factory()->create(['email' => 'ana@nexmind.test', 'password' => 'senha-segura-1']);

        $this->post(route('login.store'), ['email' => 'ANA@nexmind.test', 'password' => 'senha-segura-1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_bloqueia_depois_de_cinco_tentativas(): void
    {
        User::factory()->create(['email' => 'ana@nexmind.test', 'password' => 'senha-segura-1']);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => 'ana@nexmind.test', 'password' => 'errada'])->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'ana@nexmind.test', 'password' => 'senha-segura-1'])
            ->assertSessionHasErrors(['email' => 'Muitas tentativas sem sucesso. Tente de novo em 15 minuto(s).']);
        $this->assertGuest();
    }

    public function test_usuario_desativado_nao_entra_e_perde_a_sessao(): void
    {
        $user = User::factory()->create(['email' => 'ana@nexmind.test', 'password' => 'senha-segura-1', 'active' => false]);
        $this->post(route('login.store'), ['email' => 'ana@nexmind.test', 'password' => 'senha-segura-1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_perfis(): void
    {
        $vendedor = User::factory()->create(['role' => 'vendedor']);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($vendedor)->get('/')->assertOk()->assertDontSee('Importações PNTP');
        $this->actingAs($vendedor)->get(route('imports.index'))->assertForbidden();
        $this->actingAs($vendedor)->get(route('users.index'))->assertForbidden();
        $this->actingAs($gestor)->get(route('imports.index'))->assertOk();
        $this->actingAs($gestor)->get(route('users.index'))->assertForbidden();
    }

    public function test_painel_mostra_o_mercado_do_ultimo_ciclo(): void
    {
        $importer = app(Importer::class);
        $importer->import($this->sheet2025());
        $importer->import($this->sheet2026());

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Mercado no ciclo 2026 do PNTP')
            ->assertSeeInOrder(['Abaixo da Prata', '3', '75% dos 4 avaliados'])
            ->assertSeeInOrder(['Perderam o selo', '1']);
        $this->actingAs(User::factory()->create())->get('/?ciclo=2025')->assertSee('Mercado no ciclo 2025 do PNTP');
    }

    public function test_painel_vazio_orienta_a_importar(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/')
            ->assertOk()->assertSee('Nenhum ciclo importado ainda');
    }

    public function test_gestor_importa_pela_tela(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        $file = new UploadedFile($this->sheet2026(), 'avaliacoes_pntp_2026.xlsx', null, null, true);

        $this->actingAs($gestor)->post(route('imports.store'), ['file' => $file])
            ->assertRedirect(route('imports.index'))->assertSessionHas('status', 'Ciclo 2026 importado: 4 órgãos.');
        $this->actingAs($gestor)->get(route('imports.index'))->assertSee('avaliacoes_pntp_2026.xlsx')->assertSee($gestor->name);
    }

    public function test_importacao_com_arquivo_errado_mostra_o_motivo(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        $file = new UploadedFile($this->sheet('planilha.xlsx', ['a'], [['b']]), 'planilha.xlsx', null, null, true);

        $this->actingAs($gestor)->post(route('imports.store'), ['file' => $file, 'cycle' => 2026])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('import_runs', 0);
    }

    public function test_admin_gerencia_usuarios(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Bia', 'email' => 'Bia@NexMind.test', 'role' => 'vendedor', 'password' => 'senha-segura-1'])
            ->assertSessionHas('status');
        $bia = User::where('email', 'bia@nexmind.test')->sole();

        $this->actingAs($admin)->put(route('users.update', $bia), ['role' => 'gestor', 'active' => '0'])->assertSessionHas('status');
        $this->assertSame('gestor', $bia->fresh()->role);
        $this->assertFalse($bia->fresh()->active);

        $this->actingAs($admin)->put(route('users.update', $admin), ['role' => 'vendedor', 'active' => '1'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_troca_a_propria_senha(): void
    {
        $user = User::factory()->create(['password' => 'senha-antiga-1']);

        $this->actingAs($user)->put(route('account.password'), ['current_password' => 'errada', 'password' => 'senha-nova-123', 'password_confirmation' => 'senha-nova-123'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('account.password'), ['current_password' => 'senha-antiga-1', 'password' => 'senha-nova-123', 'password_confirmation' => 'senha-nova-123'])
            ->assertSessionHas('status', 'Senha alterada.');
    }
}
