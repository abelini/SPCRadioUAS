<?php
declare(strict_types=1);

namespace SPC\Test\TestCase\Command;

use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\I18n\DateTime;
use Cake\TestSuite\TestCase;

/**
 * SPC\Command\PurgeStreamHitsCommand Test Case
 *
 * @link \SPC\Command\PurgeStreamHitsCommand
 */
class PurgeStreamHitsCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.StreamHits',
        'app.StreamHitsArchives',
    ];

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        DateTime::setTestNow();

        parent::tearDown();
    }

    /**
     * Archiva los meses completos anteriores al corte y borra sus filas.
     *
     * @return void
     */
    public function testPurgeArchivesOldMonthsAndDeletesRawHits(): void
    {
        DateTime::setTestNow(new DateTime('2026-09-15 12:00:00'));

        $this->exec('stream_hits purge');

        $this->assertExitCode(0);
        $this->assertOutputContains('2026-04 archivado');
        $this->assertOutputContains('2026-05 archivado');

        $archives = $this->fetchTable('StreamHitsArchives')->find()->orderBy(['period' => 'ASC'])->all();
        $this->assertCount(2, $archives);

        $april = $archives->first();
        $this->assertSame('2026-04-01', $april->period->format('Y-m-d'));
        $this->assertSame(6, (int)$april->totalHits);
        $this->assertSame(3, (int)$april->audioHits);
        $this->assertSame(3, (int)$april->videoHits);
        $this->assertSame('android', $april->tops['tops']['topApps'][0]['referer']);
        $this->assertSame('Culiacán', $april->tops['geo'][0]['city']);

        $this->assertSame(0, $this->fetchTable('StreamHits')->find()->count());
    }

    /**
     * Una segunda corrida no duplica archivos.
     *
     * @return void
     */
    public function testPurgeIsIdempotent(): void
    {
        DateTime::setTestNow(new DateTime('2026-09-15 12:00:00'));

        $this->exec('stream_hits purge');
        $this->exec('stream_hits purge');

        $this->assertExitCode(0);
        $this->assertOutputContains('ya archivado');
        $this->assertSame(2, $this->fetchTable('StreamHitsArchives')->find()->count());
    }

    /**
     * Con --dry-run no escribe ni borra nada.
     *
     * @return void
     */
    public function testPurgeDryRunDoesNotModifyData(): void
    {
        DateTime::setTestNow(new DateTime('2026-09-15 12:00:00'));

        $this->exec('stream_hits purge --dry-run');

        $this->assertExitCode(0);
        $this->assertOutputContains('se archivaría');
        $this->assertSame(0, $this->fetchTable('StreamHitsArchives')->find()->count());
        $this->assertSame(7, $this->fetchTable('StreamHits')->find()->count());
    }
}
