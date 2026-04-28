<?php

namespace Asnec\Settings\App\Console\Commands;

use Illuminate\Console\Command;

class FontsDownloadCommand extends Command
{
    protected $signature   = 'fonts:download';
    protected $description = 'Télécharge les polices Google Fonts (TTF) pour les modèles de factures';

    private array $fonts = [
        // Modèle 3 — Plus Jakarta Sans + Great Vibes
        'PlusJakartaSans-Regular.ttf'   => 'Plus+Jakarta+Sans:ital,wght@0,400',
        'PlusJakartaSans-SemiBold.ttf'  => 'Plus+Jakarta+Sans:ital,wght@0,600',
        'PlusJakartaSans-Bold.ttf'      => 'Plus+Jakarta+Sans:ital,wght@0,700',
        'PlusJakartaSans-ExtraBold.ttf' => 'Plus+Jakarta+Sans:ital,wght@0,800',
        'GreatVibes-Regular.ttf'        => 'Great+Vibes:ital,wght@0,400',
        // Modèle 4 — DM Serif Display + Manrope
        'DMSerifDisplay-Regular.ttf'    => 'DM+Serif+Display:ital,wght@0,400',
        'Manrope-Regular.ttf'           => 'Manrope:ital,wght@0,400',
        'Manrope-SemiBold.ttf'          => 'Manrope:ital,wght@0,600',
        'Manrope-Bold.ttf'              => 'Manrope:ital,wght@0,700',
        // Modèles 5 & 6 — Outfit + Caveat
        'Outfit-Regular.ttf'            => 'Outfit:ital,wght@0,400',
        'Outfit-SemiBold.ttf'           => 'Outfit:ital,wght@0,600',
        'Outfit-Bold.ttf'               => 'Outfit:ital,wght@0,700',
        'Outfit-ExtraBold.ttf'          => 'Outfit:ital,wght@0,800',
        'Caveat-SemiBold.ttf'           => 'Caveat:ital,wght@0,600',
        'Caveat-Bold.ttf'               => 'Caveat:ital,wght@0,700',
    ];

    // User-Agents à essayer pour forcer le format TTF (truetype)
    private array $userAgents = [
        'Mozilla/4.0 (compatible; MSIE 6.0; Windows NT 5.1)',          // IE6 → TTF garanti
        'Mozilla/5.0 (Windows NT 5.1; rv:31.0) Gecko/20100101 Firefox/31.0', // Firefox 31
        'Mozilla/5.0 (compatible; MSIE 9.0; Windows NT 6.1; Trident/5.0)',    // IE9
    ];

    public function handle(): int
    {
        $fontsDir = storage_path('app/fonts');
        if (!is_dir($fontsDir)) {
            mkdir($fontsDir, 0755, true);
        }

        $this->info('Téléchargement des polices vers storage/app/fonts/');
        $this->newLine();

        $downloaded = 0;
        $skipped    = 0;
        $failed     = 0;

        foreach ($this->fonts as $filename => $family) {
            $path = "{$fontsDir}/{$filename}";

            if (file_exists($path)) {
                $this->line("  <fg=green>✓</> {$filename} <fg=gray>(déjà présent)</>");
                $skipped++;
                continue;
            }

            $fontUrl = null;

            // Essayer chaque UA jusqu'à trouver une URL TTF/truetype
            foreach ($this->userAgents as $ua) {
                $cssUrl = "https://fonts.googleapis.com/css2?family={$family}&display=swap";
                $css    = $this->fetchUrl($cssUrl, $ua);

                if (!$css) continue;

                // Chercher n'importe quelle URL fonts.gstatic.com dans le CSS
                if (preg_match('#url\((https://fonts\.gstatic\.com/[^)]+)\)#i', $css, $m)) {
                    $fontUrl = $m[1];
                    break;
                }
            }

            if (!$fontUrl) {
                $this->warn("  ✗ {$filename} — URL TTF introuvable dans le CSS");
                $failed++;
                continue;
            }

            $fontData = $this->fetchUrl($fontUrl, $this->userAgents[0]);
            if (!$fontData) {
                $this->warn("  ✗ {$filename} — impossible de télécharger le fichier");
                $failed++;
                continue;
            }

            file_put_contents($path, $fontData);
            $ko = number_format(strlen($fontData) / 1024, 1);
            $this->line("  <fg=green>✓</> {$filename} <fg=gray>({$ko} Ko)</>");
            $downloaded++;
        }

        $this->newLine();
        $this->info("Terminé — {$downloaded} téléchargées, {$skipped} déjà présentes, {$failed} échouées.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function fetchUrl(string $url, string $ua): string|false
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER     => ['Accept: text/css,*/*'],
            ]);
            $result = curl_exec($ch);
            curl_close($ch);
            return $result ?: false;
        }

        $ctx = stream_context_create([
            'http' => ['header' => "User-Agent: {$ua}\r\n", 'timeout' => 30],
            'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        return @file_get_contents($url, false, $ctx);
    }
}
