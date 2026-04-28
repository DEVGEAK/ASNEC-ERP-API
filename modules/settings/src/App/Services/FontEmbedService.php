<?php

namespace Asnec\Settings\App\Services;

class FontEmbedService
{
    /** Polices requises par modèle de facture (vide = polices système) */
    private array $modelFonts = [
        1 => [], // Helvetica/Arial → DejaVu Sans (dompdf built-in)
        2 => [], // idem
        3 => [
            ['file' => 'PlusJakartaSans-Regular.ttf',   'family' => 'Plus Jakarta Sans', 'weight' => '400', 'style' => 'normal'],
            ['file' => 'PlusJakartaSans-SemiBold.ttf',  'family' => 'Plus Jakarta Sans', 'weight' => '600', 'style' => 'normal'],
            ['file' => 'PlusJakartaSans-Bold.ttf',      'family' => 'Plus Jakarta Sans', 'weight' => '700', 'style' => 'normal'],
            ['file' => 'PlusJakartaSans-ExtraBold.ttf', 'family' => 'Plus Jakarta Sans', 'weight' => '800', 'style' => 'normal'],
            ['file' => 'GreatVibes-Regular.ttf',         'family' => 'Great Vibes',       'weight' => '400', 'style' => 'normal'],
        ],
        4 => [
            ['file' => 'DMSerifDisplay-Regular.ttf',    'family' => 'DM Serif Display',  'weight' => '400', 'style' => 'normal'],
            ['file' => 'Manrope-Regular.ttf',           'family' => 'Manrope',           'weight' => '400', 'style' => 'normal'],
            ['file' => 'Manrope-SemiBold.ttf',          'family' => 'Manrope',           'weight' => '600', 'style' => 'normal'],
            ['file' => 'Manrope-Bold.ttf',              'family' => 'Manrope',           'weight' => '700', 'style' => 'normal'],
        ],
        5 => [
            ['file' => 'Outfit-Regular.ttf',            'family' => 'Outfit',            'weight' => '400', 'style' => 'normal'],
            ['file' => 'Outfit-SemiBold.ttf',           'family' => 'Outfit',            'weight' => '600', 'style' => 'normal'],
            ['file' => 'Outfit-Bold.ttf',               'family' => 'Outfit',            'weight' => '700', 'style' => 'normal'],
            ['file' => 'Outfit-ExtraBold.ttf',          'family' => 'Outfit',            'weight' => '800', 'style' => 'normal'],
        ],
        6 => [
            ['file' => 'Outfit-Regular.ttf',            'family' => 'Outfit',            'weight' => '400', 'style' => 'normal'],
            ['file' => 'Outfit-SemiBold.ttf',           'family' => 'Outfit',            'weight' => '600', 'style' => 'normal'],
            ['file' => 'Outfit-Bold.ttf',               'family' => 'Outfit',            'weight' => '700', 'style' => 'normal'],
            ['file' => 'Outfit-ExtraBold.ttf',          'family' => 'Outfit',            'weight' => '800', 'style' => 'normal'],
            ['file' => 'Caveat-SemiBold.ttf',           'family' => 'Caveat',            'weight' => '600', 'style' => 'normal'],
            ['file' => 'Caveat-Bold.ttf',               'family' => 'Caveat',            'weight' => '700', 'style' => 'normal'],
        ],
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
