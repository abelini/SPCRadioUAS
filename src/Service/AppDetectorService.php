<?php
declare(strict_types=1);

namespace SPC\Service;

/**
 * Detecta y normaliza las aplicaciones de origen de los hits de streaming.
 *
 * Los clientes envían un slug crudo como referer (android, radiouasskill,
 * rrum-ios-app...). Este servicio lo traduce a un nombre visible para el panel,
 * sin agrupar: cada slug distinto conserva su propia fila.
 */
class AppDetectorService
{
    /**
     * Nombres visibles para slugs conocidos.
     *
     * @var array<string, string>
     */
    private const array ALIASES = [
        'android' => 'RadioUAS Android',
        'radiouas' => 'RadioUAS',
        'radiouasskill' => 'RadioUAS Alexa Skill',
        'alexa' => 'Alexa',
        'rrum-ios-app' => 'RRUM iOS',
        'rrum-android-app' => 'RRUM Android',
        'spcmonitor' => 'SPC Monitor',
        'spc-monitor' => 'SPC Monitor',
        'autostereo' => 'Autostereo',
        'sunaad' => 'Sunaad',
        'tunejourney' => 'TuneJourney',
        'emby' => 'Emby',
    ];

    /**
     * Reglas de respaldo para slugs no listados. El orden importa:
     * la primera coincidencia gana (rrum antes que android).
     *
     * @var array<string, string>
     */
    private const array PATTERNS = [
        '/rrum/' => 'RRUM (app)',
        '/skill|alexa/' => 'Alexa (skill)',
        '/android/' => 'Android (app)',
    ];

    /**
     * Añade la clave 'identified' con el nombre visible a cada app.
     *
     * @param array<int, array<string, mixed>> $apps Filas con al menos la clave 'referer'.
     * @return array<int, array<string, mixed>>
     */
    public function identify(array $apps): array
    {
        foreach ($apps as &$app) {
            $referer = array_key_exists('referer', $app) ? (string)$app['referer'] : '';
            $app['identified'] = $this->analyzeSingle($referer);
        }
        unset($app);

        return $apps;
    }

    /**
     * Resuelve el nombre visible de un slug: alias exacto, patrón o prettificado.
     *
     * @param string $referer Slug crudo enviado por la app.
     * @return string Nombre visible.
     */
    private function analyzeSingle(string $referer): string
    {
        $normalized = strtolower(trim($referer));

        if (array_key_exists($normalized, self::ALIASES)) {
            return self::ALIASES[$normalized];
        }

        foreach (self::PATTERNS as $regex => $name) {
            if (preg_match($regex, $normalized) === 1) {
                return $name;
            }
        }

        return $this->prettify($normalized);
    }

    /**
     * Convierte un slug desconocido en un nombre legible (mi-app-x → Mi App X).
     *
     * @param string $referer Slug crudo normalizado.
     * @return string Nombre legible.
     */
    private function prettify(string $referer): string
    {
        $words = trim((string)preg_replace('/\s+/', ' ', str_replace(['.', '-', '_', '/'], ' ', $referer)));

        if ($words === '') {
            return 'Desconocida';
        }

        return ucwords($words);
    }
}
