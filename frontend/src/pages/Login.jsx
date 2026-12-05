import { useState } from 'react';
import { Navigate, useLocation } from 'react-router';

import logo from '../assets/abacaxiBlack.png';
import { useAuth } from '../auth.jsx';
import { Aviso } from '../components/Feedback.jsx';

export default function Login() {
    const { usuario, entrar } = useAuth();
    const local = useLocation();
    const [erro, setErro] = useState('');
    const [ocupado, setOcupado] = useState(false);
    const [mostrar, setMostrar] = useState(false);

    if (usuario) return <Navigate to={local.state?.voltarPara ?? '/'} replace />;

    const enviar = async (e) => {
        e.preventDefault();
        const dados = new FormData(e.currentTarget);
        setOcupado(true);
        setErro('');
        try {
            await entrar(dados.get('user'), dados.get('senha'));
        } catch (falha) {
            setErro(falha.message);
            setOcupado(false);
        }
    };

    return (
        <div className="pagina pagina--formulario">
            <form className="painel" onSubmit={enviar}>
                <img src={logo} alt="" width="64" height="64" className="painel__logo" />
                <h1>Entrar</h1>

                <label className="campo">
                    <span>Usuário</span>
                    <input type="text" name="user" autoComplete="username" autoCapitalize="none" spellCheck="false" required maxLength={200} />
                </label>
                <label className="campo">
                    <span>Senha</span>
                    <input type={mostrar ? 'text' : 'password'} name="senha" autoComplete="current-password" required maxLength={128} />
                </label>
                <label className="marcador">
                    <input type="checkbox" checked={mostrar} onChange={(e) => setMostrar(e.target.checked)} />
                    Mostrar senha
                </label>

                <Aviso>{erro}</Aviso>
                <button type="submit" className="botao" disabled={ocupado}>{ocupado ? 'Entrando…' : 'Entrar'}</button>
                <p className="discreto">Ainda não tem acesso ou esqueceu a senha? Fale com um professor ou bolsista.</p>
            </form>
        </div>
    );
}
