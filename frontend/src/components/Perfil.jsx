import admin from '../assets/perfis/admin.webp';
import instituicao from '../assets/perfis/instituicao.webp';
import moderador from '../assets/perfis/moderador.webp';
import { NOMES_DE_NIVEL } from '../auth.jsx';

const IMAGENS = { admin, moderador, instituicao };

export default function Perfil({ usuario, titulo: Titulo = 'h2' }) {
    return (
        <div className="perfil">
            <img src={IMAGENS[usuario.tipo] ?? instituicao} alt="" width="72" height="72" />
            <div>
                <Titulo>{usuario.user}</Titulo>
                <p className="etiqueta">{NOMES_DE_NIVEL[usuario.tipo] ?? usuario.tipo}</p>
            </div>
        </div>
    );
}
