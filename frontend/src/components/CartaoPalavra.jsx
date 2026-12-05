import { Link } from 'react-router';

import { urlImagem } from '../api.js';

export function Miniatura({ palavra }) {
    return palavra.imagem1 ? (
        <img src={urlImagem(palavra.imagem1)} alt="" loading="lazy" />
    ) : (
        <span aria-hidden="true">{palavra.palavra.charAt(0)}</span>
    );
}

export default function CartaoPalavra({ palavra, para }) {
    const Elemento = para ? Link : 'div';
    return (
        <Elemento {...(para ? { to: para } : {})} className="cartao">
            <div className="cartao__imagem">
                <Miniatura palavra={palavra} />
            </div>
            <div className="cartao__texto">
                <h3 lang="es">{palavra.palavra}</h3>
                {palavra.traducao && <p className="cartao__traducao">{palavra.traducao}</p>}
                <p className="cartao__descricao">{palavra.descricao}</p>
            </div>
        </Elemento>
    );
}

export function EsqueletoCartoes({ quantidade = 8 }) {
    return (
        <div className="grade" role="status">
            <span className="so-leitor">Carregando…</span>
            {Array.from({ length: quantidade }, (_, i) => (
                <div key={i} className="cartao cartao--esqueleto" aria-hidden="true">
                    <div className="cartao__imagem" />
                    <div className="cartao__texto">
                        <i />
                        <i />
                    </div>
                </div>
            ))}
        </div>
    );
}
