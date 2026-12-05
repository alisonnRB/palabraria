import { NOMES_DE_NIVEL } from '../auth.jsx';

/** Iniciais no lugar de foto: "exemplo.turma" vira "ET". */
export function Avatar({ nome, grande = false }) {
    const iniciais = nome
        .split(/[\s._@-]+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((parte) => parte.charAt(0).toUpperCase())
        .join('');
    return (
        <span className={grande ? 'avatar avatar--grande' : 'avatar'} aria-hidden="true">
            {iniciais}
        </span>
    );
}

export function Nivel({ tipo }) {
    return <span className={`selo selo--${tipo}`}>{NOMES_DE_NIVEL[tipo] ?? tipo}</span>;
}

export default function Perfil({ usuario }) {
    return (
        <div className="perfil">
            <Avatar nome={usuario.user} grande />
            <div>
                <h1>{usuario.user}</h1>
                <Nivel tipo={usuario.tipo} />
            </div>
        </div>
    );
}
