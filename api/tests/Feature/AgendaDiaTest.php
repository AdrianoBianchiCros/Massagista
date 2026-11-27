<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\BloqueioAgenda;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Funcionario;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendaDiaTest extends TestCase
{
    use RefreshDatabase;

    private function montarEspaco(User $usuario): array
    {
        return $this->naEmpresa($usuario->empresa_id, function () use ($usuario) {
            $carlos = Funcionario::create(['nome' => 'Carlos', 'usuario_id' => $usuario->perfil === 'massagista' ? $usuario->id : null]);
            $rafael = Funcionario::create(['nome' => 'Rafael']);
            Funcionario::create(['nome' => 'Inativo', 'ativo' => false]);
            // 2030-01-15 é uma terça-feira (dia_semana = 2)
            $carlos->horariosTrabalho()->create(['dia_semana' => 2, 'inicio' => '09:00', 'fim' => '12:00']);
            $carlos->horariosTrabalho()->create(['dia_semana' => 3, 'inicio' => '10:00', 'fim' => '18:00']);
            $cliente = Cliente::create(['nome' => 'João', 'telefone' => '11988887777']);

            $ag = fn ($f, $ini, $fim, $status = 'confirmado') => Agendamento::create([
                'cliente_id' => $cliente->id,
                'funcionario_id' => $f->id,
                // horário de Brasília (UTC-3)
                'inicio' => Carbon::parse("2030-01-15 {$ini}", 'America/Sao_Paulo')->utc(),
                'fim' => Carbon::parse("2030-01-15 {$fim}", 'America/Sao_Paulo')->utc(),
                'status' => $status,
                'valor_total' => 45,
            ]);

            return [
                'carlos' => $carlos,
                'rafael' => $rafael,
                'cedo' => $ag($carlos, '09:00', '09:30'),
                'tarde' => $ag($carlos, '22:30', '23:00'), // ainda no dia 15 em Brasília, mas 16 em UTC
                'cancelado' => $ag($rafael, '10:00', '10:30', 'cancelado'),
            ];
        });
    }

    public function test_retorna_massagistas_expediente_e_agendamentos_do_dia_no_fuso_da_espaco(): void
    {
        $usuario = $this->logarComo('recepcao');
        $d = $this->montarEspaco($usuario);

        $r = $this->getJson('/api/agenda/dia?data=2030-01-15')->assertOk();

        $r->assertJsonPath('data', '2030-01-15')
            ->assertJsonCount(2, 'massagistas') // inativo fica de fora
            ->assertJsonPath('massagistas.0.nome', 'Carlos')
            ->assertJsonPath('massagistas.0.expediente', [['inicio' => '09:00', 'fim' => '12:00']])
            ->assertJsonCount(2, 'massagistas.0.agendamentos')
            ->assertJsonPath('massagistas.0.agendamentos.0.inicio', '2030-01-15T09:00:00-03:00')
            ->assertJsonPath('massagistas.0.agendamentos.1.id', $d['tarde']->id)
            ->assertJsonPath('massagistas.0.agendamentos.0.cliente.nome', 'João')
            ->assertJsonCount(0, 'massagistas.1.agendamentos'); // cancelado não aparece
    }

    public function test_bloqueio_da_espaco_aparece_para_todos_e_e_recortado_no_dia(): void
    {
        $usuario = $this->logarComo('dono');
        $d = $this->montarEspaco($usuario);
        $this->naEmpresa($usuario->empresa_id, function () use ($d) {
            BloqueioAgenda::create(['inicio' => '2030-01-14 03:00:00', 'fim' => '2030-01-20 03:00:00', 'motivo' => 'Férias coletivas']);
            BloqueioAgenda::create(['funcionario_id' => $d['rafael']->id, 'inicio' => '2030-01-15 18:00:00', 'fim' => '2030-01-15 19:00:00']);
        });

        $this->getJson('/api/agenda/dia?data=2030-01-15')->assertOk()
            ->assertJsonCount(1, 'massagistas.0.bloqueios')
            ->assertJsonPath('massagistas.0.bloqueios.0.inicio', '2030-01-15T00:00:00-03:00')
            ->assertJsonPath('massagistas.0.bloqueios.0.fim', '2030-01-16T00:00:00-03:00')
            ->assertJsonCount(2, 'massagistas.1.bloqueios');
    }

    public function test_informa_os_cadastros_iniciais_que_faltam(): void
    {
        $this->logarComo('dono');

        $this->getJson('/api/agenda/dia?data=2030-01-15')->assertOk()
            ->assertJsonPath('primeiros_passos', ['servicos' => false, 'massagistas' => false, 'clientes' => false]);
    }

    public function test_cadastros_iniciais_completos(): void
    {
        $usuario = $this->logarComo('dono');
        $this->montarEspaco($usuario);
        $this->naEmpresa($usuario->empresa_id, fn () => Servico::create(['nome' => 'Relaxante', 'duracao_minutos' => 30, 'preco' => 45]));

        $this->getJson('/api/agenda/dia?data=2030-01-15')->assertOk()
            ->assertJsonPath('primeiros_passos', ['servicos' => true, 'massagistas' => true, 'clientes' => true]);
    }

    public function test_massagista_nao_ve_a_agenda_geral(): void
    {
        // O massagista usa o painel dele (MassagistaPainelTest), só com os próprios atendimentos.
        $usuario = $this->logarComo('massagista');
        $this->montarEspaco($usuario);

        $this->getJson('/api/agenda/dia?data=2030-01-15')->assertForbidden();
    }

    public function test_altera_status_e_massagista_nao_altera(): void
    {
        $massagista = $this->logarComo('massagista');
        $d = $this->montarEspaco($massagista);
        $deOutro = $this->naEmpresa($massagista->empresa_id, fn () => Agendamento::create([
            'cliente_id' => $d['cedo']->cliente_id,
            'funcionario_id' => $d['rafael']->id,
            'inicio' => '2030-01-15 15:00:00',
            'fim' => '2030-01-15 15:30:00',
        ]));

        // Nem o próprio atendimento: o painel do massagista é só consulta.
        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'em_atendimento'])->assertForbidden();

        // Recepção altera qualquer um, e cancelar registra a data
        Sanctum::actingAs(User::factory()->for($massagista->empresa)->perfil('recepcao')->create());
        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'em_atendimento'])
            ->assertOk()->assertJsonPath('status', 'em_atendimento');
        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'inventado'])
            ->assertUnprocessable();
        $this->patchJson("/api/agendamentos/{$deOutro->id}/status", ['status' => 'cancelado'])->assertOk();
        $this->assertNotNull($deOutro->fresh()->cancelado_em);
    }

    public function test_desfazer_falta_nao_coloca_dois_clientes_no_mesmo_horario(): void
    {
        $usuario = $this->logarComo('recepcao');
        $d = $this->montarEspaco($usuario);

        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'faltou'])->assertOk();
        // Com a falta, o horário ficou livre e outro cliente foi encaixado nele.
        $this->naEmpresa($usuario->empresa_id, fn () => Agendamento::create([
            'cliente_id' => $d['cedo']->cliente_id,
            'funcionario_id' => $d['carlos']->id,
            'inicio' => $d['cedo']->inicio,
            'fim' => $d['cedo']->fim,
            'status' => 'confirmado',
        ]));

        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'confirmado'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'Outro cliente já está neste horário']);
        $this->assertSame('faltou', $d['cedo']->fresh()->status);

        // Sem conflito, desfazer a falta funciona.
        $this->patchJson("/api/agendamentos/{$d['tarde']->id}/status", ['status' => 'faltou'])->assertOk();
        $this->patchJson("/api/agendamentos/{$d['tarde']->id}/status", ['status' => 'confirmado'])->assertOk();
    }

    public function test_so_aceita_as_mudancas_de_situacao_previstas(): void
    {
        $usuario = $this->logarComo('recepcao');
        $d = $this->montarEspaco($usuario);

        // Cancelado não volta nem vira atendimento (geraria comanda de horário cancelado).
        foreach (['confirmado', 'agendado', 'concluido', 'em_atendimento'] as $status) {
            $this->patchJson("/api/agendamentos/{$d['cancelado']->id}/status", ['status' => $status])
                ->assertUnprocessable()
                ->assertJsonPath('message', "Não é possível passar de \"Cancelado\" para \"{$this->rotulo($status)}\".");
        }
        $this->assertNull($d['cancelado']->comanda()->first());

        // Não pula etapas: confirmado não vai direto para concluído.
        $this->patchJson("/api/agendamentos/{$d['cedo']->id}/status", ['status' => 'concluido'])->assertUnprocessable();

        // Repetir a situação atual não é erro.
        $this->patchJson("/api/agendamentos/{$d['cancelado']->id}/status", ['status' => 'cancelado'])->assertOk();
    }

    private function rotulo(string $status): string
    {
        return ['confirmado' => 'Confirmado', 'agendado' => 'Agendado', 'concluido' => 'Concluído', 'em_atendimento' => 'Em atendimento'][$status];
    }

    public function test_nao_ve_agenda_nem_altera_agendamento_de_outra_espaco(): void
    {
        $outraEmpresa = Empresa::factory()->create();
        $outroDono = User::factory()->for($outraEmpresa)->create();
        $alheio = $this->montarEspaco($outroDono)['cedo'];

        $this->logarComo('dono');

        $this->getJson('/api/agenda/dia?data=2030-01-15')->assertOk()->assertJsonCount(0, 'massagistas');
        $this->patchJson("/api/agendamentos/{$alheio->id}/status", ['status' => 'cancelado'])->assertNotFound();
    }
}
