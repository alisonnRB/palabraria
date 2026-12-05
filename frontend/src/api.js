export const EVENTO_SESSAO_EXPIRADA = 'palabraria:sessao-expirada';

/**
 * Chamada à API. A sessão vai num cookie HttpOnly, fora do alcance do JavaScript.
 * O cabeçalho X-Requested-With é exigido pelo servidor como proteção contra CSRF.
 */
export async function api(caminho, { metodo = 'GET', corpo, signal } = {}) {
    const formulario = corpo instanceof FormData;
    const headers = { 'X-Requested-With': 'palabraria' };
    if (corpo && !formulario) headers['Content-Type'] = 'application/json';

    let resposta;
    try {
        resposta = await fetch(`/api/${caminho}`, {
            method: metodo,
            headers,
            body: corpo && !formulario ? JSON.stringify(corpo) : corpo,
            credentials: 'same-origin',
            signal,
        });
    } catch (erro) {
        if (erro.name === 'AbortError') throw erro;
        throw new Error('Sem conexão com o servidor.');
    }

    const dados = await resposta.json().catch(() => null);
    if (!resposta.ok) {
        if (resposta.status === 401 && caminho !== 'sessao') {
            window.dispatchEvent(new Event(EVENTO_SESSAO_EXPIRADA));
        }
        const erro = new Error(
            dados?.erro ?? (resposta.status === 413 ? 'Os arquivos enviados são grandes demais.' : 'Algo deu errado.'),
        );
        erro.status = resposta.status;
        throw erro;
    }

    return dados;
}

export const urlImagem = (nome) => `/uploads/${encodeURIComponent(nome)}`;
