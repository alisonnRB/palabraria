import { useAuth } from '../auth.jsx';
import CartaoPalavra from './CartaoPalavra.jsx';
import { Vazio } from './Feedback.jsx';

export default function Contribuicoes({ aprovadas, pendentes }) {
    const { modera } = useAuth();

    const lista = (titulo, palavras, destino) => (
        <section className="secao">
            <div className="secao__topo">
                <h2>
                    {titulo} <span className="contagem">{palavras.length}</span>
                </h2>
            </div>
            {palavras.length ? (
                <div className="grade">
                    {palavras.map((p) => <CartaoPalavra key={p.id} palavra={p} para={destino?.(p.id)} />)}
                </div>
            ) : (
                <Vazio>Não há contribuições.</Vazio>
            )}
        </section>
    );

    return (
        <>
            {lista('Contribuições aprovadas', aprovadas, (id) => `/palavra/${id}`)}
            {lista('Aguardando moderação', pendentes, modera ? (id) => `/moderacao/pendentes/${id}` : null)}
        </>
    );
}
