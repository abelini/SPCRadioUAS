<?php
declare(strict_types=1);

namespace SPC\Test\TestCase\Model\Table;

use Cake\TestSuite\TestCase;
use SPC\Model\Table\ProductoresTable;

/**
 * SPC\Model\Table\ProductoresTable Test Case
 */
class ProductoresTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \SPC\Model\Table\ProductoresTable
     */
    protected $Productores;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Productores',
        'app.Permisos',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Productores') ? [] : ['className' => ProductoresTable::class];
        $this->Productores = $this->getTableLocator()->get('Productores', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Productores);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \SPC\Model\Table\ProductoresTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \SPC\Model\Table\ProductoresTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
