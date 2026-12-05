const TRACOS = {
    busca: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4',
    menu: 'M4 7h16M4 12h16M4 17h16',
    fechar: 'M6 6l12 12M18 6L6 18',
    esquerda: 'M15 5l-7 7 7 7',
    direita: 'M9 5l7 7-7 7',
    abaixo: 'M6 9l6 6 6-6',
    mais: 'M12 5v14M5 12h14',
    certo: 'M5 12.5l4.5 4.5L19 7.5',
    lapis: 'M4 20l1-4L16 5l3 3L8 19l-4 1zM14 7l3 3',
    lixeira: 'M4 7h16M10 7V5h4v2M6 7l1 13h10l1-13M10 11v5M14 11v5',
    imagem: 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M15.5 9.5h.01',
};

export default function Icone({ nome }) {
    return (
        <svg className="icone" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d={TRACOS[nome]} />
        </svg>
    );
}
