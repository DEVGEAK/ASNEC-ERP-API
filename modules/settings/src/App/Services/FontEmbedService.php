<?php

namespace Asnec\Settings\App\Services;

class FontEmbedService
{
    /**
     * Plus utilisé — les polices sont chargées via fontDir/installed-fonts.json dans FactureTemplateService.
     * Conservé pour ne pas casser les templates existants ($embeddedFontsCss retourne toujours '').
     */
    private array $modelFonts = [
        1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => [],
    ];

    /**
     * Génère le CSS @font-face avec les polices encodées en base64
     * pour un modèle donné (usage PDF dompdf).
     */
    public function getCssForModel(int $modele): string
    {
        $fonts    = $this->modelFonts[$modele] ?? [];
        $fontsDir = storage_path('app/fonts');
        $css      = '';

        foreach ($fonts as $font) {
            $path = "{$fontsDir}/{$font['file']}";
            if (!file_exists($path)) {
                continue; // police non téléchargée — dompdf utilisera le fallback
            }

            $b64  = base64_encode(file_get_contents($path));
            $css .= "@font-face {\n";
            $css .= "    font-family: '{$font['family']}';\n";
            $css .= "    src: url('data:font/truetype;base64,{$b64}') format('truetype');\n";
            $css .= "    font-weight: {$font['weight']};\n";
            $css .= "    font-style: {$font['style']};\n";
            $css .= "}\n";
        }

        return $css;
    }

    /** Vérifie qu'une police est présente sur le disque */
    public function isFontAvailable(string $filename): bool
    {
        return file_exists(storage_path("app/fonts/{$filename}"));
    }

    /** Retourne la liste des polices manquantes pour un modèle */
    public function getMissingFonts(int $modele): array
    {
        $missing = [];
        foreach ($this->modelFonts[$modele] ?? [] as $font) {
            if (!$this->isFontAvailable($font['file'])) {
                $missing[] = $font['file'];
            }
        }
        return $missing;
    }
}
