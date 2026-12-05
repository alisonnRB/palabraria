import { Link } from 'react-router';

export default function NaoEncontrada() {
    return (
        <div className="pagina pagina--formulario">
            <div className="painel painel--centro">
                <h1>Página não encontrada</h1>
                <Link to="/" className="botao">Voltar ao início</Link>
            </div>
        </div>
    );
}
