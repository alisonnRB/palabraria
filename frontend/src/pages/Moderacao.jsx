import { useState } from 'react';
import { useSearchParams } from 'react-router';

import CartaoPalavra from '../components/CartaoPalavra.jsx';
import { Aviso, Carregando, Vazio } from '../components/Feedback.jsx';
import { useBuscaPaginada } from '../hooks.js';

const FILAS = { pendentes: 'Aguardando revisão', publicadas: 'Publicadas' };

export default function Moderacao() {
    const [parametros, setParametros] = useSearchParams();
    const fila = parametros.get('fila') === 'publicadas' ? 'publicadas' : 'pendentes';
    const [termo, setTermo] = useState('');
    const { itens, temMais, carregando, erro, sentinela } = useBuscaPaginada(`moderacao/${fila}`, termo);

    return (
        <div className="pagina">
            <h1>Moderação</h1>
            <div className="abas">
                {Object.entries(FILAS).map(([chave, nome]) => (
                    <button key={chave} type="button" aria-pressed={chave === fila} onClick={() => setParametros({ fila: chave }, { replace: true })}>
                        {nome}
                    </button>
                ))}
            </div>
            <input
                type="search"
                className="entrada-busca"
                aria-label="Filtrar palavras"
                placeholder="Filtrar…"
                value={termo}
                maxLength={100}
                onChange={(e) => setTermo(e.target.value)}
            />

            <Aviso>{erro}</Aviso>
            <div className="grade">
                {itens.map((p) => <CartaoPalavra key={p.id} palavra={p} para={`/moderacao/${fila}/${p.id}`} />)}
            </div>

            {carregando && <Carregando />}
            {!carregando && !erro && !itens.length && (
                <Vazio>{termo ? 'Não há resultados.' : fila === 'pendentes' ? 'Nada aguardando revisão.' : 'Nenhuma palavra publicada.'}</Vazio>
            )}
            {temMais && <div ref={sentinela} className="sentinela" />}
        </div>
    );
}
