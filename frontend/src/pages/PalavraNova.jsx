import { useEffect, useState } from 'react';
import { Link } from 'react-router';

import { api } from '../api.js';
import { useAuth } from '../auth.jsx';
import { CamposExtras, CamposPrincipais, VAZIA } from '../components/CamposPalavra.jsx';
import { Aviso } from '../components/Feedback.jsx';
import SeletorImagens from '../components/SeletorImagens.jsx';

const ETAPAS = ['Palavra', 'Imagens', 'Detalhes'];

function lerRascunho(chave) {
    try {
        return { ...VAZIA, ...JSON.parse(localStorage.getItem(chave)) };
    } catch {
        return VAZIA;
    }
}

export default function PalavraNova() {
    const { usuario } = useAuth();
    const chave = `palabraria:rascunho:${usuario.id}`;
    const [valores, setValores] = useState(() => lerRascunho(chave));
    const [imagens, setImagens] = useState({});
    const [etapa, setEtapa] = useState(0);
    const [duplicada, setDuplicada] = useState(false);
    const [erro, setErro] = useState('');
    const [ocupado, setOcupado] = useState(false);
    const [criada, setCriada] = useState(null);

    const mudar = (nome, valor) => setValores((v) => ({ ...v, [nome]: valor }));

    // O texto fica salvo como rascunho; as imagens precisam ser escolhidas de novo.
    useEffect(() => {
        if (!criada) localStorage.setItem(chave, JSON.stringify(valores));
    }, [chave, valores, criada]);

    useEffect(() => {
        setDuplicada(false);
        const palavra = valores.palavra.trim();
        if (!palavra) return undefined;

        const controle = new AbortController();
        const espera = setTimeout(() => {
            api(`palavras/existe?${new URLSearchParams({ palavra })}`, { signal: controle.signal })
                .then((r) => setDuplicada(r.existe))
                .catch(() => {});
        }, 400);
        return () => {
            clearTimeout(espera);
            controle.abort();
        };
    }, [valores.palavra]);

    const enviar = async (e) => {
        e.preventDefault();
        setErro('');

        if (etapa === 0 && (duplicada || !valores.palavra.trim() || !valores.traducao.trim() || !valores.descricao.trim())) {
            return setErro(duplicada ? 'Essa palavra já foi catalogada.' : 'Preencha a palavra, a tradução e a descrição.');
        }
        if (etapa < ETAPAS.length - 1) return setEtapa(etapa + 1);

        const corpo = new FormData();
        Object.entries(valores).forEach(([nome, valor]) => corpo.append(nome, valor));
        Object.entries(imagens).forEach(([nome, arquivo]) => corpo.append(nome, arquivo));

        setOcupado(true);
        try {
            const r = await api('palavras', { metodo: 'POST', corpo });
            localStorage.removeItem(chave);
            setCriada(r);
        } catch (falha) {
            setErro(falha.message);
        }
        return setOcupado(false);
    };

    const recomecar = () => {
        setValores(VAZIA);
        setImagens({});
        setEtapa(0);
        setCriada(null);
    };

    if (criada) {
        return (
            <div className="pagina pagina--formulario">
                <div className="painel painel--centro">
                    <h1>Palavra cadastrada!</h1>
                    <p>
                        {criada.fila === 'pendentes'
                            ? 'Ela vai aparecer no dicionário depois da revisão.'
                            : 'Ela já está disponível no dicionário.'}
                    </p>
                    {criada.fila === 'publicadas' && <Link to={`/palavra/${criada.id}`} className="botao botao--secundario">Ver palavra</Link>}
                    <button type="button" className="botao" onClick={recomecar}>Cadastrar outra</button>
                    <Link to="/" className="discreto">Voltar ao início</Link>
                </div>
            </div>
        );
    }

    return (
        <div className="pagina pagina--estreita">
            <header className="titulo-pagina">
                <h1>Nova palavra</h1>
                <p>O texto fica salvo como rascunho neste aparelho enquanto você preenche.</p>
            </header>
            <ol className="etapas">
                {ETAPAS.map((nome, i) => (
                    <li key={nome} aria-current={i === etapa ? 'step' : undefined} className={i < etapa ? 'feita' : undefined}>
                        {nome}
                    </li>
                ))}
            </ol>

            <form className="painel" onSubmit={enviar} noValidate>
                {etapa === 0 && (
                    <CamposPrincipais valores={valores} onChange={mudar} avisoPalavra={duplicada ? 'Essa palavra já foi catalogada.' : undefined} />
                )}
                {etapa === 1 && <SeletorImagens arquivos={imagens} onChange={setImagens} />}
                {etapa === 2 && <CamposExtras valores={valores} onChange={mudar} />}

                <Aviso>{erro}</Aviso>
                <div className="acoes acoes--entre">
                    <button type="button" className="botao botao--secundario" disabled={etapa === 0} onClick={() => { setErro(''); setEtapa(etapa - 1); }}>
                        Voltar
                    </button>
                    <button type="submit" className="botao" disabled={ocupado}>
                        {etapa < ETAPAS.length - 1 ? 'Continuar' : ocupado ? 'Enviando…' : 'Finalizar'}
                    </button>
                </div>
            </form>
        </div>
    );
}
