import { useState } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../api.js';
import { NOMES_DE_NIVEL, useAuth } from '../auth.jsx';
import { Aviso } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';

export default function UsuarioNovo() {
    const { usuario } = useAuth();
    const navegar = useNavigate();
    const [erro, setErro] = useState('');
    const [ocupado, setOcupado] = useState(false);

    // Moderadores só criam contas de instituição (o servidor também garante isso).
    const niveis = usuario.tipo === 'admin' ? Object.keys(NOMES_DE_NIVEL) : ['instituicao'];

    const enviar = async (e) => {
        e.preventDefault();
        const corpo = Object.fromEntries(new FormData(e.currentTarget));
        setOcupado(true);
        setErro('');
        try {
            await api('usuarios', { metodo: 'POST', corpo });
            navegar('/usuarios');
        } catch (falha) {
            setErro(falha.message);
            setOcupado(false);
        }
    };

    return (
        <div className="pagina pagina--formulario">
            <Link to="/usuarios" className="voltar">
                <Icone nome="esquerda" />
                Usuários
            </Link>
            <header className="titulo-pagina">
                <h1>Novo usuário</h1>
            </header>
            <form className="painel" onSubmit={enviar}>
                <label className="campo">
                    <span>Usuário</span>
                    <input type="text" name="user" autoComplete="off" autoCapitalize="none" required minLength={3} maxLength={60} />
                </label>
                <label className="campo">
                    <span>Senha inicial</span>
                    <input type="password" name="senha" autoComplete="new-password" required minLength={10} maxLength={128} />
                    <small>Pelo menos 10 caracteres. Peça para a pessoa trocar em “Minha conta” no primeiro acesso.</small>
                </label>
                <label className="campo">
                    <span>Permissão</span>
                    <select name="tipo" defaultValue="instituicao">
                        {niveis.map((n) => <option key={n} value={n}>{NOMES_DE_NIVEL[n]}</option>)}
                    </select>
                </label>
                <Aviso>{erro}</Aviso>
                <div className="acoes">
                    <Link to="/usuarios" className="botao botao--secundario">Cancelar</Link>
                    <button type="submit" className="botao" disabled={ocupado}>Cadastrar</button>
                </div>
            </form>
        </div>
    );
}
