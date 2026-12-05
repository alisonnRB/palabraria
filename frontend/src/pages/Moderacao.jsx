import { useState } from 'react';
import { Link, useSearchParams } from 'react-router';

import { Miniatura } from '../components/CartaoPalavra.jsx';
import { Aviso, Carregando, Vazio } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';
import { useBuscaPaginada } from '../hooks.js';

const FILAS = { pendentes: 'Aguardando revisão', publicadas: 'Publicadas' };

export default function Moderacao() {
    const [parametros, setParametros] = useSearchParams();
    const fila = parametros.get('fila') === 'publicadas' ? 'publicadas' : 'pendentes';
    const [termo, setTermo] = useState('');
    const { itens, temMais, carregando, erro, sentinela } = useBuscaPaginada(`moderacao/${fila}`, termo);

    return (
        <div className="pagina pagina--media">
            <header className="titulo-pagina">
                <h1>Moderação</h1>
                <p>Revise as contribuições antes de publicá-las e mantenha o acervo em ordem.</p>
            </header>

            <div className="ferramentas">
                <div className="abas">
                    {Object.entries(FILAS).map(([chave, nome]) => (
                        <button key={chave} type="button" aria-pressed={chave === fila} onClick={() => setParametros({ fila: chave }, { replace: true })}>
                            {nome}
                        </button>
                    ))}
                </div>
                <div className="campo-busca campo-busca--compacto">
                    <Icone nome="busca" />
                    <input type="search" aria-label="Filtrar palavras" placeholder="Filtrar…" value={termo} maxLength={100} onChange={(e) => setTermo(e.target.value)} />
                </div>
            </div>

            <Aviso>{erro}</Aviso>
            {itens.length > 0 && (
                <ul className="lista">
                    {itens.map((p) => (
                        <li key={p.id}>
                            <Link to={`/moderacao/${fila}/${p.id}`} className="linha">
                                <div className="linha__imagem"><Miniatura palavra={p} /></div>
                                <div className="linha__texto">
                                    <p className="linha__titulo">
                                        <strong lang="es">{p.palavra}</strong>
                                        <span>{p.traducao}</span>
                                    </p>
                                    <p className="linha__resumo">{p.descricao}</p>
                                </div>
                                <Icone nome="direita" />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {carregando && <Carregando />}
            {!carregando && !erro && !itens.length && (
                <Vazio>{termo ? 'Não há resultados.' : fila === 'pendentes' ? 'Nada aguardando revisão.' : 'Nenhuma palavra publicada.'}</Vazio>
            )}
            {temMais && <div ref={sentinela} className="sentinela" />}
        </div>
    );
}
