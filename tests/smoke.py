#!/usr/bin/env python3
"""Teste de ponta a ponta (login, permissões e uploads) contra uma pilha descartável.

Use tests/rodar.sh: este teste cria e apaga dados, não rode contra o banco de verdade.
"""
import http.client
import json
import os
import struct
import sys
import uuid
import zlib

HOST, PORTA = "localhost", int(os.environ.get("PORTA", "18080"))
ADMIN, SENHA_ADMIN = "admin", os.environ["ADMIN_PASSWORD"]
SENHA = "uma frase bem comprida 42"
falhas = 0


def confere(nome, condicao, extra=""):
    global falhas
    falhas += 0 if condicao else 1
    print(("  ok   " if condicao else "  FALHOU ") + nome + ("" if condicao else f"  -> {extra}"))


class Cliente:
    def __init__(self):
        self.cookie = None

    def pedir(self, metodo, caminho, corpo=None, arquivos=None, cabecalhos=None, csrf=True):
        h = {"X-Requested-With": "palabraria"} if csrf else {}
        h.update(cabecalhos or {})
        if self.cookie:
            h["Cookie"] = self.cookie
        dados = None
        if arquivos is not None:
            limite = uuid.uuid4().hex
            partes = []
            for nome, valor in (corpo or {}).items():
                partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="{nome}"\r\n\r\n{valor}\r\n'.encode())
            for campo, (nome, conteudo) in arquivos.items():
                partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="{campo}"; filename="{nome}"\r\n'
                              f'Content-Type: image/png\r\n\r\n'.encode() + conteudo + b"\r\n")
            dados = b"".join(partes) + f"--{limite}--\r\n".encode()
            h["Content-Type"] = f"multipart/form-data; boundary={limite}"
        elif corpo is not None:
            dados = json.dumps(corpo).encode()
            h["Content-Type"] = "application/json"
        con = http.client.HTTPConnection(HOST, PORTA, timeout=30)
        con.request(metodo, caminho, dados, h)
        r = con.getresponse()
        bruto = r.read()
        self.cabecalhos = {k.lower(): v for k, v in r.getheaders()}
        novo = self.cabecalhos.get("set-cookie")
        if novo:
            par = novo.split(";")[0]
            self.cookie = par if par.split("=", 1)[1] not in ("", "deleted") else None
        try:
            return r.status, json.loads(bruto)
        except ValueError:
            return r.status, bruto

    def entrar(self, user, senha):
        return self.pedir("POST", "/api/sessao", {"user": user, "senha": senha})


def png(extra=b""):
    def bloco(tipo, dados):
        return struct.pack(">I", len(dados)) + tipo + dados + struct.pack(">I", zlib.crc32(tipo + dados))
    linhas = b"".join(b"\x00" + b"\xf2\xb8\x07" * 40 for _ in range(30))
    return (b"\x89PNG\r\n\x1a\n" + bloco(b"IHDR", struct.pack(">IIBBBBB", 40, 30, 8, 2, 0, 0, 0))
            + bloco(b"IDAT", zlib.compress(linhas)) + bloco(b"IEND", b"") + extra)


anon, admin, mod, aluno = Cliente(), Cliente(), Cliente(), Cliente()

print("Cabeçalhos e rotas")
s, _ = anon.pedir("GET", "/")
confere("página inicial", s == 200, s)
confere("CSP restritiva", "default-src 'self'" in anon.cabecalhos.get("content-security-policy", ""))
confere("sem cabeçalho Server", "server" not in anon.cabecalhos, anon.cabecalhos.get("server"))
s, r = anon.pedir("GET", "/api/sessao")
confere("visitante sem sessão", s == 200 and r["usuario"] is None, r)
confere("sem CORS aberto", "access-control-allow-origin" not in anon.cabecalhos)
s, r = anon.pedir("GET", "/database/schema.sql")
confere("fontes do backend não são servidas", b"CREATE TABLE" not in (r if isinstance(r, bytes) else b""))

