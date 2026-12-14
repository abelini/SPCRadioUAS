<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Agrega la columna `observaciones` a temas_programas.
 *
 * Es una nota interna por emisión, en texto libre.
 * La migración es idempotente: si la columna ya existe no hace nada.
 */
class AddObservacionesToTemasProgramas extends BaseMigration
{
    /**
     * Agrega la columna si no existe.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');

        if (!$table->hasColumn('observaciones')) {
            $table
                ->addColumn('observaciones', 'text', [
                    'null' => true,
                    'default' => null,
                ])
                ->update();
        }
    }

    /**
     * Elimina la columna si existe.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasColumn('observaciones')) {
            $table->removeColumn('observaciones')->update();
        }
    }
}
