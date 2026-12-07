<?php
declare(strict_types=1);

namespace SPC\Test\TestCase\Model\Table;

use Cake\I18n\DateTime;
use Cake\TestSuite\TestCase;
use SPC\Model\Table\StreamHitsTable;

/**
 * SPC\Model\Table\StreamHitsTable Test Case
 */
class StreamHitsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \SPC\Model\Table\StreamHitsTable
     */
    protected $StreamHits;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.StreamHits',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('StreamHits') ? [] : ['className' => StreamHitsTable::class];
        $this->StreamHits = $this->getTableLocator()->get('StreamHits', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->StreamHits);

        parent::tearDown();
    }

    /**
     * Test getReportData method
     *
     * @return void
     * @link \SPC\Model\Table\StreamHitsTable::getReportData()
     */
    public function testGetReportData(): void
    {
        $from = new DateTime('2026-04-01 00:00:00');
        $to = new DateTime('2026-04-30 23:59:59');

        $report = $this->StreamHits->getReportData($from, $to);

        $this->assertSame(['total' => 6, 'audio' => 3, 'video' => 3], $report['totals']);

        $this->assertCount(2, $report['topDomains']);
        $this->assertSame('radio.garden', $report['topDomains'][0]['referer']);
        $this->assertSame(2, (int)$report['topDomains'][0]['total']);

        $this->assertCount(2, $report['topApps']);
        $this->assertSame('android', $report['topApps'][0]['referer']);
        $this->assertSame(2, (int)$report['topApps'][0]['total']);

        $this->assertCount(2, $report['topCountries']);
        $this->assertSame('Mexico', $report['topCountries'][0]['country']);
        $this->assertSame(4, (int)$report['topCountries'][0]['total']);

        $this->assertCount(2, $report['topCities']);
        $this->assertSame('Culiacán', $report['topCities'][0]['city']);
        $this->assertSame(3, (int)$report['topCities'][0]['total']);
    }

    /**
     * Test getArchiveData method
     *
     * @return void
     * @link \SPC\Model\Table\StreamHitsTable::getArchiveData()
     */
    public function testGetArchiveData(): void
    {
        $from = new DateTime('2026-04-01 00:00:00');
        $to = new DateTime('2026-04-30 23:59:59');

        $data = $this->StreamHits->getArchiveData($from, $to);

        $this->assertSame(['total' => 6, 'audio' => 3, 'video' => 3], $data['totals']);
        $this->assertArrayHasKey('byFormat', $data['charts']);
        $this->assertArrayHasKey('byDay', $data['charts']);
        $this->assertSame('android', $data['tops']['topApps'][0]['referer']);
        $this->assertSame('Culiacán', $data['geo'][0]['city']);
        $this->assertSame(3, (int)$data['geo'][0]['total']);
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \SPC\Model\Table\StreamHitsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
