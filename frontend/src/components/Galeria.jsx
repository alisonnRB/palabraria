import { useState } from 'react';

import Icone from './Icone.jsx';

/** Imagem principal com miniaturas; a foto aparece inteira, sem cortes. */
export default function Galeria({ imagens, rotulo }) {
    const [atual, setAtual] = useState(0);
    const total = imagens.length;
    const indice = Math.min(atual, total - 1);
    const mover = (passo) => setAtual((indice + passo + total) % total);

    const teclado = (e) => {
        if (e.key === 'ArrowLeft') mover(-1);
        if (e.key === 'ArrowRight') mover(1);
    };

    return (
        <section className="galeria" aria-label={rotulo} onKeyDown={teclado}>
            <figure className="galeria__principal">
                <img src={imagens[indice]} alt={`${rotulo}: ${indice + 1} de ${total}`} />
                {total > 1 && (
                    <>
                        <button type="button" className="galeria__seta galeria__seta--anterior" onClick={() => mover(-1)}>
                            <span className="so-leitor">Imagem anterior</span>
                            <Icone nome="esquerda" />
                        </button>
                        <button type="button" className="galeria__seta galeria__seta--proxima" onClick={() => mover(1)}>
                            <span className="so-leitor">Próxima imagem</span>
                            <Icone nome="direita" />
                        </button>
                    </>
                )}
            </figure>

            {total > 1 && (
                <div className="galeria__miniaturas">
                    {imagens.map((src, i) => (
                        <button key={src} type="button" aria-current={i === indice} onClick={() => setAtual(i)}>
                            <span className="so-leitor">Ver imagem {i + 1}</span>
                            <img src={src} alt="" />
                        </button>
                    ))}
                </div>
            )}
        </section>
    );
}