print("Login")
s, _ = anon.pedir("POST", "/api/sessao", {"user": ADMIN, "senha": SENHA_ADMIN}, csrf=False)
confere("sem cabeçalho anti-CSRF é recusado", s == 403, s)
s, _ = anon.pedir("POST", "/api/sessao", {"user": ADMIN, "senha": SENHA_ADMIN}, cabecalhos={"Origin": "http://mal.example"})
confere("origem estranha é recusada", s == 403, s)
s1, r1 = anon.entrar(ADMIN, "senha errada aqui")
s2, r2 = anon.entrar("nao-existe", "senha errada aqui")
confere("erro genérico (não revela se a conta existe)", s1 == s2 == 401 and r1 == r2, (r1, r2))
s, r = admin.pedir("POST", "/api/sessao", {"user": ADMIN, "senha": SENHA_ADMIN}, cabecalhos={"Origin": f"http://{HOST}:{PORTA}"})
confere("admin entra", s == 200 and r["usuario"]["tipo"] == "admin", (s, r))
flags = admin.cabecalhos.get("set-cookie", "").lower()
confere("cookie HttpOnly + SameSite=Strict", "httponly" in flags and "samesite=strict" in flags, flags)
confere("resposta não expõe token", set(r) == {"usuario"}, r)

print("Usuários")
for nome, tipo in (("moderadora", "moderador"), ("aluno1", "instituicao")):
    s, r = admin.pedir("POST", "/api/usuarios", {"user": nome, "senha": SENHA, "tipo": tipo})
    confere(f"cria {tipo}", s == 200, r)
s, _ = admin.pedir("POST", "/api/usuarios", {"user": "fraco", "senha": "12345", "tipo": "instituicao"})
confere("senha curta recusada", s == 422, s)
s, r = admin.pedir("POST", "/api/usuarios", {"user": "x"})
confere("erro de validação em português", s == 422 and ("Preencha" in r["erro"] or "usuário" in r["erro"]), r)
s, _ = admin.pedir("POST", "/api/usuarios", {"user": "ALUNO1", "senha": SENHA, "tipo": "instituicao"})
confere("usuário duplicado recusado", s == 409, s)
confere("mod entra", mod.entrar("moderadora", SENHA)[0] == 200)
confere("aluno entra", aluno.entrar("aluno1", SENHA)[0] == 200)
s, usuarios = admin.pedir("GET", "/api/usuarios")
ids = {u["user"]: u["id"] for u in usuarios}
confere("lista não traz hash de senha", all(set(u) == {"id", "user", "tipo"} for u in usuarios), usuarios)
confere("visitante não lista usuários", anon.pedir("GET", "/api/usuarios")[0] == 401)
confere("aluno não lista usuários", aluno.pedir("GET", "/api/usuarios")[0] == 403)
confere("aluno não vê outra conta", aluno.pedir("GET", f"/api/usuarios/{ids['admin']}")[0] == 403)
confere("aluno vê a própria conta", aluno.pedir("GET", f"/api/usuarios/{ids['aluno1']}")[0] == 200)
confere("mod não cria admin", mod.pedir("POST", "/api/usuarios", {"user": "outro", "senha": SENHA, "tipo": "admin"})[0] == 403)
confere("mod não exclui admin", mod.pedir("DELETE", f"/api/usuarios/{ids['admin']}")[0] == 403)

