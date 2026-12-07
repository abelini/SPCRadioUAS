<?php
declare(strict_types=1);

namespace SPC\Test\TestCase\Service;

use Cake\TestSuite\TestCase;
use SPC\Service\AppDetectorService;

/**
 * SPC\Service\AppDetectorService Test Case
 */
class AppDetectorServiceTest extends TestCase
{
    /**
     * @var \SPC\Service\AppDetectorService
     */
    private AppDetectorService $detector;

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->detector = new AppDetectorService();
    }

    /**
     * Un slug conocido se traduce y conserva sus datos originales.
     *
     * @return void
     */
    public function testIdentifyKnownAlias(): void
    {
        $result = $this->detector->identify([['referer' => 'android', 'total' => 10]]);

        $this->assertSame('RadioUAS Android', $result[0]['identified']);
        $this->assertSame('android', $result[0]['referer']);
        $this->assertSame(10, $result[0]['total']);
    }

    /**
     * El alias se resuelve sin importar mayúsculas ni espacios.
     *
     * @return void
     */
    public function testIdentifyIgnoresCaseAndSpaces(): void
    {
        $result = $this->detector->identify([['referer' => ' Android ']]);

        $this->assertSame('RadioUAS Android', $result[0]['identified']);
    }

    /**
     * Los slugs no listados usan los patrones de respaldo.
     *
     * @return void
     */
    public function testIdentifyPatternFallback(): void
    {
        $result = $this->detector->identify([
            ['referer' => 'rrum-tv-app'],
            ['referer' => 'mi-skill'],
            ['referer' => 'otra-android-app'],
        ]);

        $this->assertSame('RRUM (app)', $result[0]['identified']);
        $this->assertSame('Alexa (skill)', $result[1]['identified']);
        $this->assertSame('Android (app)', $result[2]['identified']);
    }

    /**
     * Un slug desconocido se muestra prettificado.
     *
     * @return void
     */
    public function testIdentifyPrettifiesUnknownSlug(): void
    {
        $result = $this->detector->identify([['referer' => 'mi-app_nueva']]);

        $this->assertSame('Mi App Nueva', $result[0]['identified']);
    }

    /**
     * Sin referer (o vacío) se muestra como desconocida sin lanzar errores.
     *
     * @return void
     */
    public function testIdentifyWithoutReferer(): void
    {
        $result = $this->detector->identify([['total' => 1], ['referer' => '']]);

        $this->assertSame('Desconocida', $result[0]['identified']);
        $this->assertSame('Desconocida', $result[1]['identified']);
    }

    /**
     * No agrupa: cada slug conserva su propia fila.
     *
     * @return void
     */
    public function testIdentifyDoesNotGroupApps(): void
    {
        $result = $this->detector->identify([
            ['referer' => 'rrum-android-app', 'total' => 42],
            ['referer' => 'rrum-android-', 'total' => 3],
        ]);

        $this->assertCount(2, $result);
        $this->assertSame('RRUM Android', $result[0]['identified']);
        $this->assertSame('RRUM (app)', $result[1]['identified']);
    }
}
