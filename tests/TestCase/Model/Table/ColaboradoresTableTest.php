<?php
declare(strict_types=1);

namespace SPC\Test\TestCase\Model\Table;

use Cake\TestSuite\TestCase;
use SPC\Model\Table\ColaboradoresTable;

/**
 * SPC\Model\Table\ColaboradoresTable Test Case
 */
class ColaboradoresTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \SPC\Model\Table\ColaboradoresTable
     */
    protected $Colaboradores;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Colaboradores',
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
        $config = $this->getTableLocator()->exists('Colaboradores') ? [] : ['className' => ColaboradoresTable::class];
        $this->Colaboradores = $this->getTableLocator()->get('Colaboradores', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Colaboradores);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \SPC\Model\Table\ColaboradoresTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \SPC\Model\Table\ColaboradoresTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
