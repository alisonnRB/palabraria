import { Link } from 'react-router';

import { urlImagem } from '../api.js';

function Conteudo({ palavra }) {
    return (
        <>
            <div className="cartao__imagem">
                {palavra.imagem1 ? (
                    <img src={urlImagem(palavra.imagem1)} alt="" loading="lazy" />
                ) : (
                    <span aria-hidden="true">{palavra.palavra.charAt(0)}</span>
                )}
            </div>
            <div className="cartao__texto">
                <h3 lang="es">{palavra.palavra}</h3>
                {palavra.traducao && <p className="cartao__traducao">{palavra.traducao}</p>}
                <p className="cartao__descricao">{palavra.descricao}</p>
            </div>
        </>
    );
}

export default function CartaoPalavra({ palavra, para }) {
    return para ? (
        <Link to={para} className="cartao">
            <Conteudo palavra={palavra} />
        </Link>
    ) : (
        <div className="cartao">
            <Conteudo palavra={palavra} />
        </div>
    );
}