print("Palavras e uploads")
campos = {"palavra": "piña", "traducao": "abacaxi", "descricao": "Fruta <tropical>"}
s, r = anon.pedir("GET", "/api/palavras/999999")
confere("404 sem detalhes internos", s == 404 and set(r) == {"erro"} and "Model" not in r["erro"], r)
confere("visitante não cadastra", anon.pedir("POST", "/api/palavras", campos, arquivos={})[0] == 401)
s, r = aluno.pedir("POST", "/api/palavras", campos, arquivos={"imagem1": ("shell.php", b"<?php system($_GET[1]); ?>")})
confere("script disfarçado de imagem é recusado", s == 422, (s, r))
s, r = aluno.pedir("POST", "/api/palavras", campos, arquivos={"imagem1": ("shell.php", png(b"<?php echo 'x'; ?>"))})
confere("aluno cadastra na fila de moderação", s == 200 and r["fila"] == "pendentes", (s, r))
pid = r["id"]
confere("pendente não aparece na busca pública", anon.pedir("GET", "/api/palavras")[1]["itens"] == [])
confere("visitante não vê a fila", anon.pedir("GET", "/api/moderacao/pendentes")[0] == 401)
confere("aluno não vê a fila", aluno.pedir("GET", "/api/moderacao/pendentes")[0] == 403)
confere("aluno não aprova", aluno.pedir("POST", f"/api/moderacao/pendentes/{pid}/aprovar")[0] == 403)
confere("aluno não apaga", aluno.pedir("DELETE", f"/api/moderacao/pendentes/{pid}")[0] == 403)
s, p = mod.pedir("GET", f"/api/moderacao/pendentes/{pid}")
imagem = p["imagem1"]
confere("nome da imagem é do servidor (.webp)", imagem.endswith(".webp") and "shell" not in imagem, imagem)
s, conteudo = anon.pedir("GET", f"/uploads/{imagem}")
confere("imagem servida e regravada (sem código embutido)", s == 200 and conteudo[8:12] == b"WEBP" and b"<?php" not in conteudo, s)
confere("existe() detecta duplicada", aluno.pedir("GET", "/api/palavras/existe?palavra=pi%C3%B1a")[1]["existe"] is True)
s, r = mod.pedir("POST", f"/api/moderacao/pendentes/{pid}/aprovar")
confere("moderador aprova", s == 200, (s, r))
novo = r["id"]
s, r = anon.pedir("GET", "/api/palavras?busca=abaca")
confere("aprovada aparece na busca", [i["id"] for i in r["itens"]] == [novo], r)
confere("curingas do LIKE são literais", anon.pedir("GET", "/api/palavras?busca=%25")[1]["itens"] == [])
s, r = anon.pedir("GET", "/api/palavras?busca=%27%20OR%201%3D1%20--%20")
confere("injeção na busca não funciona", s == 200 and r["itens"] == [], r)
s, r = mod.pedir("POST", f"/api/moderacao/publicadas/{novo}",
                 {"traducao": "ananás", "id = id; --": "x"}, arquivos={"imagem1": ("a.png", png()), "tipo=1": ("a.png", png())})
confere("altera texto e imagem; campos desconhecidos ignorados", s == 200, (s, r))
s, p = anon.pedir("GET", f"/api/palavras/{novo}")
confere("alteração salva e demais campos preservados", p["traducao"] == "ananás" and p["palavra"] == "piña" and p["imagem1"] != imagem, p)
confere("imagem antiga removida", anon.pedir("GET", f"/uploads/{imagem}")[0] == 404)
confere("moderador apaga", mod.pedir("DELETE", f"/api/moderacao/publicadas/{novo}")[0] == 200)
confere("imagem apagada junto", anon.pedir("GET", f"/uploads/{p['imagem1']}")[0] == 404)

print("Sessões")
outro = Cliente()
outro.entrar("aluno1", SENHA)
s, _ = aluno.pedir("POST", "/api/conta/senha", {"atual": "errada", "nova": "outra frase longa 99"})
confere("troca exige a senha atual", s == 422, s)
antigo = aluno.cookie
s, r = aluno.pedir("POST", "/api/conta/senha", {"atual": SENHA, "nova": "outra frase longa 99"})
confere("troca a senha", s == 200, (s, r))
velho = Cliente()
velho.cookie = antigo
confere("identificador antigo da sessão deixa de valer", velho.pedir("GET", "/api/sessao")[1]["usuario"] is None)
confere("quem trocou continua conectado", aluno.pedir("GET", "/api/sessao")[1]["usuario"] is not None)
confere("outros aparelhos são desconectados", outro.pedir("GET", "/api/sessao")[1]["usuario"] is None)
guardado = mod.cookie
confere("logout", mod.pedir("DELETE", "/api/sessao")[0] == 200)
mod.cookie = guardado
confere("cookie antigo não vale depois do logout", mod.pedir("GET", "/api/usuarios")[0] == 401)
confere("admin exclui aluno", admin.pedir("DELETE", f"/api/usuarios/{ids['aluno1']}")[0] == 200)
confere("sessão do excluído morre na hora", aluno.pedir("GET", "/api/sessao")[1]["usuario"] is None)

print("Força bruta")
alvo = Cliente()
codigos = [alvo.entrar(n, "chute errado " + str(i))[0] for i, n in enumerate(["moderadora", "Moderadora", "moderadorá", "moderadora", "MODERADORA"])]
confere("cinco erros respondem 401", codigos == [401] * 5, codigos)
s, _ = alvo.entrar("moderadora", SENHA)
confere("depois disso bloqueia, mesmo com a senha certa", s == 429, s)
confere("informa quando tentar de novo", "retry-after" in alvo.cabecalhos)

print(f"\n{falhas} falha(s)")
sys.exit(1 if falhas else 0)
