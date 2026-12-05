import { useCallback, useEffect, useRef, useState } from 'react';

/** Carrossel com rolagem nativa (funciona com toque), setas e passagem automática que pausa no uso. */
export default function Carrossel({ rotulo, slides, automatico = true }) {
    const trilho = useRef(null);
    const [atual, setAtual] = useState(0);
    const [pausado, setPausado] = useState(
        () => window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    );
    const [emUso, setEmUso] = useState(false);
    const total = slides.length;

    const irPara = useCallback(
        (indice) => {
            const alvo = trilho.current;
            alvo?.scrollTo({ left: ((indice + total) % total) * alvo.clientWidth });
        },
        [total],
    );

    useEffect(() => {
        if (!automatico || pausado || emUso || total < 2) return undefined;
        const relogio = setInterval(() => irPara(atual + 1), 5000);
        return () => clearInterval(relogio);
    }, [automatico, pausado, emUso, atual, total, irPara]);

    if (!total) return null;

    return (
        <section
            className="carrossel"
            aria-roledescription="carrossel"
            aria-label={rotulo}
            onPointerEnter={() => setEmUso(true)}
            onPointerLeave={() => setEmUso(false)}
            onFocus={() => setEmUso(true)}
            onBlur={() => setEmUso(false)}
        >
            <div
                className="carrossel__trilho"
                ref={trilho}
                tabIndex={0}
                onScroll={(e) => setAtual(Math.round(e.currentTarget.scrollLeft / e.currentTarget.clientWidth))}
            >
                {slides.map((slide) => (
                    <figure key={slide.src} className="carrossel__slide">
                        <img src={slide.src} alt={slide.alt} loading="lazy" />
                        {slide.titulo && (
                            <figcaption>
                                <strong>{slide.titulo}</strong>
                                <span>{slide.subtitulo}</span>
                            </figcaption>
                        )}
                    </figure>
                ))}
            </div>

            {total > 1 && (
                <>
                    <button type="button" className="carrossel__seta carrossel__seta--anterior" onClick={() => irPara(atual - 1)}>
                        <span className="so-leitor">Anterior</span>‹
                    </button>
                    <button type="button" className="carrossel__seta carrossel__seta--proxima" onClick={() => irPara(atual + 1)}>
                        <span className="so-leitor">Próxima</span>›
                    </button>
                    <div className="carrossel__controles">
                        <span>{Math.min(atual + 1, total)} / {total}</span>
                        {automatico && (
                            <button type="button" onClick={() => setPausado((p) => !p)}>
                                {pausado ? 'Reproduzir' : 'Pausar'}
                            </button>
                        )}
                    </div>
                </>
            )}
        </section>
    );
}
