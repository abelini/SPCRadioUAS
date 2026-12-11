<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateCoordProdProgramas extends BaseMigration
{
    /**
     * Change Method.
     *
     * More information on this method is available here:
     * https://book.cakephp.org/migrations/5/en/migrations.html#the-change-method
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('coord_prod_programas', ['id' => false, 'primary_key' => ['ID']]);
        $table
            ->addColumn('ID', 'integer', [
                'autoIncrement' => true,
                'null' => false,
            ])
            ->addColumn('productorID', 'integer', [
                'null' => false,
            ])
            ->addColumn('programaID', 'integer', [
                'null' => false,
            ])
            ->addIndex(['productorID'])
            ->addIndex(['programaID'])
            ->addIndex(['productorID', 'programaID'], [
                'unique' => true,
                'name' => 'uk_productor_programa',
            ])
            ->create();
    }
}
