import { useNavigate } from 'react-router';

import Icone from './Icone.jsx';

/** Formulário que leva para a página de resultados. */
export default function CampoBusca({ compacto = false }) {
    const navegar = useNavigate();

    const enviar = (e) => {
        e.preventDefault();
        const formulario = e.currentTarget;
        const termo = new FormData(formulario).get('q').trim();
        formulario.reset();
        navegar(termo ? `/busca?q=${encodeURIComponent(termo)}` : '/busca');
    };

    return (
        <form role="search" className={compacto ? 'campo-busca campo-busca--compacto' : 'campo-busca'} onSubmit={enviar}>
            <Icone nome="busca" />
            <input type="search" name="q" aria-label="Palavra para buscar" maxLength={100} placeholder={compacto ? 'Buscar palavra…' : 'Busque em espanhol ou português'} />
            {!compacto && <button type="submit" className="botao">Buscar</button>}
        </form>
    );
}
