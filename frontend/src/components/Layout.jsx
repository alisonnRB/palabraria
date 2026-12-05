import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';

import logo from '../assets/abacaxiWhite.png';
import { useAuth } from '../auth.jsx';

export default function Layout() {
    const { usuario, modera, sair } = useAuth();
    const [aberto, setAberto] = useState(false);
    const { pathname } = useLocation();
    const navegar = useNavigate();

    useEffect(() => {
        setAberto(false);
    }, [pathname]);

    useEffect(() => {
        const fechar = (e) => e.key === 'Escape' && setAberto(false);
        window.addEventListener('keydown', fechar);
        return () => window.removeEventListener('keydown', fechar);
    }, []);

    const encerrar = async () => {
        try {
            await sair();
            navegar('/');
        } catch (e) {
            window.alert(`Não foi possível sair: ${e.message}`);
        }
    };

    return (
        <>
            <a className="pular" href="#conteudo">Pular para o conteúdo</a>
            <header className="topo">
                <div className="topo__interno">
                    <Link to="/" className="marca">
                        <img src={logo} alt="" width="36" height="36" />
                        <span>Palabraria</span>
                    </Link>

                    <button
                        type="button"
                        className="topo__menu"
                        aria-expanded={aberto}
                        aria-controls="navegacao"
                        onClick={() => setAberto((a) => !a)}
                    >
                        <span className="so-leitor">Menu</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d={aberto ? 'M6 6l12 12M18 6L6 18' : 'M4 7h16M4 12h16M4 17h16'} />
                        </svg>
                    </button>

                    <nav
                        id="navegacao"
                        className={aberto ? 'navegacao navegacao--aberta' : 'navegacao'}
                        onClick={(e) => e.target.closest('a, button') && setAberto(false)}
                    >
                        <NavLink to="/busca">Buscar</NavLink>
                        {usuario && <NavLink to="/palavras/nova">Cadastrar palavra</NavLink>}
                        {modera && <NavLink to="/moderacao">Moderação</NavLink>}
                        {modera && <NavLink to="/usuarios">Usuários</NavLink>}
                        {usuario ? (
                            <>
                                <NavLink to="/conta" className="navegacao__conta">{usuario.user}</NavLink>
                                <button type="button" className="navegacao__sair" onClick={encerrar}>Sair</button>
                            </>
                        ) : (
                            usuario === null && <NavLink to="/login" className="navegacao__entrar">Entrar</NavLink>
                        )}
                    </nav>
                </div>
            </header>

            <main id="conteudo">
                <Outlet />
            </main>

            <footer className="rodape">Palabraria · dicionário ilustrado de espanhol, feito em colaboração</footer>
        </>
    );
}
