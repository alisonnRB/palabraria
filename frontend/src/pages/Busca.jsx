import { useSearchParams } from 'react-router';

import CartaoPalavra, { EsqueletoCartoes } from '../components/CartaoPalavra.jsx';
import { Aviso, Carregando, Vazio } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';
import { useBuscaPaginada } from '../hooks.js';

export default function Busca() {
    const [parametros, setParametros] = useSearchParams();
    const termo = parametros.get('q') ?? '';
    const { itens, temMais, carregando, erro, sentinela } = useBuscaPaginada('palavras', termo);

    return (
        <div className="pagina">
            <header className="titulo-pagina">
                <h1>Dicionário</h1>
                <p>{termo ? <>Resultados para <strong>“{termo}”</strong></> : 'Todas as palavras publicadas, em ordem alfabética.'}</p>
            </header>

            <div className="campo-busca">
                <Icone nome="busca" />
                <input
                    type="search"
                    aria-label="Palavra para buscar"
                    placeholder="Busque em espanhol ou português"
                    value={termo}
                    maxLength={100}
                    autoFocus
                    onChange={(e) => setParametros(e.target.value ? { q: e.target.value } : {}, { replace: true })}
                />
            </div>

            <Aviso>{erro}</Aviso>
            <div className="grade">
                {itens.map((p) => <CartaoPalavra key={p.id} palavra={p} para={`/palavra/${p.id}`} />)}
            </div>

            {carregando && (itens.length ? <Carregando /> : <EsqueletoCartoes />)}
            {!carregando && !erro && !itens.length && <Vazio>Não há resultados para essa busca.</Vazio>}
            {temMais && <div ref={sentinela} className="sentinela" />}
        </div>
    );
}
