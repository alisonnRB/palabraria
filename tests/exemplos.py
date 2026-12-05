#!/usr/bin/env python3
"""Confere o ExemplosSeeder. Argumento: "com" (depois de popular) ou "sem" (depois de remover)."""
import json
import os
import sys
import urllib.error
import urllib.request

BASE = f"http://localhost:{os.environ.get('PORTA', '18080')}"
modo = sys.argv[1]


def pedir(caminho, corpo=None):
    req = urllib.request.Request(BASE + caminho, data=json.dumps(corpo).encode() if corpo else None,
                                 headers={"X-Requested-With": "palabraria", "Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.read()


def confere(nome, ok, extra=""):
    print(("  ok   " if ok else "  FALHOU ") + nome + ("" if ok else f"  -> {extra}"))
    if not ok:
        sys.exit(1)


pagina1 = json.loads(pedir("/api/palavras")[1])
montanha = json.loads(pedir("/api/palavras?busca=montanha")[1])["itens"]
login = pedir("/api/sessao", {"user": "exemplo.turma", "senha": os.environ.get("EXEMPLOS_SENHA", "exemplo somente teste 3")})[0]

if modo == "com":
    pagina2 = json.loads(pedir("/api/palavras?inicio=12")[1])
    total = len(pagina1["itens"]) + len(pagina2["itens"])
    confere("14 palavras publicadas, sem duplicar, em duas páginas", total == 14 and pagina1["temMais"], total)
    confere("exemplo tem imagem acessível", montanha and pedir("/uploads/" + montanha[0]["imagem1"])[0] == 200, montanha)
    confere("conta de exemplo entra", login == 200, login)
else:
    confere("palavras de exemplo removidas", montanha == [], montanha)
    confere("contas de exemplo removidas", login == 401, login)
