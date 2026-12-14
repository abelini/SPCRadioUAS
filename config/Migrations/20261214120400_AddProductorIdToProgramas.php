<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Agrega `productorID` a programas: el productor coordinador responsable
 * del programa (quien responde por lo que ocurra en sus emisiones).
 *
 * Es nullable a propósito: los segmentos musicales no tienen productor.
 * La FK apunta a `usuarios(ID)` con ON DELETE SET NULL: si el coordinador
 * se elimina, el programa queda sin productor en vez de borrarse.
 *
 * Nótese que esto no reemplaza a `coord_prod_programas`, que solo define
 * qué usuarios pueden editar los temas del programa.
 *
 * La migración es idempotente: aplica cada cambio solo si falta.
 * Sin backfill: la asignación se hace manualmente desde el formulario.
 */
class AddProductorIdToProgramas extends BaseMigration
{
    /**
     * Agrega la columna, el índice y la FK si faltan.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('programas');

        if (!$table->hasColumn('productorID')) {
            $table
                ->addColumn('productorID', 'integer', [
                    'null' => true,
                    'default' => null,
                    'after' => 'categoryID',
                ])
                ->update();
            $table = $this->table('programas');
        }

        if (!$table->hasIndexByName('idx_programas_productor')) {
            $table
                ->addIndex(['productorID'], ['name' => 'idx_programas_productor'])
                ->update();
            $table = $this->table('programas');
        }

        if (!$table->hasForeignKey('productorID', 'fk_programas_productor')) {
            $table
                ->addForeignKey('productorID', 'usuarios', 'ID', [
                    'delete' => 'SET_NULL',
                    'update' => 'NO_ACTION',
                    'constraint' => 'fk_programas_productor',
                ])
                ->update();
        }
    }

    /**
     * Retira la FK, el índice y la columna si existen.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('programas');

        if ($table->hasForeignKey('productorID', 'fk_programas_productor')) {
            $table->dropForeignKey('productorID', 'fk_programas_productor')->update();
            $table = $this->table('programas');
        }

        if ($table->hasIndexByName('idx_programas_productor')) {
            $table->removeIndexByName('idx_programas_productor')->update();
            $table = $this->table('programas');
        }

        if ($table->hasColumn('productorID')) {
            $table->removeColumn('productorID')->update();
        }
    }
}
