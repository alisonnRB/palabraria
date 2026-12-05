import { useEffect, useMemo, useState } from 'react';

import { urlImagem } from '../api.js';
import { Aviso } from './Feedback.jsx';
import Icone from './Icone.jsx';

const TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
const MAXIMO = 6 * 1024 * 1024;

function Espaco({ numero, arquivo, existente, onEscolher }) {
    const previa = useMemo(() => (arquivo ? URL.createObjectURL(arquivo) : null), [arquivo]);
    useEffect(() => () => previa && URL.revokeObjectURL(previa), [previa]);

    const imagem = previa ?? (existente ? urlImagem(existente) : null);

    return (
        <label className="imagens__espaco">
            {imagem ? <img src={imagem} alt={`Imagem ${numero}`} /> : <Icone nome="imagem" />}
            <span className="imagens__legenda">{imagem ? 'Trocar' : 'Adicionar'} imagem {numero}</span>
            <input
                type="file"
                className="so-leitor"
                accept={TIPOS.join(',')}
                onChange={(e) => {
                    onEscolher(e.target.files[0]);
                    e.target.value = '';
                }}
            />
        </label>
    );
}

/** Seis espaços de imagem. `arquivos` é um objeto { imagem1: File, ... }. */
export default function SeletorImagens({ arquivos, existentes = {}, onChange }) {
    const [erro, setErro] = useState('');

    const escolher = (campo, arquivo) => {
        if (!arquivo) return;
        if (!TIPOS.includes(arquivo.type)) return setErro('Use imagens JPG, PNG ou WebP.');
        if (arquivo.size > MAXIMO) return setErro('Cada imagem pode ter no máximo 6 MB.');
        setErro('');
        return onChange({ ...arquivos, [campo]: arquivo });
    };

    return (
        <>
            <p className="discreto">Até 6 imagens, em JPG, PNG ou WebP, com no máximo 6 MB cada.</p>
            <Aviso>{erro}</Aviso>
            <div className="imagens">
                {[1, 2, 3, 4, 5, 6].map((i) => (
                    <Espaco
                        key={i}
                        numero={i}
                        arquivo={arquivos[`imagem${i}`]}
                        existente={existentes[`imagem${i}`]}
                        onEscolher={(arquivo) => escolher(`imagem${i}`, arquivo)}
                    />
                ))}
            </div>
        </>
    );
}
