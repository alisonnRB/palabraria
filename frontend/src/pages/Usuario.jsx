import { Link, useParams } from 'react-router';

import Contribuicoes from '../components/Contribuicoes.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';
import Perfil from '../components/Perfil.jsx';
import { useRecurso } from '../hooks.js';

export default function Usuario() {
    const { id } = useParams();
    const { dados, erro } = useRecurso(`usuarios/${encodeURIComponent(id)}`);

    return (
        <div className="pagina">
            <Link to="/usuarios" className="voltar">
                <Icone nome="esquerda" />
                Usuários
            </Link>
            <Aviso>{erro}</Aviso>
            {!dados && !erro && <Carregando />}
            {dados && (
                <>
                    <Perfil usuario={dados.usuario} />
                    <Contribuicoes aprovadas={dados.aprovadas} pendentes={dados.pendentes} />
                </>
            )}
        </div>
    );
}
