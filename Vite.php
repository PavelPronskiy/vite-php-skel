<?php

require __DIR__ . '/vendor/autoload.php';

class Vite
{
    private string $distPath;
    private string $baseUrl;
    private array $manifest;

    private string $devServerHost;
    private int $devServerPort;

    public function __construct(
        string $distPath,
        string $baseUrl = '/dist/'
    ) {
        $this->distPath = rtrim($distPath, '/');
        $this->baseUrl = rtrim($baseUrl, '/') . '/';

		$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
		$dotenv->load();

        $this->devServerHost = $_ENV['VITE_DEV_SERVER_HOST'] ?: '127.0.0.1';
        $this->devServerPort = (int) ($_ENV['VITE_DEV_SERVER_PORT'] ?: 5173);

        $manifestPath = $this->distPath . '/.vite/manifest.json';

        if (!is_file($manifestPath)) {
            throw new RuntimeException(
                "Vite manifest not found: {$manifestPath}"
            );
        }

        $content = file_get_contents($manifestPath);

        if ($content === false) {
            throw new RuntimeException(
                "Unable to read Vite manifest: {$manifestPath}"
            );
        }

        $this->manifest = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * Определяет режим запуска Vite.
     *
     * dev  - Vite dev server доступен
     * prod - Vite dev server недоступен
     */
    public function getRunMode(): string
    {
        $connection = @fsockopen(
            $this->devServerHost,
            $this->devServerPort,
            $errno,
            $errstr,
            0.2
        );

        if ($connection !== false) {
            fclose($connection);

            return 'dev';
        }

        return 'prod';
    }

    /**
     * CSS для entry.
     */
    public function css(string $entry): string
    {
        $chunk = $this->getEntry($entry);

        $html = '';

        foreach ($chunk['css'] ?? [] as $css) {
            $html .= sprintf(
                '<link rel="stylesheet" href="%s">%s',
                htmlspecialchars(
                    $this->baseUrl . $css,
                    ENT_QUOTES,
                    'UTF-8'
                ),
                PHP_EOL
            );
        }

        return $html;
    }

    /**
     * JS для entry.
     */
    public function js(string $entry): string
    {
        $chunk = $this->getEntry($entry);

        if (empty($chunk['file'])) {
            return '';
        }

        return sprintf(
            '<script type="module" src="%s"></script>%s',
            htmlspecialchars(
                $this->baseUrl . $chunk['file'],
                ENT_QUOTES,
                'UTF-8'
            ),
            PHP_EOL
        );
    }

    public function tags(): string
    {
    	return $this->getRunMode() === 'dev' ? '<script type="module" src="' . $_ENV['VITE_DOMAIN_SITE'] . '/@vite/client"></script><script type="module" src="' . $_ENV['VITE_DOMAIN_SITE'] . '/src/index.js"></script>' : $this->tagsProd('src/index.js');
    }

    /**
     * CSS + JS.
     */
    public function tagsProd(string $entry): string
    {
        return $this->css($entry)
             . $this->js($entry);
    }

    private function getEntry(string $entry): array
    {
        if (!isset($this->manifest[$entry])) {
            throw new RuntimeException(
                "Vite entry not found in manifest: {$entry}"
            );
        }

        return $this->manifest[$entry];
    }
}
