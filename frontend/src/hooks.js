import { useCallback, useEffect, useRef, useState } from 'react';

import { api } from './api.js';

/** Carrega um recurso da API; recarrega quando o caminho muda. */
export function useRecurso(caminho) {
    const [estado, setEstado] = useState({ caminho, dados: null, erro: '' });
    const [versao, setVersao] = useState(0);

    useEffect(() => {
        const controle = new AbortController();
        api(caminho, { signal: controle.signal })
            .then((dados) => setEstado({ caminho, dados, erro: '' }))
            .catch((e) => {
                if (e.name !== 'AbortError') setEstado({ caminho, dados: null, erro: e.message });
            });
        return () => controle.abort();
    }, [caminho, versao]);

    const recarregar = useCallback(() => setVersao((v) => v + 1), []);
    const atual = estado.caminho === caminho;

    return { dados: atual ? estado.dados : null, erro: atual ? estado.erro : '', recarregar };
}

/** Busca paginada com carregamento automático ao chegar no fim da lista. */
export function useBuscaPaginada(base, termo) {
    const [estado, setEstado] = useState({ itens: [], temMais: false, carregando: true, erro: '' });
    const controle = useRef(null);
    const sentinela = useRef(null);

    const carregar = useCallback(
        async (inicio) => {
            controle.current?.abort();
            controle.current = new AbortController();
            setEstado((e) => ({ ...e, itens: inicio ? e.itens : [], temMais: false, carregando: true, erro: '' }));
            try {
                const parametros = new URLSearchParams({ busca: termo, inicio });
                const r = await api(`${base}?${parametros}`, { signal: controle.current.signal });
                setEstado((e) => ({
                    itens: inicio ? [...e.itens, ...r.itens] : r.itens,
                    temMais: r.temMais,
                    carregando: false,
                    erro: '',
                }));
            } catch (erro) {
                if (erro.name !== 'AbortError') {
                    setEstado((e) => ({ ...e, carregando: false, erro: erro.message }));
                }
            }
        },
        [base, termo],
    );

    useEffect(() => {
        const espera = setTimeout(() => carregar(0), 300);
        return () => {
            clearTimeout(espera);
            controle.current?.abort();
        };
    }, [carregar]);

    useEffect(() => {
        if (!estado.temMais || !sentinela.current) return undefined;
        const observador = new IntersectionObserver(([entrada]) => {
            if (entrada.isIntersecting) {
                observador.disconnect();
                carregar(estado.itens.length);
            }
        }, { rootMargin: '300px' });
        observador.observe(sentinela.current);
        return () => observador.disconnect();
    }, [estado.temMais, estado.itens.length, carregar]);

    return { ...estado, sentinela };
}
