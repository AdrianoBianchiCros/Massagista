<?php

/*
 * Ajuste do barryvdh/laravel-dompdf (o resto vem da configuração do pacote).
 *
 * O pacote exige que a pasta "public" exista dentro do sistema. Na HostGator ela não existe: o conteúdo
 * público fica em app.rossum.com.br/saas/massagista e a publicação nunca cria saas/massagista/public.
 * Sem isto, gerar o contrato em PDF dava "Cannot resolve public path". O contrato não usa arquivos da
 * pasta pública, então qualquer pasta existente serve.
 */
return [

    'public_path' => is_dir(base_path('public')) ? base_path('public') : base_path(),

];
