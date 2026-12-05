import { Link, useParams } from 'react-router';

import Contribuicoes from '../components/Contribuicoes.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Perfil from '../components/Perfil.jsx';
import { useRecurso } from '../hooks.js';

export default function Usuario() {
    const { id } = useParams();
    const { dados, erro } = useRecurso(`usuarios/${encodeURIComponent(id)}`);

    return (
        <div className="pagina">
            <p><Link to="/usuarios">‹ Todos os usuários</Link></p>
            <Aviso>{erro}</Aviso>
            {!dados && !erro && <Carregando />}
            {dados && (
                <>
                    <Perfil usuario={dados.usuario} titulo="h1" />
                    <Contribuicoes aprovadas={dados.aprovadas} pendentes={dados.pendentes} />
                </>
            )}
        </div>
    );
}
