#!/bin/bash
# Primeira instalação de um SaaS novo na HostGator, tomando a Barbearia (já no ar) como modelo.
# Rodar UMA vez no Terminal do cPanel (ou SSH), ANTES da primeira publicação pelo GitHub Actions:
#
#   bash primeira-instalacao.sh massagista
#
# O que faz: cria o banco MySQL e dá acesso ao mesmo usuário da Barbearia; cria as pastas (storage e
# bootstrap/cache, que a publicação nunca envia); monta o .env a partir do da Barbearia (APP_KEY novo, banco,
# endereços e nome); copia index.php e .htaccess públicos da Barbearia com os caminhos do sistema novo;
# cria o link storage e o cron do schedule:run. Pode ser rodado de novo: o que já existe não é sobrescrito.
set -euo pipefail

SISTEMA="${1:?Informe o nome do sistema, ex.: bash primeira-instalacao.sh massagista}"
MODELO="${2:-barbearia}"
NOME="$(echo "${SISTEMA:0:1}" | tr '[:lower:]' '[:upper:]')${SISTEMA:1}"

CASA=/home4/adri0667
DOMINIO=app.rossum.com.br
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
DIR_SISTEMA=$CASA/saas/$SISTEMA
DIR_PUBLICO=$CASA/$DOMINIO/saas/$SISTEMA
ENV_MODELO=$CASA/saas/$MODELO/.env
PUB_MODELO=$CASA/$DOMINIO/saas/$MODELO
BANCO=adri0667_$SISTEMA

[ -f "$ENV_MODELO" ] || { echo "Não achei $ENV_MODELO (sistema modelo)."; exit 1; }

# Valor de uma chave do .env, sem aspas e sem espaços ou comentário depois dele
valor() { grep -E "^$1=" "$ENV_MODELO" | head -1 | cut -d= -f2- | sed -E "s/^\"([^\"]*)\".*/\1/; s/^'([^']*)'.*/\1/; s/[[:space:]]+#.*$//; s/[[:space:]]+$//"; }
USUARIO_BANCO=$(valor DB_USERNAME)

echo "== 1. Banco MySQL $BANCO (usuário $USUARIO_BANCO)"
if uapi Mysql list_databases | grep -q "database: $BANCO\$"; then
  echo "   já existe"
else
  # O uapi recebe o nome sem o prefixo da conta
  uapi Mysql create_database name="$BANCO" | grep -E "status|errors" | head -3 || true
fi
uapi Mysql set_privileges_on_database user="$USUARIO_BANCO" database="$BANCO" privileges='ALL PRIVILEGES' \
  | grep -E "status|errors" | head -3 || true

echo "== 2. Pastas"
mkdir -p "$DIR_SISTEMA/bootstrap/cache" "$DIR_SISTEMA/storage/logs" \
  "$DIR_SISTEMA/storage/app/public" "$DIR_SISTEMA/storage/app/private" \
  "$DIR_SISTEMA/storage/framework/cache/data" "$DIR_SISTEMA/storage/framework/sessions" \
  "$DIR_SISTEMA/storage/framework/views" "$DIR_PUBLICO/painel"
chmod 755 "$DIR_SISTEMA" "$DIR_PUBLICO"

echo "== 3. .env"
if [ -f "$DIR_SISTEMA/.env" ]; then
  echo "   já existe, não mexi"
else
  CHAVE="base64:$($PHP -r 'echo base64_encode(random_bytes(32));')"
  sed -e "s#^APP_NAME=.*#APP_NAME=\"$NOME\"#" \
      -e "s#^APP_KEY=.*#APP_KEY=$CHAVE#" \
      -e "s#^APP_URL=.*#APP_URL=https://$DOMINIO/saas/$SISTEMA#" \
      -e "s#^DB_DATABASE=.*#DB_DATABASE=$BANCO#" \
      -e "s#^FRONTEND_URL=.*#FRONTEND_URL=https://$DOMINIO#" \
      -e "s#^PAINEL_URL=.*#PAINEL_URL=https://$DOMINIO/saas/$SISTEMA/painel#" \
      -e "s#^MAIL_FROM_NAME=.*#MAIL_FROM_NAME=\"$NOME\"#" \
      -e "s#^WHATSAPP_DRIVER=.*#WHATSAPP_DRIVER=log#" \
      -e "s#^WHATSAPP_VERIFY_TOKEN=.*#WHATSAPP_VERIFY_TOKEN=$($PHP -r 'echo bin2hex(random_bytes(16));')#" \
      -e "s#saas/$MODELO#saas/$SISTEMA#g" \
      "$ENV_MODELO" > "$DIR_SISTEMA/.env"
  chmod 600 "$DIR_SISTEMA/.env"
  echo "   criado (copiado de $MODELO; confira e-mail, PIX_* e PLATAFORMA_*)"
fi

echo "== 4. index.php e .htaccess públicos"
for arq in index.php .htaccess; do
  if [ -f "$DIR_PUBLICO/$arq" ]; then
    echo "   $arq já existe, não mexi"
  else
    sed "s#saas/$MODELO#saas/$SISTEMA#g" "$PUB_MODELO/$arq" > "$DIR_PUBLICO/$arq"
    chmod 644 "$DIR_PUBLICO/$arq"
    echo "   $arq criado"
  fi
done
grep -n "saas/" "$DIR_PUBLICO/index.php" "$DIR_PUBLICO/.htaccess" | sed 's/^/   /'

echo "== 5. Link storage"
[ -e "$DIR_PUBLICO/storage" ] || ln -s "$DIR_SISTEMA/storage/app/public" "$DIR_PUBLICO/storage"
ls -l "$DIR_PUBLICO/storage" | sed 's/^/   /'

echo "== 6. Cron do schedule:run (a cada minuto)"
LINHA="* * * * * $PHP $DIR_SISTEMA/artisan schedule:run > /dev/null 2>&1"
if crontab -l 2>/dev/null | grep -qF "$DIR_SISTEMA/artisan schedule:run"; then
  echo "   já existe"
else
  (crontab -l 2>/dev/null; echo "$LINHA") | crontab -
  echo "   criado"
fi

echo
echo "Pronto. Agora rode a publicação no GitHub (Actions › Publicar na HostGator › Run workflow)."
echo "Depois dela: cd $DIR_SISTEMA && $PHP artisan admin:criar SEU@EMAIL \"Seu Nome\""
echo "E confira: https://$DOMINIO/saas/$SISTEMA/up"
