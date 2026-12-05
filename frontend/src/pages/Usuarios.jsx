import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../api.js';
import { useAuth } from '../auth.jsx';
import Confirmacao from '../components/Confirmacao.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Perfil from '../components/Perfil.jsx';
import { useRecurso } from '../hooks.js';

const NIVEL = { admin: 1, moderador: 2, instituicao: 3 };

export default function Usuarios() {
    const { usuario } = useAuth();
    const { dados, erro, recarregar } = useRecurso('usuarios');
    const [alvo, setAlvo] = useState(null);

    const excluir = async () => {
        await api(`usuarios/${alvo.id}`, { metodo: 'DELETE' });
        setAlvo(null);
        recarregar();
    };

    return (
        <div className="pagina">
            <div className="cabecalho">
                <h1>Usuários</h1>
                <Link to="novo" className="botao">Novo usuário</Link>
            </div>

            <Aviso>{erro}</Aviso>
            {!dados && !erro && <Carregando />}

            <ul className="grade grade--usuarios">
                {dados?.map((u) => (
                    <li key={u.id} className="cartao-usuario">
                        <Perfil usuario={u} />
                        <div className="acoes">
                            <Link to={String(u.id)} className="botao botao--claro">Ver</Link>
                            {NIVEL[usuario.tipo] < (NIVEL[u.tipo] ?? 3) && (
                                <button type="button" className="botao botao--perigo" onClick={() => setAlvo(u)}>Excluir</button>
                            )}
                        </div>
                    </li>
                ))}
            </ul>

            {alvo && (
                <Confirmacao titulo="Excluir usuário?" rotulo="Excluir" perigo onConfirmar={excluir} onFechar={() => setAlvo(null)}>
                    A conta “{alvo.user}” perderá o acesso imediatamente. As palavras que ela cadastrou continuam no dicionário.
                </Confirmacao>
            )}
        </div>
    );
}
