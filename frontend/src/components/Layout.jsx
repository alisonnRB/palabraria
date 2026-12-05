import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router';

import logo from '../assets/abacaxiBlack.png';
import { NOMES_DE_NIVEL, useAuth } from '../auth.jsx';
import CampoBusca from './CampoBusca.jsx';
import Icone from './Icone.jsx';
import { Avatar } from './Perfil.jsx';

function Marca() {
    return (
        <Link to="/" className="marca">
            <img src={logo} alt="" width="30" height="30" />
            <span>Palabraria</span>
        </Link>
    );
}

export default function Layout() {
    const { usuario, modera, sair } = useAuth();
    const [menu, setMenu] = useState(false);
    const [conta, setConta] = useState(false);
    const areaDaConta = useRef(null);
    const { pathname } = useLocation();
    const navegar = useNavigate();

    // O início e a busca já têm um campo grande.
    const buscaNoTopo = pathname !== '/' && pathname !== '/busca' && pathname !== '/login';

    useEffect(() => {
        setMenu(false);
        setConta(false);
    }, [pathname]);

    useEffect(() => {
        const tecla = (e) => {
            if (e.key !== 'Escape') return;
            setMenu(false);
            setConta(false);
        };
        const fora = (e) => {
            if (!areaDaConta.current?.contains(e.target)) setConta(false);
        };
        window.addEventListener('keydown', tecla);
        window.addEventListener('pointerdown', fora);
        return () => {
            window.removeEventListener('keydown', tecla);
            window.removeEventListener('pointerdown', fora);
        };
    }, []);

    const fecharAoEscolher = (e) => {
        if (!e.target.closest('a, button[data-fecha]')) return;
        setMenu(false);
        setConta(false);
    };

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
                    <Marca />

                    <button type="button" className="botao-icone topo__menu" aria-expanded={menu} aria-controls="navegacao" onClick={() => setMenu((m) => !m)}>
                        <span className="so-leitor">Menu</span>
                        <Icone nome={menu ? 'fechar' : 'menu'} />
                    </button>

                    <div id="navegacao" className={menu ? 'topo__painel topo__painel--aberto' : 'topo__painel'} onClick={fecharAoEscolher}>
                        <nav className="navegacao" aria-label="Principal">
                            <NavLink to="/busca">Dicionário</NavLink>
                            {modera && <NavLink to="/moderacao">Moderação</NavLink>}
                            {modera && <NavLink to="/usuarios">Usuários</NavLink>}
                        </nav>

                        {buscaNoTopo && <CampoBusca compacto />}

                        <div className="topo__acoes">
                            {usuario && (
                                <Link to="/palavras/nova" className="botao botao--pequeno">
                                    <Icone nome="mais" />
                                    Nova palavra
                                </Link>
                            )}
                            {usuario && (
                                <div className="menu-conta" ref={areaDaConta}>
                                    <button type="button" className="menu-conta__botao" aria-expanded={conta} onClick={() => setConta((c) => !c)}>
                                        <Avatar nome={usuario.user} />
                                        <span className="so-leitor">Conta de {usuario.user}</span>
                                        <Icone nome="abaixo" />
                                    </button>
                                    <div className={conta ? 'menu-conta__lista menu-conta__lista--aberta' : 'menu-conta__lista'}>
                                        <p>
                                            <strong>{usuario.user}</strong>
                                            <span>{NOMES_DE_NIVEL[usuario.tipo]}</span>
                                        </p>
                                        <Link to="/conta">Minha conta</Link>
                                        <button type="button" className="menu-conta__sair" data-fecha onClick={encerrar}>Sair</button>
                                    </div>
                                </div>
                            )}
                            {usuario === null && <Link to="/login" className="botao botao--secundario botao--pequeno">Entrar</Link>}
                        </div>
                    </div>
                </div>
            </header>

            <main id="conteudo">
                <Outlet />
            </main>

            <footer className="rodape">
                <div className="rodape__interno">
                    <Marca />
                    <p>Dicionário ilustrado de espanhol, escrito por alunos e revisado por professores e bolsistas.</p>
                </div>
            </footer>
        </>
    );
}
