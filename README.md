# Palabraria

Dicionário ilustrado de espanhol, construído em colaboração: alunos (contas do tipo *instituição*) cadastram palavras com imagens, e professores e bolsistas (*moderadores* e *administradores*) revisam antes de publicar.

## Como rodar

É preciso apenas do Docker com o Compose.

```sh
./configurar.sh              # cria o .env com senhas aleatórias
docker compose up -d --build
```

Acesse <http://localhost:8080>. O usuário e a senha do primeiro administrador estão no arquivo `.env`. **Troque a senha em "Minha conta" (clique no seu nome) logo no primeiro acesso.**

## Dados de exemplo

Cria 14 palavras publicadas, 4 aguardando moderação (todas com imagens) e três contas:

| Conta | Nível |
|---|---|
| `exemplo.professora` | moderador |
| `exemplo.bolsista` | moderador |
| `exemplo.turma` | instituição |

```sh
docker compose exec api php artisan db:seed --class=ExemplosSeeder --force
docker compose exec api php artisan exemplos:remover     # apaga contas, palavras e imagens de exemplo
```

A senha das três contas é a variável `EXEMPLOS_SENHA` do `.env`. Rodar de novo substitui os exemplos (inclusive o que tiver sido cadastrado por essas contas). **Remova-os antes de publicar o site.**

## Parar

`docker compose down`. Os dados continuam guardados nos volumes. **`docker compose down -v` apaga o banco e as imagens.**

## Colocar no ar

Por padrão o site responde só na própria máquina, porque em HTTP as senhas trafegam sem criptografia. Para publicar, aponte um domínio para o servidor e ajuste o `.env`:

```sh
SITE_ADDRESS=dicionario.suaescola.br
BIND_ADDRESS=0.0.0.0
HTTP_PORT=80
HTTPS_PORT=443
```

Depois, `docker compose up -d`. O certificado HTTPS é obtido e renovado automaticamente.

Se já houver outro proxy fazendo o HTTPS na frente, defina `COOKIE_SECURE=true`. Nesse arranjo o limite de tentativas enxerga o endereço do proxy para todo mundo; ajuste-o antes de usar assim.

## Trazer os dados da versão antiga

Faça isto **antes da primeira inicialização** (com o banco ainda vazio):

```sh
./configurar.sh
docker compose up -d --wait db
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < meu-dump.sql
docker compose up -d --build --wait
docker compose cp /caminho/do/htdocs/src/drawble/palavras/. api:/var/uploads/
```

As migrations ajustam as tabelas importadas na inicialização. As contas e senhas antigas continuam valendo (o hash é atualizado no primeiro login). A versão antiga aceitava qualquer extensão de arquivo no envio de imagens: confira se a pasta antiga contém só imagens antes de copiar.

## Manutenção

```sh
# esqueci a senha (gera uma nova e mostra no terminal)
docker compose exec api php artisan usuario:redefinir-senha admin

# cópia de segurança do banco e das imagens
docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > backup.sql
docker compose cp api:/var/uploads ./backup-imagens

# registros (inclui logins recusados)
docker compose logs -f api web

# atualizar as imagens base
docker compose build --pull && docker compose pull db && docker compose up -d
```

Não troque `DB_PASSWORD` no `.env` depois da primeira inicialização sem trocar também a senha dentro do banco.

## Organização

| Pasta | Conteúdo |
|---|---|
| `frontend/` | React 19 + Vite + Sass, servido pelo Caddy (`Caddyfile`) |
| `backend/` | API em Laravel 13 (PHP 8.5), em MVC: models Eloquent, controllers, migrations e seeders ([detalhes](backend/README.md)) |
| `tests/` | teste de ponta a ponta de login, permissões e uploads |

O Compose sobe três serviços: `web` (único com porta aberta), `api` e `db` (MariaDB, sem acesso externo).

## Permissões

| Ação | Visitante | Instituição | Moderador | Admin |
|---|:-:|:-:|:-:|:-:|
| Buscar e ver palavras publicadas | ✓ | ✓ | ✓ | ✓ |
| Cadastrar palavra | | vai para revisão | publica | publica |
| Revisar, alterar, aprovar e apagar | | | ✓ | ✓ |
| Ver usuários | | só a própria conta | ✓ | ✓ |
| Criar usuários | | | só instituição | qualquer tipo |
| Excluir usuários | | | só instituição | moderador e instituição |

## Segurança

- Sessão em cookie `HttpOnly` e `SameSite=Strict` (com `Secure` e prefixo `__Host-` em HTTPS); o servidor guarda só o hash do identificador.
- Sessões expiram após 2 h sem uso ou 12 h no total, e são revogadas ao sair, trocar a senha ou excluir a conta.
- Senhas com Argon2id, mínimo de 10 caracteres e recusa das mais óbvias.
- Limite de erros em 15 minutos: 5 por usuário e endereço, 30 por usuário, 50 por endereço.
- Mensagem de login igual para usuário inexistente e senha errada.
- Proteção contra CSRF e política de conteúdo (CSP) restritiva.
- Imagens enviadas são sempre decodificadas e regravadas em WebP, com nome gerado pelo servidor.

Ainda não há verificação em duas etapas nem troca de senha obrigatória no primeiro acesso.

Imagens de palavras ainda em revisão não aparecem no site, mas quem tiver o endereço exato do arquivo consegue abri-las.

## Desenvolvimento

Com o Compose no ar, `cd frontend && npm install && npm run dev` abre a interface com recarga automática (Node 22.22 ou mais novo). Mudanças no PHP exigem `docker compose up -d --build api`.

Testes (sobem uma cópia isolada, sem tocar nos seus dados): `./tests/rodar.sh`
