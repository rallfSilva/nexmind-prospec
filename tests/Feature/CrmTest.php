<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Agency;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bruno;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ana = User::factory()->create(['name' => 'Ana Vendedora', 'role' => 'vendedor']);
        $this->bruno = User::factory()->create(['name' => 'Bruno Vendedor', 'role' => 'vendedor']);
        $this->gestor = User::factory()->create(['name' => 'Gil Gestor', 'role' => 'gestor']);
    }

    private function agency(string $name = 'Prefeitura Municipal de Teresina', int $score = 70): Agency
    {
        static $code = 500;

        return Agency::create([
            'pntp_entity_id' => $code++, 'name' => $name, 'uf' => 'PI', 'kind' => 'prefeitura', 'power' => 'Executivo', 'sphere' => 'Municipal',
            'latest_cycle' => 2026, 'latest_level' => 'Básico', 'latest_index' => 40.0, 'lead_score' => $score,
        ]);
    }

    public function test_vendedor_pega_orgao_livre_e_outro_vendedor_so_consulta(): void
    {
        $agency = $this->agency();

        $this->actingAs($this->ana)->get(route('agencies.show', $agency))->assertOk()
            ->assertSee('Ninguém está trabalhando este órgão ainda.')->assertSee('Adicionar à minha carteira');
        $this->actingAs($this->ana)->post(route('crm.start', $agency))->assertRedirect()->assertSessionHas('status', 'Órgão adicionado à sua carteira.');

        $opp = $agency->opportunity()->sole();
        $this->assertSame($this->ana->id, $opp->user_id);
        $this->assertSame('novo', $opp->stage);
        $this->assertStringContainsString('Oportunidade aberta em "Novo lead", com Ana Vendedora', Activity::sole()->body);

        $this->actingAs($this->bruno)->get(route('agencies.show', $agency))->assertOk()
            ->assertSee('Este órgão está na carteira de Ana Vendedora')->assertDontSee('Adicionar à minha carteira');
        $this->actingAs($this->bruno)->post(route('crm.start', $agency))->assertForbidden();
        $this->actingAs($this->bruno)->put(route('crm.update', $agency), ['stage' => 'ganho'])->assertForbidden();
        $this->actingAs($this->bruno)->post(route('crm.contacts.store', $agency), ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->bruno)->post(route('crm.activities.store', $agency), ['type' => 'nota', 'body' => 'x'])->assertForbidden();
        $this->actingAs($this->bruno)->post(route('crm.reminders.store', $agency), ['title' => 'x', 'due_at' => now()])->assertForbidden();
        $this->assertSame($this->ana->id, $opp->fresh()->user_id);
    }

    public function test_etapas_e_perda_com_motivo(): void
    {
        $agency = $this->agency();
        $this->actingAs($this->ana)->post(route('crm.start', $agency));

        $this->actingAs($this->ana)->put(route('crm.update', $agency), ['stage' => 'proposta', 'value' => '48000.50'])->assertSessionHas('status');
        $opp = $agency->opportunity()->sole();
        $this->assertSame('proposta', $opp->stage);
        $this->assertSame(48000.5, $opp->value);
        $this->assertNull($opp->closed_at);
        $this->assertDatabaseHas('activities', ['type' => 'etapa', 'body' => 'De "Novo lead" para "Proposta enviada".']);

        $this->actingAs($this->ana)->put(route('crm.update', $agency), ['stage' => 'perdido'])->assertSessionHasErrors(['lost_reason' => 'Informe o motivo da perda.']);
        $this->actingAs($this->ana)->put(route('crm.update', $agency), ['stage' => 'perdido', 'lost_reason' => 'Contratou outro fornecedor'])->assertSessionHas('status');
        $opp->refresh();
        $this->assertSame('perdido', $opp->stage);
        $this->assertNotNull($opp->closed_at);
        $this->assertSame('Contratou outro fornecedor', $opp->lost_reason);
        $this->assertDatabaseHas('activities', ['body' => 'De "Proposta enviada" para "Perdido". Motivo: Contratou outro fornecedor']);

        $this->actingAs($this->ana)->put(route('crm.update', $agency), ['stage' => 'invalida'])->assertSessionHasErrors('stage');
    }

    public function test_gestor_abre_e_repassa_oportunidade(): void
    {
        $agency = $this->agency();

        $this->actingAs($this->gestor)->get(route('agencies.show', $agency))->assertOk()->assertSee('Abrir oportunidade para');
        $this->actingAs($this->gestor)->post(route('crm.start', $agency), ['user_id' => $this->ana->id])->assertSessionHas('status', 'Responsável atualizado.');
        $this->assertSame($this->ana->id, $agency->opportunity()->value('user_id'));

        $this->actingAs($this->gestor)->post(route('crm.start', $agency), ['user_id' => $this->bruno->id]);
        $this->assertSame($this->bruno->id, $agency->opportunity()->value('user_id'));
        $this->assertDatabaseHas('activities', ['type' => 'responsavel', 'body' => 'Responsável agora é Bruno Vendedor.']);

        $this->actingAs($this->gestor)->post(route('crm.start', $agency), ['user_id' => '']);
        $this->assertNull($agency->opportunity()->value('user_id'));
        $this->assertSame(1, Opportunity::count());

        // Oportunidade sem responsável: qualquer vendedor pode pegar.
        $this->actingAs($this->ana)->post(route('crm.start', $agency))->assertSessionHas('status');
        $this->assertSame($this->ana->id, $agency->opportunity()->value('user_id'));
    }

    public function test_contatos(): void
    {
        $agency = $this->agency();
        $this->actingAs($this->ana)->post(route('crm.start', $agency));

        $this->actingAs($this->ana)->post(route('crm.contacts.store', $agency), ['name' => 'Maria', 'phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->actingAs($this->ana)->post(route('crm.contacts.store', $agency), [
            'name' => 'Maria Souza', 'role' => 'Controladora interna', 'phone' => '(86) 99876-5432', 'email' => 'maria@teresina.pi.gov.br',
        ])->assertSessionHas('status', 'Contato salvo.');
        $contact = Contact::sole();
        $this->assertSame('https://wa.me/5586998765432', $contact->whatsappUrl());

        $this->actingAs($this->ana)->get(route('agencies.show', $agency))
            ->assertSee('Maria Souza')->assertSee('Controladora interna')->assertSee('https://wa.me/5586998765432', false);

        $this->actingAs($this->bruno)->delete(route('crm.contacts.destroy', $contact))->assertForbidden();
        $this->actingAs($this->ana)->delete(route('crm.contacts.destroy', $contact))->assertSessionHas('status', 'Contato removido.');
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_historico_de_atividades(): void
    {
        $agency = $this->agency();

        $this->actingAs($this->ana)->post(route('crm.activities.store', $agency), ['type' => 'ligacao', 'body' => 'x', 'happened_at' => now()->addDay()->format('Y-m-d H:i')])
            ->assertSessionHasErrors('happened_at');
        $this->actingAs($this->ana)->post(route('crm.activities.store', $agency), ['type' => 'etapa', 'body' => 'x'])->assertSessionHasErrors('type');
        $this->actingAs($this->ana)->post(route('crm.activities.store', $agency), ['type' => 'ligacao', 'body' => "Falei com o controlador.\nPediu proposta."])
            ->assertSessionHas('status', 'Atividade registrada.');

        $this->actingAs($this->ana)->get(route('agencies.show', $agency))
            ->assertSee('Ligação')->assertSee('Falei com o controlador.<br />', false)->assertSee('Ana Vendedora');
    }

    public function test_lembretes_e_agenda(): void
    {
        $agency = $this->agency();
        $this->actingAs($this->ana)->post(route('crm.start', $agency));

        $this->actingAs($this->ana)->post(route('crm.reminders.store', $agency), ['title' => 'Ligar de novo', 'due_at' => now()->subDays(2)->format('Y-m-d H:i')])
            ->assertSessionHas('status', 'Lembrete criado para você.');
        $this->actingAs($this->gestor)->post(route('crm.reminders.store', $agency), ['title' => 'Enviar proposta', 'due_at' => now()->addDays(3)->format('Y-m-d H:i'), 'user_id' => $this->ana->id])
            ->assertSessionHas('status', 'Lembrete criado para Ana Vendedora.');
        $this->assertSame(2, Reminder::where('user_id', $this->ana->id)->count());

        $this->actingAs($this->ana)->get(route('agenda'))->assertOk()
            ->assertSeeInOrder(['Atrasados', 'Ligar de novo', 'Próximos 7 dias', 'Enviar proposta'])
            ->assertSee('aria-label="1 lembretes para hoje ou atrasados"', false);

        $late = Reminder::where('title', 'Ligar de novo')->sole();
        $this->actingAs($this->bruno)->patch(route('crm.reminders.toggle', $late))->assertForbidden();
        $this->actingAs($this->ana)->patch(route('crm.reminders.toggle', $late))->assertSessionHas('status', 'Lembrete concluído.');
        $this->assertNotNull($late->fresh()->done_at);
        $this->actingAs($this->ana)->get(route('agenda'))->assertSee('Concluídos nos últimos 7 dias')->assertDontSee('lembretes para hoje ou atrasados');

        $this->actingAs($this->bruno)->get(route('agenda'))->assertOk()->assertSee('Nenhum lembrete pendente')->assertDontSee('Ver agenda de');
        $this->actingAs($this->gestor)->get(route('agenda', ['vendedor' => $this->ana->id]))->assertOk()->assertSee('Agenda de Ana Vendedora')->assertSee('Enviar proposta');
    }

    public function test_funil_por_carteira(): void
    {
        $a = $this->agency('Prefeitura Municipal de Teresina');
        $b = $this->agency('Câmara Municipal de Picos');
        $c = $this->agency('Prefeitura Municipal de Floriano');
        $this->actingAs($this->ana)->post(route('crm.start', $a));
        $this->actingAs($this->bruno)->post(route('crm.start', $b));
        $this->actingAs($this->gestor)->post(route('crm.start', $c), ['user_id' => '']);

        $this->actingAs($this->ana)->get(route('pipeline.index'))->assertOk()
            ->assertSee('Prefeitura Municipal de Teresina')->assertDontSee('Câmara Municipal de Picos')->assertDontSee('Prefeitura Municipal de Floriano');
        $this->actingAs($this->ana)->get(route('pipeline.index', ['vendedor' => $this->bruno->id]))->assertDontSee('Câmara Municipal de Picos');
        $this->actingAs($this->gestor)->get(route('pipeline.index'))->assertSee('Câmara Municipal de Picos')->assertSee('Prefeitura Municipal de Teresina');
        $this->actingAs($this->gestor)->get(route('pipeline.index', ['vendedor' => 'sem']))
            ->assertSee('Prefeitura Municipal de Floriano')->assertDontSee('Câmara Municipal de Picos');

        $opp = $a->opportunity()->sole();
        $this->actingAs($this->ana)->patch(route('pipeline.move', $opp), ['stage' => 'diagnostico'])->assertSessionHas('status');
        $this->assertSame('diagnostico', $opp->fresh()->stage);
        $this->actingAs($this->ana)->patch(route('pipeline.move', $opp), ['stage' => 'perdido'])->assertSessionHasErrors('stage');
        $this->actingAs($this->bruno)->patch(route('pipeline.move', $opp), ['stage' => 'ganho'])->assertForbidden();

        $this->actingAs($this->ana)->patch(route('pipeline.move', $opp), ['stage' => 'ganho']);
        $card = 'href="'.route('agencies.show', $a).'"';
        $this->actingAs($this->ana)->get(route('pipeline.index'))->assertDontSee($card, false);
        $this->actingAs($this->ana)->get(route('pipeline.index', ['fechadas' => 1]))->assertSee($card, false)->assertSee('Ganho');
    }

    public function test_carteiras_so_para_gestor(): void
    {
        $a = $this->agency();
        $this->actingAs($this->ana)->post(route('crm.start', $a));
        $this->actingAs($this->ana)->put(route('crm.update', $a), ['stage' => 'negociacao', 'value' => 30000]);
        $b = $this->agency('Câmara Municipal de Picos');
        $this->actingAs($this->ana)->post(route('crm.start', $b));
        $this->actingAs($this->ana)->put(route('crm.update', $b), ['stage' => 'ganho', 'value' => 12000]);
        $this->actingAs($this->ana)->post(route('crm.reminders.store', $a), ['title' => 'Cobrar retorno', 'due_at' => now()->subDays(3)->format('Y-m-d H:i')]);

        $this->actingAs($this->ana)->get(route('portfolio'))->assertForbidden();
        $this->actingAs($this->ana)->get('/')->assertDontSee('Carteiras');
        $this->actingAs($this->gestor)->get(route('portfolio'))->assertOk()
            ->assertSeeInOrder(['Ana Vendedora', '30.000', '12.000', '1'])
            ->assertSee('Bruno Vendedor')->assertSee('Sem responsável');
    }

    public function test_lista_de_orgaos_mostra_e_filtra_a_carteira(): void
    {
        $a = $this->agency('Prefeitura Municipal de Teresina');
        $this->agency('Câmara Municipal de Picos');
        $this->actingAs($this->ana)->post(route('crm.start', $a));

        $this->actingAs($this->ana)->get(route('agencies.index'))->assertSeeInOrder(['Prefeitura Municipal de Teresina', 'Novo lead', 'Ana Vendedora']);
        $this->actingAs($this->ana)->get(route('agencies.index', ['carteira' => 'minha']))
            ->assertSee('Prefeitura Municipal de Teresina')->assertDontSee('Câmara Municipal de Picos');
        $this->actingAs($this->ana)->get(route('agencies.index', ['carteira' => 'livres']))
            ->assertSee('Câmara Municipal de Picos')->assertDontSee('Prefeitura Municipal de Teresina');
        $this->actingAs($this->bruno)->get(route('agencies.index', ['carteira' => 'minha']))->assertSee('0 órgãos encontrados');
    }
}
