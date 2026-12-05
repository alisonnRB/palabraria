export const VAZIA = {
    palavra: '',
    traducao: '',
    descricao: '',
    classificacao1: '',
    classificacao2: '',
    transcricao: '',
    expressao1: '',
    expressao2: '',
    expressao3: '',
    expressao4: '',
};

export function Campo({ rotulo, nome, valores, onChange, area = false, dica, ...resto }) {
    const Elemento = area ? 'textarea' : 'input';
    return (
        <label className="campo">
            <span>{rotulo}</span>
            <Elemento
                name={nome}
                value={valores[nome]}
                onChange={(e) => onChange(nome, e.target.value)}
                {...(area ? { rows: 5 } : { type: 'text' })}
                {...resto}
            />
            {dica && <small>{dica}</small>}
        </label>
    );
}

export function CamposPrincipais({ valores, onChange, avisoPalavra }) {
    const comum = { valores, onChange };
    return (
        <div className="grade-campos">
            <Campo {...comum} rotulo="Palavra em espanhol" nome="palavra" lang="es" maxLength={200} required dica={avisoPalavra} />
            <Campo {...comum} rotulo="Palavra em português" nome="traducao" maxLength={200} required />
            <Campo {...comum} rotulo="Campo semântico" nome="classificacao1" maxLength={200} />
            <Campo {...comum} rotulo="Segundo campo semântico (opcional)" nome="classificacao2" maxLength={200} />
            <div className="grade-campos__inteira">
                <Campo {...comum} rotulo="Descrição" nome="descricao" area maxLength={5000} required />
            </div>
        </div>
    );
}

export function CamposExtras({ valores, onChange }) {
    const comum = { valores, onChange };
    return (
        <div className="grade-campos">
            <div className="grade-campos__inteira">
                <Campo {...comum} rotulo="Transcrição fonética" nome="transcricao" maxLength={200} />
            </div>
            {[1, 2, 3, 4].map((i) => (
                <Campo {...comum} key={i} rotulo={`Expressão idiomática ${i}`} nome={`expressao${i}`} lang="es" maxLength={2000} />
            ))}
        </div>
    );
}
