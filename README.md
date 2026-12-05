<div align="center">

# 📖 Palabraria

**Dicionário ilustrado de espanhol construído em colaboração: alunos cadastram palavras com imagens e professores revisam antes de publicar.**

![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP_8.5-777BB4?style=flat-square&logo=php&logoColor=white)
![React](https://img.shields.io/badge/React_19-20232A?style=flat-square&logo=react&logoColor=61DAFB)
![Vite](https://img.shields.io/badge/Vite-646CFF?style=flat-square&logo=vite&logoColor=white)
![Sass](https://img.shields.io/badge/Sass-CC6699?style=flat-square&logo=sass&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?style=flat-square&logo=mariadb&logoColor=white)
![Caddy](https://img.shields.io/badge/Caddy_(HTTPS_automático)-1F88C0?style=flat-square&logo=caddy&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=flat-square&logo=docker&logoColor=white)

</div>

---

## 🎯 Propósito

Aprender vocabulário de uma língua estrangeira fica mais fácil quando a palavra vem acompanhada de imagem, tradução e exemplos de uso. O **Palabraria** é um dicionário de espanhol **livre, ilustrado e colaborativo**: as próprias turmas constroem o conteúdo, cadastrando palavras como atividade de aula, e professores e bolsistas revisam cada entrada antes de ela ir ao ar.

Assim, os alunos aprendem enquanto produzem, e o dicionário cresce com qualidade garantida pela moderação. O sistema foi pensado para ser adotado por várias escolas e instituições.

## ✨ Funcionalidades

- **Busca pública** de palavras por termo, tradução ou descrição.
- **Verbete ilustrado** com tradução, descrição, classificação gramatical, transcrição, expressões de uso e até 6 imagens.
- **Fluxo de moderação**: palavras enviadas por turmas ficam pendentes até um moderador revisar, editar, aprovar ou apagar.
- **Quatro perfis de acesso** (visitante, instituição, moderador e administrador), com permissões bem definidas.
- **Gestão de usuários** e "Minha conta" com troca de senha.
- **Comandos de manutenção**: redefinir senha, criar e remover dados de exemplo.
- **Migração da versão antiga** com aproveitamento das contas e senhas existentes.

## 🔐 Permissões

| Ação | Visitante | Instituição | Moderador | Admin |
|---|:-:|:-:|:-:|:-:|
| Buscar e ver palavras publicadas | ✓ | ✓ | ✓ | ✓ |
| Cadastrar palavra | | vai para revisão | publica | publica |
| Revisar, alterar, aprovar e apagar | | | ✓ | ✓ |
| Ver usuários | | só a própria conta | ✓ | ✓ |
| Criar usuários | | | só instituição | qualquer tipo |
| Excluir usuários | | | só instituição | moderador e instituição |

## 💡 Destaques técnicos

- **Reescrita de um sistema legado**: a versão antiga foi substituída por uma API Laravel em MVC e um front-end React, com **migrations que adaptam as tabelas importadas** e **atualização transparente do hash das senhas** no primeiro login.
- **Segurança levada a sério**:
  - sessão em cookie `HttpOnly` e `SameSite=Strict` (com `Secure` e prefixo `__Host-` em HTTPS); o servidor guarda só o hash do identificador;
  - sessões expiram após 2 h sem uso ou 12 h no total e são revogadas ao sair, trocar a senha ou excluir a conta;
  - senhas com **Argon2id**, mínimo de 10 caracteres e recusa das mais óbvias;
  - **limite de tentativas de login** por usuário, por endereço e combinado;
  - mensagem de erro igual para usuário inexistente e senha errada (evita enumeração de contas);
  - proteção contra **CSRF**, middleware de mesma origem e **CSP** restritiva;
  - imagens enviadas sempre decodificadas e regravadas em **WebP**, com nome gerado pelo servidor.
- **Autorização com Policies** do Laravel e validação com Form Requests; respostas padronizadas com API Resources.
- **Busca segura**: curingas do `LIKE` digitados pelo usuário são escapados e tratados como texto.
- **Infra pronta para produção**: Docker Compose com três serviços (`web`, `api`, `db`), banco sem acesso externo, **HTTPS automático com Caddy** e script que gera o `.env` com senhas aleatórias.
- **Testes de ponta a ponta** de login, permissões e uploads, rodando numa cópia isolada do ambiente.

## 🛠️ Stack

| Camada | Tecnologias |
|---|---|
| Back-end | Laravel 13, PHP 8.5 (MVC, Eloquent, Policies, Form Requests, API Resources) |
| Front-end | React 19, Vite, Sass |
| Banco de dados | MariaDB |
| Servidor web | Caddy (proxy reverso e certificados HTTPS automáticos) |
| Infra | Docker, Docker Compose |

## 🚀 Como executar

É preciso apenas do Docker com o Compose.

```sh
./configurar.sh              # cria o .env com senhas aleatórias
docker compose up -d --build
```

Acesse <http://localhost:8080>. O usuário e a senha do primeiro administrador estão no arquivo `.env`. **Troque a senha em "Minha conta" (clique no seu nome) logo no primeiro acesso.**

### Dados de exemplo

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

### Parar

`docker compose down`. Os dados continuam guardados nos volumes. **`docker compose down -v` apaga o banco e as imagens.**

### Desenvolvimento e testes

Com o Compose no ar, `cd frontend && npm install && npm run dev` abre a interface com recarga automática (Node 22.22 ou mais novo). Mudanças no PHP exigem `docker compose up -d --build api`.

Testes (sobem uma cópia isolada, sem tocar nos seus dados): `./tests/rodar.sh`

## 🌐 Colocar no ar

Por padrão o site responde só na própria máquina, porque em HTTP as senhas trafegam sem criptografia. Para publicar, aponte um domínio para o servidor e ajuste o `.env`:

```sh
SITE_ADDRESS=dicionario.suaescola.br
BIND_ADDRESS=0.0.0.0
HTTP_PORT=80
HTTPS_PORT=443
```

Depois, `docker compose up -d`. O certificado HTTPS é obtido e renovado automaticamente.

Se já houver outro proxy fazendo o HTTPS na frente, defina `COOKIE_SECURE=true`. Nesse arranjo o limite de tentativas enxerga o endereço do proxy para todo mundo; ajuste-o antes de usar assim.

<details>
<summary><strong>Trazer os dados da versão antiga</strong></summary>

Faça isto **antes da primeira inicialização** (com o banco ainda vazio):

```sh
./configurar.sh
docker compose up -d --wait db
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < meu-dump.sql
docker compose up -d --build --wait
docker compose cp /caminho/do/htdocs/src/drawble/palavras/. api:/var/uploads/
```

As migrations ajustam as tabelas importadas na inicialização. As contas e senhas antigas continuam valendo (o hash é atualizado no primeiro login). A versão antiga aceitava qualquer extensão de arquivo no envio de imagens: confira se a pasta antiga contém só imagens antes de copiar.

</details>

<details>
<summary><strong>Manutenção</strong></summary>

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

</details>

## 📁 Estrutura

| Pasta | Conteúdo |
|---|---|
| `frontend/` | React 19 + Vite + Sass, servido pelo Caddy (`Caddyfile`) |
| `backend/` | API em Laravel 13 (PHP 8.5), em MVC: models Eloquent, controllers, migrations e seeders ([detalhes](backend/README.md)) |
| `tests/` | Teste de ponta a ponta de login, permissões e uploads |

## 🗺️ Próximos passos

- Verificação em duas etapas e troca de senha obrigatória no primeiro acesso.
- Bloquear o acesso direto às imagens de palavras que ainda estão em revisão.

## 👤 Autor

Desenvolvido por **Álison De Rozado Batista**.

[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/alisonrbatista/)
[![Portfólio](https://img.shields.io/badge/Portf%C3%B3lio-111111?style=flat-square&logo=vercel&logoColor=white)](https://new-portifolio-iota.vercel.app)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/alisonnRB)
