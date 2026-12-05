<?php

declare(strict_types=1);

namespace Palabraria;

/**
 * Nenhum arquivo enviado é gravado como veio: a imagem é decodificada e gerada de novo em WebP,
 * com nome escolhido pelo servidor. Isso descarta metadados e qualquer código embutido.
 */
final class Imagens
{
    private const TIPOS = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    private const MAX_BYTES = 6 * 1024 * 1024;
    private const MAX_PIXELS = 30_000_000;
    private const MAX_LADO = 1600;

    public static function pasta(): string
    {
        return getenv('UPLOAD_DIR') ?: '/var/uploads';
    }

    /**
     * Grava as imagens enviadas nos campos imagem1..imagem6.
     *
     * @return array<string, string> campo => nome do arquivo criado
     */
    public static function salvarEnviadas(): array
    {
        $salvas = [];

        try {
            for ($i = 1; $i <= 6; $i++) {
                $arquivo = $_FILES["imagem$i"] ?? null;
                if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $salvas["imagem$i"] = self::salvar($arquivo);
            }
        } catch (\Throwable $e) {
            self::apagar($salvas);
            throw $e;
        }

        return $salvas;
    }

    public static function apagar(array $nomes): void
    {
        foreach ($nomes as $nome) {
            if (!is_string($nome) || $nome === '') {
                continue;
            }
            $caminho = self::pasta() . '/' . basename($nome);
            if (is_file($caminho)) {
                unlink($caminho);
            }
        }
    }

    private static function salvar(array $arquivo): string
    {
        if (is_array($arquivo['error'])) {
            throw new HttpError(422, 'Envio de imagem inválido.');
        }
        if (in_array($arquivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $arquivo['size'] > self::MAX_BYTES) {
            throw new HttpError(413, 'Cada imagem pode ter no máximo 6 MB.');
        }
        if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
            throw new HttpError(422, 'Não foi possível receber a imagem.');
        }

        $info = @getimagesize($arquivo['tmp_name']);
        if (!$info || !in_array($info[2], self::TIPOS, true)) {
            throw new HttpError(422, 'Use imagens JPG, PNG ou WebP.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new HttpError(422, 'A resolução da imagem é grande demais (máximo de 30 megapixels).');
        }

        $imagem = @imagecreatefromstring((string) file_get_contents($arquivo['tmp_name']));
        if (!$imagem) {
            throw new HttpError(422, 'O arquivo de imagem está corrompido.');
        }

        // Reduz antes de girar, para gastar menos memória.
        $escala = min(1, self::MAX_LADO / max(imagesx($imagem), imagesy($imagem)));
        if ($escala < 1) {
            $imagem = imagescale($imagem, max(1, (int) round(imagesx($imagem) * $escala)), max(1, (int) round(imagesy($imagem) * $escala)));
        }

        // Respeita a orientação das fotos de celular, já que os metadados serão descartados.
        if ($info[2] === IMAGETYPE_JPEG) {
            $angulo = match ((int) (@exif_read_data($arquivo['tmp_name'])['Orientation'] ?? 1)) {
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

        $nome = 'img_' . bin2hex(random_bytes(16)) . '.webp';
        if (!imagewebp($imagem, self::pasta() . '/' . $nome, 82)) {
            throw new \RuntimeException('Falha ao gravar a imagem em ' . self::pasta());
        }

        return $nome;
    }
}
