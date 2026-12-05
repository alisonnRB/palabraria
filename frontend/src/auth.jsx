import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router';

import { api, EVENTO_SESSAO_EXPIRADA } from './api.js';
import { Carregando } from './components/Feedback.jsx';

const AuthContext = createContext(null);

export const useAuth = () => useContext(AuthContext);

export const NOMES_DE_NIVEL = { admin: 'Administrador', moderador: 'Moderador', instituicao: 'Instituição' };

export function AuthProvider({ children }) {
    // undefined = ainda consultando o servidor; null = visitante.
    const [usuario, setUsuario] = useState(undefined);

    useEffect(() => {
        api('sessao')
            .then((r) => setUsuario(r.usuario))
            .catch(() => setUsuario(null));

        const expirar = () => setUsuario(null);
        window.addEventListener(EVENTO_SESSAO_EXPIRADA, expirar);
        return () => window.removeEventListener(EVENTO_SESSAO_EXPIRADA, expirar);
    }, []);

    const entrar = useCallback(async (user, senha) => {
        const r = await api('sessao', { metodo: 'POST', corpo: { user, senha } });
        setUsuario(r.usuario);
    }, []);

    const sair = useCallback(async () => {
        await api('sessao', { metodo: 'DELETE' });
        // Não deixa rascunhos para a próxima pessoa que usar o computador.
        Object.keys(localStorage)
            .filter((chave) => chave.startsWith('palabraria:'))
            .forEach((chave) => localStorage.removeItem(chave));
        setUsuario(null);
    }, []);

    const valor = useMemo(
        () => ({
            usuario,
            entrar,
            sair,
            modera: usuario?.tipo === 'admin' || usuario?.tipo === 'moderador',
        }),
        [usuario, entrar, sair],
    );

    return <AuthContext.Provider value={valor}>{children}</AuthContext.Provider>;
}

/** Só organiza a navegação: quem de fato barra o acesso é o servidor. */
export function Restrito({ tipos }) {
    const { usuario } = useAuth();
    const local = useLocation();

    if (usuario === undefined) return <Carregando />;
    if (usuario === null) return <Navigate to="/login" replace state={{ voltarPara: local.pathname }} />;
    if (tipos && !tipos.includes(usuario.tipo)) return <Navigate to="/" replace />;

    return <Outlet />;
}
