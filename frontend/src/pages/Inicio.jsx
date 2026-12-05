import { Link } from 'react-router';

import { urlImagem } from '../api.js';
import { useAuth } from '../auth.jsx';
import CampoBusca from '../components/CampoBusca.jsx';
import CartaoPalavra, { EsqueletoCartoes } from '../components/CartaoPalavra.jsx';
import { Aviso, Vazio } from '../components/Feedback.jsx';
import Paises, { fotoDoPais } from '../components/Paises.jsx';
import { useRecurso } from '../hooks.js';

const PASSOS = [
    ['Alunos contribuem', 'Cada palavra chega com tradução, descrição, imagens e expressões do dia a dia.'],
    ['Professores revisam', 'Professores e bolsistas conferem, ajustam o que for preciso e aprovam.'],
    ['Todos consultam', 'A palavra entra no dicionário e pode ser buscada em espanhol ou em português.'],
];

/** Mosaico com fotos de palavras; sem palavras suficientes, usa paisagens. */
function Mosaico({ palavras }) {
    const ilustradas = palavras.filter((p) => p.imagem1).slice(0, 3);

    if (ilustradas.length < 3) {
        return (
            <div className="mosaico" aria-hidden="true">
                {['guatemala', 'bolivia', 'colombia'].map((foto) => (
                    <div key={foto}><img src={fotoDoPais(foto)} alt="" /></div>
                ))}
            </div>
        );
    }

    return (
        <div className="mosaico">
            {ilustradas.map((p) => (
                <Link key={p.id} to={`/palavra/${p.id}`}>
                    <img src={urlImagem(p.imagem1)} alt="" />
                    <span>
                        <strong lang="es">{p.palavra}</strong>
                        {p.traducao}
                    </span>
                </Link>
            ))}
        </div>
    );
}

export default function Inicio() {
    const { usuario } = useAuth();
    const { dados, erro } = useRecurso('palavras');
    const palavras = dados?.itens ?? [];

    return (
        <>
            <section className="capa">
                <div className="capa__interno">
                    <div className="capa__texto">
                        <p className="sobretitulo">Dicionário ilustrado de espanhol</p>
                        <h1>Aprenda cada palavra <em>pela imagem.</em></h1>
                        <p className="capa__resumo">
                            Um acervo feito em colaboração por alunos e revisado por professores e bolsistas.
                        </p>
                        <CampoBusca />
                    </div>
                    <Mosaico palavras={palavras} />
                </div>
            </section>

            <div className="pagina pagina--inicio">
                <section className="secao">
                    <div className="secao__topo">
                        <h2>No dicionário</h2>
                        <Link to="/busca" className="ligacao">Ver todas as palavras</Link>
                    </div>
                    <Aviso>{erro}</Aviso>
                    {!dados && !erro && <EsqueletoCartoes quantidade={4} />}
                    {dados && !palavras.length && <Vazio>Ainda não há palavras publicadas.</Vazio>}
                    <div className="grade">
                        {palavras.slice(0, 8).map((p) => <CartaoPalavra key={p.id} palavra={p} para={`/palavra/${p.id}`} />)}
                    </div>
                </section>

                <section className="secao">
                    <div className="secao__topo">
                        <h2>Como uma palavra entra</h2>
                        {usuario && <Link to="/palavras/nova" className="ligacao">Contribuir com uma palavra</Link>}
                    </div>
                    <ol className="passos">
                        {PASSOS.map(([titulo, texto]) => (
                            <li key={titulo}>
                                <h3>{titulo}</h3>
                                <p>{texto}</p>
                            </li>
                        ))}
                    </ol>
                </section>

                <Paises />
            </div>
        </>
    );
}
