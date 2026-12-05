import { Link, useNavigate } from 'react-router';

import Carrossel from '../components/Carrossel.jsx';
import { useAuth } from '../auth.jsx';

const imagens = import.meta.glob('../assets/paises/*.webp', { eager: true, import: 'default' });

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

const SLIDES = PAISES.map(([arquivo, pais, capital]) => ({
    src: imagens[`../assets/paises/${arquivo}.webp`],
    alt: `Paisagem: ${pais}`,
    titulo: pais,
    subtitulo: capital,
}));

export default function Inicio() {
    const navegar = useNavigate();
    const { usuario } = useAuth();

    const buscar = (e) => {
        e.preventDefault();
        const termo = new FormData(e.currentTarget).get('q').trim();
        navegar(termo ? `/busca?q=${encodeURIComponent(termo)}` : '/busca');
    };

    return (
        <>
            <section className="capa">
                <h1>Palavras que se veem</h1>
                <p>Um dicionário ilustrado de espanhol, escrito por alunos e revisado por professores e bolsistas.</p>
                <form role="search" className="busca-grande" onSubmit={buscar}>
                    <input type="search" name="q" aria-label="Palavra para buscar" placeholder="Busque em espanhol ou português…" maxLength={100} />
                    <button type="submit" className="botao">Buscar</button>
                </form>
                <p className="capa__convite">
                    {usuario ? (
                        <Link to="/palavras/nova">Contribuir com uma palavra</Link>
                    ) : (
                        <Link to="/busca">Ver todas as palavras</Link>
                    )}
                </p>
            </section>

            <div className="faixa">
                <Carrossel rotulo="Países onde se fala espanhol" slides={SLIDES} />
            </div>
        </>
    );
}
