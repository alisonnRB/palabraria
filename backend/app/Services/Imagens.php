<?php

namespace App\Services;

use App\Models\PalavraBase;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Nenhum arquivo enviado é gravado como veio: a imagem é decodificada e gerada de novo em WebP,
 * com nome escolhido pelo servidor. Isso descarta metadados e qualquer código embutido.
 */
class Imagens
{
    private const TIPOS = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    private const MAX_PIXELS = 30_000_000;
    private const MAX_LADO = 1600;

    /**
     * Grava as imagens enviadas nos campos imagem1..imagem6.
     *
     * @return array<string, string> campo => nome do arquivo criado
     */
    public function salvarEnviadas(Request $request): array
    {
        $salvas = [];

        try {
            foreach (PalavraBase::IMAGENS as $campo) {
                if ($arquivo = $request->file($campo)) {
                    $salvas[$campo] = $this->salvar($arquivo);
                }
            }
        } catch (Throwable $e) {
            $this->apagar($salvas);
            throw $e;
        }

        return $salvas;
    }

    public function salvar(UploadedFile $arquivo): string
    {
        return $this->regravar($arquivo->getPathname());
    }

    /** Recodifica o arquivo em WebP dentro da pasta de imagens e devolve o nome novo. */
    public function regravar(string $origem): string
    {
        $info = @getimagesize($origem);
        abort_unless($info && in_array($info[2], self::TIPOS, true), 422, 'Use imagens JPG, PNG ou WebP.');
        abort_if($info[0] * $info[1] > self::MAX_PIXELS, 422, 'A resolução da imagem é grande demais (máximo de 30 megapixels).');

        $imagem = @imagecreatefromstring((string) file_get_contents($origem));
        abort_unless((bool) $imagem, 422, 'O arquivo de imagem está corrompido.');

        // Reduz antes de girar, para gastar menos memória.
        $escala = self::MAX_LADO / max(imagesx($imagem), imagesy($imagem));
        if ($escala < 1) {
            $imagem = imagescale($imagem, max(1, (int) round(imagesx($imagem) * $escala)), max(1, (int) round(imagesy($imagem) * $escala)));
        }

        // Respeita a orientação das fotos de celular, já que os metadados serão descartados.
        if ($info[2] === IMAGETYPE_JPEG) {
            $angulo = match ((int) (@exif_read_data($origem)['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angulo !== 0) {
                $imagem = imagerotate($imagem, $angulo, 0);
            }
        }

        imagepalettetotruecolor($imagem);
        imagealphablending($imagem, false);
        imagesavealpha($imagem, true);

        ob_start();
        imagewebp($imagem, null, 82);
        $nome = 'img_'.bin2hex(random_bytes(16)).'.webp';
        $this->disco()->put($nome, (string) ob_get_clean());

        return $nome;
    }

    public function apagar(array $nomes): void
    {
        foreach (array_filter($nomes) as $nome) {
            $this->disco()->delete(basename($nome));
        }
    }

    private function disco(): Filesystem
    {
        return Storage::disk('uploads');
    }
}
