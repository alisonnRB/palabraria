import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router';

import { api, urlImagem } from '../api.js';
import Confirmacao from '../components/Confirmacao.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Galeria from '../components/Galeria.jsx';
import Icone from '../components/Icone.jsx';
import { useRecurso } from '../hooks.js';

/** Verbete; na rota de moderação (com :fila) ganha as ações de revisão. */
export default function Palavra() {
    const { id, fila } = useParams();
    const navegar = useNavigate();
    const [acao, setAcao] = useState(null);
    const { dados: p, erro } = useRecurso(
        fila ? `moderacao/${encodeURIComponent(fila)}/${encodeURIComponent(id)}` : `palavras/${encodeURIComponent(id)}`,
    );

    if (erro) return <div className="pagina"><Aviso>{erro}</Aviso></div>;
    if (!p) return <Carregando />;

    const imagens = [1, 2, 3, 4, 5, 6].filter((i) => p[`imagem${i}`]).map((i) => urlImagem(p[`imagem${i}`]));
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
        <article className="pagina">
            <Link to={fila ? `/moderacao?fila=${fila}` : '/busca'} className="voltar">
                <Icone nome="esquerda" />
                {fila ? 'Voltar à moderação' : 'Dicionário'}
            </Link>

            {fila && (
                <div className={`barra-moderacao barra-moderacao--${fila}`}>
                    <p>
                        <strong>{fila === 'pendentes' ? 'Aguardando revisão' : 'Publicada'}</strong>
                        {fila === 'pendentes' ? 'Esta palavra ainda não aparece no dicionário.' : 'Visível para todos.'}
                    </p>
                    <div className="acoes">
                        <button type="button" className="botao botao--perigo" onClick={() => setAcao('excluir')}>
                            <Icone nome="lixeira" />
                            Apagar
                        </button>
                        <Link to="editar" className="botao botao--secundario">
                            <Icone nome="lapis" />
                            Alterar
                        </Link>
                        {fila === 'pendentes' && (
                            <button type="button" className="botao" onClick={() => setAcao('aprovar')}>
                                <Icone nome="certo" />
                                Aprovar
                            </button>
                        )}
                    </div>
                </div>
            )}

            <div className={imagens.length ? 'verbete' : 'verbete verbete--sem-imagem'}>
                {imagens.length > 0 && <Galeria key={p.id} imagens={imagens} rotulo={`Imagens de ${p.palavra}`} />}

                <div className="verbete__texto">
                    <header>
                        {campos.length > 0 && (
                            <ul className="etiquetas" aria-label="Campos semânticos">
                                {campos.map((c, i) => <li key={i} className="selo">{c}</li>)}
                            </ul>
                        )}
                        <h1 lang="es">{p.palavra}</h1>
                        {p.transcricao && <p className="verbete__transcricao">{p.transcricao}</p>}
                        <p className="verbete__traducao">
                            <span>em português</span>
                            {p.traducao}
                        </p>
                    </header>

                    <section>
                        <h2 className="sobretitulo">Definição</h2>
                        <p className="verbete__descricao">{p.descricao}</p>
                    </section>

                    {expressoes.length > 0 && (
                        <section>
                            <h2 className="sobretitulo">Expressões idiomáticas</h2>
                            <ol className="expressoes">
                                {expressoes.map((frase, i) => <li key={i} lang="es">{frase}</li>)}
                            </ol>
                        </section>
                    )}
                </div>
            </div>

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
