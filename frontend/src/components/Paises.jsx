import { useRef } from 'react';

import Icone from './Icone.jsx';

const imagens = import.meta.glob('../assets/paises/*.webp', { eager: true, import: 'default' });

export const fotoDoPais = (arquivo) => imagens[`../assets/paises/${arquivo}.webp`];

const PAISES = [
    ['argentina', 'Argentina', 'Buenos Aires'],
    ['bolivia', 'Bolívia', 'Sucre'],
    ['chile', 'Chile', 'Santiago'],
    ['colombia', 'Colômbia', 'Bogotá'],
    ['costa-rica', 'Costa Rica', 'São José'],
    ['cuba', 'Cuba', 'Havana'],
    ['el-salvador', 'El Salvador', 'São Salvador'],
    ['equador', 'Equador', 'Quito'],
    ['espanha', 'Espanha', 'Madri'],
    ['guatemala', 'Guatemala', 'Cidade da Guatemala'],
    ['guine-equatorial', 'Guiné Equatorial', 'Malabo'],
    ['honduras', 'Honduras', 'Tegucigalpa'],
    ['mexico', 'México', 'Cidade do México'],
    ['nicaragua', 'Nicarágua', 'Manágua'],
    ['panama', 'Panamá', 'Cidade do Panamá'],
    ['paraguai', 'Paraguai', 'Assunção'],
    ['peru', 'Peru', 'Lima'],
    ['porto-rico', 'Porto Rico', 'San Juan'],
    ['republica-dominicana', 'República Dominicana', 'Santo Domingo'],
    ['uruguai', 'Uruguai', 'Montevidéu'],
    ['venezuela', 'Venezuela', 'Caracas'],
];

/** Faixa que rola na horizontal (toque, trackpad, teclado ou setas). */
export default function Paises() {
    const trilho = useRef(null);
    const rolar = (sentido) => trilho.current.scrollBy({ left: sentido * trilho.current.clientWidth * 0.8 });

    return (
        <section className="secao">
            <div className="secao__topo">
                <div>
                    <h2>Onde se fala espanhol</h2>
                    <p className="discreto">{PAISES.length} países e territórios, com suas capitais.</p>
                </div>
                <div className="secao__setas">
                    <button type="button" className="botao-icone botao-icone--contorno" onClick={() => rolar(-1)}>
                        <span className="so-leitor">Países anteriores</span>
                        <Icone nome="esquerda" />
                    </button>
                    <button type="button" className="botao-icone botao-icone--contorno" onClick={() => rolar(1)}>
                        <span className="so-leitor">Próximos países</span>
                        <Icone nome="direita" />
                    </button>
                </div>
            </div>

            <ul className="paises" ref={trilho} tabIndex={0}>
                {PAISES.map(([arquivo, pais, capital]) => (
                    <li key={arquivo}>
                        <img src={fotoDoPais(arquivo)} alt="" loading="lazy" />
                        <strong>{pais}</strong>
                        <span>{capital}</span>
                    </li>
                ))}
            </ul>
        </section>
    );
}
