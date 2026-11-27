import { inject } from '@angular/core';
import { Routes } from '@angular/router';
import { AuthService } from './core/auth.service';
import { exigeAdmin, somenteVisitanteAdmin } from './core/admin.guards';
import { exigeMassagista, exigeLogin, exigePerfil, exigeTrocaSenha, somenteVisitante } from './core/auth.guards';

export const routes: Routes = [
  {
    path: 'login',
    canActivate: [somenteVisitante],
    title: 'Entrar | Espaço',
    loadComponent: () => import('./paginas/login/login').then((m) => m.Login),
  },
  {
    // Área do administrador da plataforma: cadastro dos espaços, contrato e prazo de acesso.
    path: 'admin',
    children: [
      {
        path: 'login',
        canActivate: [somenteVisitanteAdmin],
        title: 'Administração | Entrar',
        loadComponent: () => import('./paginas/admin/admin-login').then((m) => m.AdminLogin),
      },
      {
        path: 'esqueci-senha',
        canActivate: [somenteVisitanteAdmin],
        title: 'Administração | Esqueci a senha',
        loadComponent: () => import('./paginas/admin/admin-esqueci-senha').then((m) => m.AdminEsqueciSenha),
      },
      {
        // Sem o guard de visitante: o link do e-mail abre mesmo com uma sessão de administrador aberta.
        path: 'redefinir-senha',
        title: 'Administração | Nova senha',
        loadComponent: () => import('./paginas/admin/admin-redefinir-senha').then((m) => m.AdminRedefinirSenha),
      },
      {
        path: '',
        canActivate: [exigeAdmin],
        loadComponent: () => import('./paginas/admin/admin-shell').then((m) => m.AdminShell),
        children: [
          { path: '', pathMatch: 'full', redirectTo: 'espacos' },
          {
            path: 'espacos',
            title: 'Espaços | Administração',
            loadComponent: () => import('./paginas/admin/espacos').then((m) => m.AdminEspacos),
          },
          {
            path: 'espacos/nova',
            title: 'Novo espaço | Administração',
            loadComponent: () => import('./paginas/admin/novo-espaco').then((m) => m.NovoEspaco),
          },
          {
            path: 'espacos/:id',
            title: 'Espaço | Administração',
            loadComponent: () => import('./paginas/admin/espaco-detalhe').then((m) => m.EspacoDetalhe),
          },
        ],
      },
    ],
  },
  {
    path: 'esqueci-senha',
    canActivate: [somenteVisitante],
    title: 'Esqueci a senha | Espaço',
    loadComponent: () => import('./paginas/senha/esqueci-senha').then((m) => m.EsqueciSenha),
  },
  {
    // Sem o guard de visitante: o link do e-mail também precisa abrir para quem está logado em outro usuário.
    path: 'redefinir-senha',
    title: 'Nova senha | Espaço',
    loadComponent: () => import('./paginas/senha/redefinir-senha').then((m) => m.RedefinirSenha),
  },
  {
    // Painel do massagista: o dono envia este endereço com a senha provisória.
    path: 'massagista',
    children: [
      {
        path: 'login',
        canActivate: [somenteVisitante],
        data: { area: 'massagista' },
        title: 'Entrar | Painel do massagista',
        loadComponent: () => import('./paginas/login/login').then((m) => m.Login),
      },
      {
        path: '',
        pathMatch: 'full',
        canActivate: [exigeMassagista],
        title: 'Minha agenda | Painel do massagista',
        loadComponent: () => import('./paginas/massagista/painel-massagista').then((m) => m.PainelMassagista),
      },
    ],
  },
  {
    // Primeiro acesso com a senha provisória (gerada pelo administrador ou pelo dono).
    path: 'trocar-senha',
    canActivate: [exigeTrocaSenha],
    title: 'Crie sua senha | Espaço',
    loadComponent: () => import('./paginas/senha/trocar-senha').then((m) => m.TrocarSenha),
  },
  {
    path: '',
    canActivate: [exigeLogin],
    loadComponent: () => import('./layout/shell').then((m) => m.Shell),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'agenda' },
      {
        path: 'agenda',
        title: 'Agenda do dia | Espaço',
        loadComponent: () => import('./paginas/agenda/agenda').then((m) => m.Agenda),
      },
      {
        path: 'clientes',
        title: 'Clientes | Espaço',
        loadComponent: () => import('./paginas/clientes/clientes').then((m) => m.Clientes),
      },
      {
        path: 'financeiro',
        loadComponent: () => import('./paginas/financeiro/financeiro').then((m) => m.Financeiro),
        children: [
          {
            path: '',
            pathMatch: 'full',
            redirectTo: () => (inject(AuthService).sessao()?.usuario.perfil === 'massagista' ? 'comissoes' : 'caixa'),
          },
          {
            path: 'caixa',
            canActivate: [exigePerfil('dono', 'recepcao')],
            title: 'Caixa | Financeiro',
            loadComponent: () => import('./paginas/financeiro/caixa').then((m) => m.Caixa),
          },
          {
            path: 'comissoes',
            title: 'Comissões | Financeiro',
            loadComponent: () => import('./paginas/financeiro/comissoes').then((m) => m.Comissoes),
          },
          {
            path: 'despesas',
            canActivate: [exigePerfil('dono')],
            title: 'Despesas | Financeiro',
            loadComponent: () => import('./paginas/financeiro/despesas').then((m) => m.Despesas),
          },
        ],
      },
      {
        path: 'relatorios',
        canActivate: [exigePerfil('dono')],
        title: 'Relatórios | Espaço',
        loadComponent: () => import('./paginas/relatorios/relatorios').then((m) => m.Relatorios),
      },
      {
        // Mensalidade do sistema: faturas pagas, a próxima e o pagamento por Pix (aberta pelo farol do menu).
        path: 'assinatura',
        canActivate: [exigePerfil('dono')],
        title: 'Minha assinatura | Espaço',
        loadComponent: () => import('./paginas/assinatura/assinatura').then((m) => m.MinhaAssinatura),
      },
      {
        path: 'configuracoes',
        loadComponent: () => import('./paginas/configuracoes/configuracoes').then((m) => m.Configuracoes),
        children: [
          { path: '', pathMatch: 'full', redirectTo: 'servicos' },
          {
            path: 'servicos',
            title: 'Serviços | Configurações',
            loadComponent: () => import('./paginas/configuracoes/servicos/servicos').then((m) => m.Servicos),
          },
          {
            path: 'massagistas',
            title: 'Massagistas | Configurações',
            loadComponent: () => import('./paginas/configuracoes/massagistas/massagistas').then((m) => m.Massagistas),
          },
          {
            path: 'massagistas/:id',
            title: 'Massagista | Configurações',
            loadComponent: () => import('./paginas/configuracoes/massagistas/massagista').then((m) => m.Massagista),
          },
          {
            path: 'produtos',
            title: 'Produtos | Configurações',
            loadComponent: () => import('./paginas/configuracoes/produtos/produtos').then((m) => m.Produtos),
          },
          {
            path: 'espaco',
            canActivate: [exigePerfil('dono')],
            title: 'Espaço e página | Configurações',
            loadComponent: () => import('./paginas/configuracoes/espaco').then((m) => m.DadosEspaco),
          },
          {
            path: 'whatsapp',
            canActivate: [exigePerfil('dono')],
            title: 'WhatsApp | Configurações',
            loadComponent: () => import('./paginas/configuracoes/whatsapp').then((m) => m.ConfigWhatsappPagina),
          },
        ],
      },
      // Endereços antigos
      { path: 'painel', redirectTo: 'agenda' },
      { path: 'cadastro', redirectTo: 'agenda' },
      { path: 'servicos', redirectTo: 'configuracoes/servicos' },
      { path: 'massagistas', redirectTo: 'configuracoes/massagistas' },
    ],
  },
  { path: '**', redirectTo: 'agenda' },
];
