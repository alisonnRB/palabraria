import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router';

import { api, urlImagem } from '../api.js';
import Carrossel from '../components/Carrossel.jsx';
import Confirmacao from '../components/Confirmacao.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import { useRecurso } from '../hooks.js';

/** Página da palavra; na rota de moderação (com :fila) ganha as ações de revisão. */
export default function Palavra() {
    const { id, fila } = useParams();
    const navegar = useNavigate();
    const [acao, setAcao] = useState(null);
    const { dados: p, erro } = useRecurso(
        fila ? `moderacao/${encodeURIComponent(fila)}/${encodeURIComponent(id)}` : `palavras/${encodeURIComponent(id)}`,
    );

    if (erro) return <div className="pagina"><Aviso>{erro}</Aviso></div>;
    if (!p) return <Carregando />;

    const slides = [1, 2, 3, 4, 5, 6]
        .filter((i) => p[`imagem${i}`])
        .map((i) => ({ src: urlImagem(p[`imagem${i}`]), alt: `${p.palavra} — imagem ${i}` }));
    const expressoes = [1, 2, 3, 4].map((i) => p[`expressao${i}`]).filter(Boolean);
    const campos = [p.classificacao1, p.classificacao2].filter(Boolean);

    const aprovar = async () => {
        await api(`moderacao/pendentes/${p.id}/aprovar`, { metodo: 'POST' });
        navegar('/moderacao', { replace: true });
    };
    const excluir = async () => {
        await api(`moderacao/${fila}/${p.id}`, { metodo: 'DELETE' });
        navegar(`/moderacao?fila=${fila}`, { replace: true });
    };

    return (
        <article className="pagina pagina--estreita verbete">
            {fila && (
                <div className="barra-moderacao">
                    <Link to={`/moderacao?fila=${fila}`}>‹ Voltar à fila</Link>
                    <div className="acoes">
                        <button type="button" className="botao botao--perigo" onClick={() => setAcao('excluir')}>Apagar</button>
                        <Link to="editar" className="botao botao--claro">Alterar</Link>
                        {fila === 'pendentes' && (
                            <button type="button" className="botao" onClick={() => setAcao('aprovar')}>Aprovar</button>
                        )}
                    </div>
                </div>
            )}

            {slides.length > 0 && <Carrossel key={p.id} rotulo={`Imagens de ${p.palavra}`} slides={slides} automatico={false} />}

            <header className="verbete__titulo">
                <h1 lang="es">{p.palavra}</h1>
                <p className="verbete__traducao">{p.traducao}</p>
                {p.transcricao && <p className="verbete__transcricao">{p.transcricao}</p>}
                {campos.length > 0 && (
                    <ul className="etiquetas" aria-label="Campos semânticos">
                        {campos.map((c, i) => <li key={i} className="etiqueta">{c}</li>)}
                    </ul>
                )}
            </header>

            <section>
                <h2>Descrição</h2>
                <p className="verbete__descricao">{p.descricao}</p>
            </section>

            {expressoes.length > 0 && (
                <section>
                    <h2>Expressões idiomáticas</h2>
                    <div className="expressoes">
                        {expressoes.map((frase, i) => <blockquote key={i} lang="es">{frase}</blockquote>)}
                    </div>
                </section>
            )}

            {acao === 'aprovar' && (
                <Confirmacao titulo="Aprovar palavra?" rotulo="Aprovar" onConfirmar={aprovar} onFechar={() => setAcao(null)}>
                    “{p.palavra}” ficará visível para todos no dicionário.
                </Confirmacao>
            )}
            {acao === 'excluir' && (
                <Confirmacao titulo="Apagar palavra?" rotulo="Apagar" perigo onConfirmar={excluir} onFechar={() => setAcao(null)}>
                    “{p.palavra}” e suas imagens serão apagadas permanentemente.
                </Confirmacao>
            )}
        </article>
    );
}
