import { useEffect } from 'react';
import { Route, Routes, useLocation } from 'react-router';

import { Restrito } from './auth.jsx';
import Layout from './components/Layout.jsx';
import Busca from './pages/Busca.jsx';
import Conta from './pages/Conta.jsx';
import Inicio from './pages/Inicio.jsx';
import Login from './pages/Login.jsx';
import Moderacao from './pages/Moderacao.jsx';
import NaoEncontrada from './pages/NaoEncontrada.jsx';
import Palavra from './pages/Palavra.jsx';
import PalavraEditar from './pages/PalavraEditar.jsx';
import PalavraNova from './pages/PalavraNova.jsx';
import Usuario from './pages/Usuario.jsx';
import UsuarioNovo from './pages/UsuarioNovo.jsx';
import Usuarios from './pages/Usuarios.jsx';

const MODERADORES = ['admin', 'moderador'];

export default function App() {
    const { pathname } = useLocation();

    useEffect(() => {
        window.scrollTo(0, 0);
    }, [pathname]);

    return (
        <Routes>
            <Route element={<Layout />}>
                <Route index element={<Inicio />} />
                <Route path="busca" element={<Busca />} />
                <Route path="palavra/:id" element={<Palavra />} />
                <Route path="login" element={<Login />} />

                <Route element={<Restrito />}>
                    <Route path="conta" element={<Conta />} />
                    <Route path="palavras/nova" element={<PalavraNova />} />
                </Route>

                <Route element={<Restrito tipos={MODERADORES} />}>
                    <Route path="usuarios" element={<Usuarios />} />
                    <Route path="usuarios/novo" element={<UsuarioNovo />} />
                    <Route path="usuarios/:id" element={<Usuario />} />
                    <Route path="moderacao" element={<Moderacao />} />
                    <Route path="moderacao/:fila/:id" element={<Palavra />} />
                    <Route path="moderacao/:fila/:id/editar" element={<PalavraEditar />} />
                </Route>

                <Route path="*" element={<NaoEncontrada />} />
            </Route>
        </Routes>
    );
}
