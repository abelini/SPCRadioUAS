<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddFechaToTemasProgramas extends BaseMigration
{
    /**
     * Change Method.
     *
     * More information on this method is available here:
     * https://book.cakephp.org/migrations/5/en/migrations.html#the-change-method
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');
        $table->addColumn('fecha', 'date', [
            'null' => true,
            'default' => null,
        ]);
        $table->update();

        $this->execute('UPDATE temas_programas SET fecha = DATE(created)');

        $table = $this->table('temas_programas');
        $table->changeColumn('fecha', 'date', [
            'null' => false,
            'default' => null,
        ]);
        $table->update();
    }

    public function down(): void
    {
        $table = $this->table('temas_programas');
        $table->removeColumn('fecha');
        $table->update();
    }
}
