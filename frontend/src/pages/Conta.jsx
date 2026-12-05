import { useState } from 'react';

import { api } from '../api.js';
import { useAuth } from '../auth.jsx';
import Contribuicoes from '../components/Contribuicoes.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Perfil from '../components/Perfil.jsx';
import { useRecurso } from '../hooks.js';

function TrocaDeSenha() {
    const [mensagem, setMensagem] = useState({ tipo: 'erro', texto: '' });
    const [ocupado, setOcupado] = useState(false);

    const enviar = async (e) => {
        e.preventDefault();
        const formulario = e.currentTarget;
        const { atual, nova, repetida } = Object.fromEntries(new FormData(formulario));
        if (nova !== repetida) return setMensagem({ tipo: 'erro', texto: 'As senhas novas não são iguais.' });

        setOcupado(true);
        try {
            await api('conta/senha', { metodo: 'POST', corpo: { atual, nova } });
            formulario.reset();
            setMensagem({ tipo: 'sucesso', texto: 'Senha alterada. Outros aparelhos foram desconectados.' });
        } catch (erro) {
            setMensagem({ tipo: 'erro', texto: erro.message });
        }
        return setOcupado(false);
    };

    return (
        <details className="painel painel--largo">
            <summary>Alterar senha</summary>
            <form onSubmit={enviar}>
                <label className="campo">
                    <span>Senha atual</span>
                    <input type="password" name="atual" autoComplete="current-password" required maxLength={128} />
                </label>
                <label className="campo">
                    <span>Nova senha</span>
                    <input type="password" name="nova" autoComplete="new-password" required minLength={10} maxLength={128} />
                    <small>Pelo menos 10 caracteres.</small>
                </label>
                <label className="campo">
                    <span>Repita a nova senha</span>
                    <input type="password" name="repetida" autoComplete="new-password" required minLength={10} maxLength={128} />
                </label>
                <Aviso tipo={mensagem.tipo}>{mensagem.texto}</Aviso>
                <button type="submit" className="botao" disabled={ocupado}>Salvar nova senha</button>
            </form>
        </details>
    );
}

export default function Conta() {
    const { usuario } = useAuth();
    const { dados, erro } = useRecurso(`usuarios/${usuario.id}`);

    return (
        <div className="pagina">
            <Perfil usuario={usuario} titulo="h1" />
            <TrocaDeSenha />
            <Aviso>{erro}</Aviso>
            {dados ? <Contribuicoes aprovadas={dados.aprovadas} pendentes={dados.pendentes} /> : !erro && <Carregando />}
        </div>
    );
}
