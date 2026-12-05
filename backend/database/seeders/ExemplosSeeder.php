<?php

namespace Database\Seeders;

use App\Models\Palavra;
use App\Models\PalavraBase;
use App\Models\PalavraPendente;
use App\Models\Usuario;
use App\Services\Imagens;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Contas e palavras para testes. Pode rodar de novo: os exemplos anteriores são substituídos.
 *
 *   docker compose exec api php artisan db:seed --class=ExemplosSeeder --force
 *   docker compose exec api php artisan exemplos:remover
 */
class ExemplosSeeder extends Seeder
{
    private const CONTAS = [
        'exemplo.professora' => Usuario::MODERADOR,
        'exemplo.bolsista' => Usuario::MODERADOR,
        'exemplo.turma' => Usuario::INSTITUICAO,
    ];

    public function __construct(private readonly Imagens $imagens) {}

    public function run(): void
    {
        $this->remover();

        $informada = (string) env('EXEMPLOS_SENHA');
        $senha = strlen($informada) >= 10 ? $informada : Str::password(16, symbols: false);

        $contas = [];
        foreach (self::CONTAS as $nome => $tipo) {
            $contas[$nome] = Usuario::create(['user' => $nome, 'senha' => Hash::make($senha), 'tipo' => $tipo, 'cadastrante' => 0]);
        }

        $autores = [$contas['exemplo.professora'], $contas['exemplo.bolsista']];
        foreach ($this->publicadas() as $indice => $dados) {
            $this->criar(Palavra::class, $dados, $autores[$indice % 2]);
        }
        foreach ($this->pendentes() as $dados) {
            $this->criar(PalavraPendente::class, $dados, $contas['exemplo.turma']);
        }

        $this->command?->info('Contas de exemplo: '.implode(', ', array_keys(self::CONTAS)));
        $this->command?->info(
            $senha === $informada ? 'Senha: a definida em EXEMPLOS_SENHA (arquivo .env).' : "Senha das três contas: $senha",
        );
    }

    /** Apaga as contas de exemplo e tudo o que elas cadastraram. */
    public function remover(): void
    {
        foreach (Usuario::whereIn('user', array_keys(self::CONTAS))->get() as $conta) {
            foreach ([...$conta->palavras()->get(), ...$conta->palavrasPendentes()->get()] as $palavra) {
                $this->imagens->apagar($palavra->nomesDasImagens());
                $palavra->delete();
            }
            $conta->sessoes()->delete();
            $conta->delete();
        }
    }

    /**
     * @param class-string<PalavraBase> $modelo
     */
    private function criar(string $modelo, array $dados, Usuario $autor): void
    {
        [$palavra, $traducao, $campo, $fotos, $descricao, $expressoes] = $dados;

        $registro = [
            ...array_fill_keys(PalavraBase::TEXTOS, ''),
            'palavra' => $palavra,
            'traducao' => $traducao,
            'descricao' => $descricao,
            'classificacao1' => $campo,
            'cadastrante' => $autor->id,
        ];
        foreach ($expressoes as $i => $expressao) {
            $registro['expressao'.($i + 1)] = $expressao;
        }
        foreach ($fotos as $i => $foto) {
            $registro['imagem'.($i + 1)] = $this->imagens->regravar(__DIR__."/imagens/$foto.webp");
        }

        $modelo::create($registro);
    }

    /** [palavra, tradução, campo semântico, fotos, descrição, expressões] */
    private function publicadas(): array
    {
        return [
            ['montaña', 'montanha', 'natureza', ['bolivia', 'nicaragua'], 'Grande elevação natural do terreno, mais alta que uma colina.', ['Hacer una montaña de un grano de arena.', 'Mover montañas.']],
            ['lago', 'lago', 'natureza', ['el-salvador', 'bolivia'], 'Grande porção de água cercada de terra por todos os lados.', []],
            ['isla', 'ilha', 'natureza', ['honduras'], 'Porção de terra cercada de água.', ['En cada isla, su costumbre.']],
            ['playa', 'praia', 'natureza', ['peru', 'costa-rica'], 'Faixa de areia ou pedras à beira do mar.', []],
            ['atardecer', 'entardecer', 'tempo', ['guatemala'], 'Fim da tarde, quando o sol se põe.', ['Al caer la tarde.']],
            ['flor', 'flor', 'natureza', ['costa-rica'], 'Parte da planta que dá origem ao fruto, geralmente colorida e perfumada.', ['La flor y nata.', 'En la flor de la vida.']],
            ['cielo', 'céu', 'natureza', ['nicaragua'], 'Espaço que vemos sobre nós, onde estão o sol, a lua e as nuvens.', ['Estar en el séptimo cielo.', 'Llovido del cielo.']],
            ['ciudad', 'cidade', 'lugares', ['panama', 'guine-equatorial'], 'Povoação grande, com ruas, edifícios, comércio e serviços.', []],
            ['calle', 'rua', 'lugares', ['equador'], 'Via pública entre casas ou edifícios.', ['Quedarse en la calle.', 'Echar por la calle de en medio.']],
            ['catedral', 'catedral', 'arquitetura', ['colombia'], 'Igreja principal de uma diocese, onde fica a sede do bispo.', []],
            ['palacio', 'palácio', 'arquitetura', ['mexico', 'paraguai'], 'Construção grande e luxuosa, sede de governo ou antiga residência da nobreza.', ['Las cosas de palacio van despacio.']],
            ['torre', 'torre', 'arquitetura', ['porto-rico', 'republica-dominicana'], 'Construção alta e estreita, usada como defesa, mirante ou campanário.', []],
            ['coche', 'carro', 'transporte', ['cuba'], 'Veículo com motor e rodas para transportar pessoas.', ['Ir en el coche de San Fernando.']],
            ['plaza', 'praça', 'lugares', ['uruguai'], 'Espaço público amplo dentro de uma povoação, cercado de construções.', []],
        ];
    }

    private function pendentes(): array
    {
        return [
            ['edificio', 'prédio', 'arquitetura', ['espanha'], 'Construção de vários andares para moradia ou trabalho.', []],
            ['jardín', 'jardim', 'natureza', ['venezuela'], 'Terreno onde se cultivam plantas ornamentais.', []],
            ['volcán', 'vulcão', 'natureza', ['nicaragua'], 'Abertura na crosta terrestre por onde saem lava, cinzas e gases.', ['Estar sobre un volcán.']],
            ['monumento', 'monumento', 'arquitetura', ['argentina', 'uruguai'], 'Obra construída para lembrar uma pessoa ou um acontecimento.', []],
        ];
    }
}
