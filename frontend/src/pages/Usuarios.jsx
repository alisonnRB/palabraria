import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../api.js';
import { useAuth } from '../auth.jsx';
import Confirmacao from '../components/Confirmacao.jsx';
import { Aviso, Carregando, Vazio } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';
import { Avatar, Nivel } from '../components/Perfil.jsx';
import { useRecurso } from '../hooks.js';

const NIVEL = { admin: 1, moderador: 2, instituicao: 3 };

export default function Usuarios() {
    const { usuario } = useAuth();
    const { dados, erro, recarregar } = useRecurso('usuarios');
    const [alvo, setAlvo] = useState(null);
    const [filtro, setFiltro] = useState('');

    const visiveis = dados?.filter((u) => u.user.toLowerCase().includes(filtro.trim().toLowerCase()));

    const excluir = async () => {
        await api(`usuarios/${alvo.id}`, { metodo: 'DELETE' });
        setAlvo(null);
        recarregar();
    };

    return (
        <div className="pagina pagina--media">
            <header className="titulo-pagina titulo-pagina--com-acao">
                <div>
                    <h1>Usuários</h1>
                    <p>Quem pode contribuir e moderar o dicionário.</p>
                </div>
                <Link to="novo" className="botao">
                    <Icone nome="mais" />
                    Novo usuário
                </Link>
            </header>

            <div className="campo-busca campo-busca--compacto">
                <Icone nome="busca" />
                <input type="search" aria-label="Filtrar usuários" placeholder="Filtrar por nome…" value={filtro} onChange={(e) => setFiltro(e.target.value)} />
            </div>

            <Aviso>{erro}</Aviso>
            {!dados && !erro && <Carregando />}
            {visiveis && !visiveis.length && <Vazio>Nenhum usuário com esse nome.</Vazio>}

            {visiveis?.length > 0 && (
                <ul className="lista">
                    {visiveis.map((u) => (
                        <li key={u.id} className="linha linha--usuario">
                            <Avatar nome={u.user} />
                            <div className="linha__texto">
                                <strong>{u.user}</strong>
                                <Nivel tipo={u.tipo} />
                            </div>
                            <div className="acoes">
                                <Link to={String(u.id)} className="botao botao--secundario botao--pequeno">Ver</Link>
                                {NIVEL[usuario.tipo] < (NIVEL[u.tipo] ?? 3) && (
                                    <button type="button" className="botao botao--perigo botao--pequeno" onClick={() => setAlvo(u)}>Excluir</button>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {alvo && (
                <Confirmacao titulo="Excluir usuário?" rotulo="Excluir" perigo onConfirmar={excluir} onFechar={() => setAlvo(null)}>
                    A conta “{alvo.user}” perderá o acesso imediatamente. As palavras que ela cadastrou continuam no dicionário.
                </Confirmacao>
            )}
        </div>
    );
}
