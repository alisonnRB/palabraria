import { useState } from 'react';
import { Link, useParams } from 'react-router';

import { api } from '../api.js';
import { CamposExtras, CamposPrincipais, VAZIA } from '../components/CamposPalavra.jsx';
import { Aviso, Carregando } from '../components/Feedback.jsx';
import Icone from '../components/Icone.jsx';
import SeletorImagens from '../components/SeletorImagens.jsx';
import { useRecurso } from '../hooks.js';

function Formulario({ palavra, caminho, onSalvo }) {
    const [valores, setValores] = useState(() =>
        Object.fromEntries(Object.keys(VAZIA).map((nome) => [nome, palavra[nome] ?? ''])),
    );
    const [imagens, setImagens] = useState({});
    const [mensagem, setMensagem] = useState({ tipo: 'erro', texto: '' });
    const [ocupado, setOcupado] = useState(false);

    const mudar = (nome, valor) => setValores((v) => ({ ...v, [nome]: valor }));

    const enviar = async (e) => {
        e.preventDefault();
        const corpo = new FormData();
        Object.entries(valores).forEach(([nome, valor]) => corpo.append(nome, valor));
        Object.entries(imagens).forEach(([nome, arquivo]) => corpo.append(nome, arquivo));

        setOcupado(true);
        setMensagem({ tipo: 'erro', texto: '' });
        try {
            await api(caminho, { metodo: 'POST', corpo });
            setImagens({});
            onSalvo();
            setMensagem({ tipo: 'sucesso', texto: 'Alterações salvas.' });
        } catch (erro) {
            setMensagem({ tipo: 'erro', texto: erro.message });
        }
        setOcupado(false);
    };

    return (
        <form className="formulario-secoes" onSubmit={enviar}>
            <section className="painel">
                <h2>Palavra</h2>
                <CamposPrincipais valores={valores} onChange={mudar} />
            </section>
            <section className="painel">
                <h2>Imagens</h2>
                <SeletorImagens arquivos={imagens} existentes={palavra} onChange={setImagens} />
            </section>
            <section className="painel">
                <h2>Transcrição e expressões</h2>
                <CamposExtras valores={valores} onChange={mudar} />
            </section>
            <div className="barra-salvar">
                <Aviso tipo={mensagem.tipo}>{mensagem.texto}</Aviso>
                <button type="submit" className="botao" disabled={ocupado}>{ocupado ? 'Salvando…' : 'Salvar alterações'}</button>
            </div>
        </form>
    );
}

export default function PalavraEditar() {
    const { fila, id } = useParams();
    const caminho = `moderacao/${encodeURIComponent(fila)}/${encodeURIComponent(id)}`;
    const { dados, erro, recarregar } = useRecurso(caminho);

    return (
        <div className="pagina pagina--estreita">
            <Link to={`/moderacao/${fila}/${id}`} className="voltar">
                <Icone nome="esquerda" />
                Voltar à palavra
            </Link>
            <header className="titulo-pagina">
                <h1>Alterar palavra</h1>
            </header>
            <Aviso>{erro}</Aviso>
            {!dados && !erro && <Carregando />}
            {dados && <Formulario key={dados.id} palavra={dados} caminho={caminho} onSalvo={recarregar} />}
        </div>
    );
}
