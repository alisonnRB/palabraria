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
        const erro = new Error(dados?.erro ?? mensagemSemCorpo(resposta.status));
        erro.status = resposta.status;
        throw erro;
    }

    return dados;
}

export const urlImagem = (nome) => `/uploads/${encodeURIComponent(nome)}`;

/** Mensagem para respostas sem o JSON da API (vindas do proxy ou da hospedagem). */
function mensagemSemCorpo(status) {
    if (status === 413) return 'Os arquivos enviados são grandes demais.';
    // Em hospedagem gratuita o servidor "dorme" sem uso e leva até um minuto para voltar.
    if ([502, 503, 504].includes(status)) return 'O servidor está acordando. Tente de novo em alguns segundos.';
    return 'Algo deu errado.';
}
