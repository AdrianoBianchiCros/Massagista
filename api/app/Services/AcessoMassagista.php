<?php

namespace App\Services;

use App\Models\Funcionario;
use App\Models\User;
use App\Notifications\AcessoMassagista as EmailAcessoMassagista;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Login do massagista no painel dele (agenda e comissão), criado pelo dono a partir do e-mail do cadastro.
 */
class AcessoMassagista
{
    /** Endereço do painel do massagista, que o dono envia junto com a senha provisória. */
    public static function link(): string
    {
        return rtrim(config('app.painel_url'), '/').'/massagista';
    }

    /**
     * Cria o login do massagista (ou gera uma nova senha provisória, se já existir)
     * e envia por e-mail. Devolve os dados para o dono ver uma única vez.
     */
    public function liberar(Funcionario $massagista): array
    {
        if (! $massagista->email) {
            throw ValidationException::withMessages(['email' => 'Informe o e-mail do massagista para liberar o acesso.']);
        }

        $usuario = $massagista->usuario_id ? User::find($massagista->usuario_id) : null;
        // Dono ou recepção que também atende: o login é o do painel do espaço e não pode
        // ser trocado aqui (antes, a senha e o e-mail do dono viravam os do massagista e a sessão caía).
        if ($usuario && $usuario->perfil !== 'massagista') {
            throw ValidationException::withMessages([
                'email' => "{$massagista->nome} já entra no painel do espaço com o e-mail {$usuario->email} e vê a agenda completa por lá. Não precisa de outro acesso.",
            ]);
        }
        $this->garantirEmailLivre($massagista->email, $usuario);

        $senha = User::gerarSenhaProvisoria();

        $usuario = DB::transaction(function () use ($massagista, $usuario, $senha) {
            $usuario ??= new User(['empresa_id' => $massagista->empresa_id, 'perfil' => 'massagista']);
            $usuario->fill(['nome' => $massagista->nome, 'email' => $massagista->email, 'password' => $senha, 'ativo' => $massagista->ativo]);
            $usuario->forceFill(['trocar_senha' => true])->save();
            $usuario->tokens()->delete();

            $massagista->forceFill(['usuario_id' => $usuario->id])->save();

            return $usuario;
        });

        return [
            'email' => $usuario->email,
            'senha_provisoria' => $senha,
            'painel_url' => self::link(),
            'email_enviado' => $this->enviar($usuario, $massagista, $senha),
        ];
    }

    /** Mantém o login igual ao cadastro: nome, e-mail e situação (inativo não entra). */
    public function sincronizar(Funcionario $massagista): void
    {
        $usuario = $massagista->usuario_id ? User::find($massagista->usuario_id) : null;
        if (! $usuario || $usuario->perfil !== 'massagista') {
            return;
        }

        if ($massagista->email) {
            $this->garantirEmailLivre($massagista->email, $usuario);
            $usuario->email = $massagista->email;
        }
        $usuario->fill(['nome' => $massagista->nome, 'ativo' => $massagista->ativo && ! $massagista->trashed()])->save();

        if (! $usuario->ativo) {
            $usuario->tokens()->delete();
        }
    }

    private function garantirEmailLivre(string $email, ?User $usuario): void
    {
        $emUso = User::withTrashed()
            ->where('email', $email)
            ->when($usuario, fn ($q) => $q->whereKeyNot($usuario->id))
            ->exists();

        if ($emUso) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já é usado por outro acesso ao painel. Use outro e-mail para o massagista.']);
        }
    }

    /** Falha no e-mail não desfaz o acesso: o dono ainda pode mandar a senha pelo WhatsApp. */
    private function enviar(User $usuario, Funcionario $massagista, string $senha): bool
    {
        try {
            $linkNovaSenha = rtrim(config('app.painel_url'), '/').'/redefinir-senha?'.http_build_query([
                'token' => Password::createToken($usuario),
                'email' => $usuario->email,
            ]);
            $usuario->notify(new EmailAcessoMassagista($usuario->empresa->nome, $senha, self::link(), $linkNovaSenha));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
