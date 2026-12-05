export function Carregando() {
    return (
        <div className="carregando" role="status">
            <span className="giro" aria-hidden="true" />
            <span className="so-leitor">Carregando…</span>
        </div>
    );
}

export function Aviso({ tipo = 'erro', children }) {
    if (!children) return null;
    return (
        <p className={`aviso aviso--${tipo}`} role={tipo === 'erro' ? 'alert' : 'status'}>
            {children}
        </p>
    );
}

export function Vazio({ children }) {
    return <p className="vazio">{children}</p>;
}
