import { useEffect, useRef, useState } from 'react';

import { Aviso } from './Feedback.jsx';

/** Diálogo nativo de confirmação: prende o foco e fecha com Esc. */
export default function Confirmacao({ titulo, children, rotulo, perigo = false, onConfirmar, onFechar }) {
    const dialogo = useRef(null);
    const [ocupado, setOcupado] = useState(false);
    const [erro, setErro] = useState('');

    useEffect(() => {
        if (!dialogo.current.open) dialogo.current.showModal();
    }, []);

    const confirmar = async () => {
        setOcupado(true);
        setErro('');
        try {
            await onConfirmar();
        } catch (e) {
            setErro(e.message);
            setOcupado(false);
        }
    };

    return (
        <dialog ref={dialogo} className="dialogo" onClose={onFechar}>
            <h2>{titulo}</h2>
            <p>{children}</p>
            <Aviso>{erro}</Aviso>
            <div className="acoes">
                <button type="button" className="botao botao--secundario" onClick={() => dialogo.current.close()}>
                    Cancelar
                </button>
                <button type="button" className={perigo ? 'botao botao--perigo-cheio' : 'botao'} disabled={ocupado} onClick={confirmar}>
                    {rotulo}
                </button>
            </div>
        </dialog>
    );
}
