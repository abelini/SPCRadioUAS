<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Permite guardar el historial de temas por programa.
 *
 * Retira la unicidad legacy sobre `ProgramaID` (índice `ProgramaID`)
 * y la reemplaza por unicidad sobre (`ProgramaID`, `fecha`): un tema por
 * emisión. Agrega además un índice en `fecha` para listados por fecha.
 *
 * La migración es idempotente: aplica cada cambio solo si falta.
 * Nota: el `down()` no restaura la unicidad legacy sobre `ProgramaID`.
 */
class AddUniqueProgramaFechaToTemasProgramas extends BaseMigration
{
    /**
     * Reemplaza la unicidad legacy y agrega los índices del historial.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasIndexByName('ProgramaID')) {
            $table->removeIndexByName('ProgramaID')->update();
            $table = $this->table('temas_programas');
        }

        if (!$table->hasIndexByName('uniq_temas_programa_fecha')) {
            $table
                ->addIndex(['ProgramaID', 'fecha'], [
                    'unique' => true,
                    'name' => 'uniq_temas_programa_fecha',
                ])
                ->update();
        }

        $table = $this->table('temas_programas');
        if (!$table->hasIndexByName('idx_temas_fecha')) {
            $table
                ->addIndex(['fecha'], ['name' => 'idx_temas_fecha'])
                ->update();
        }
    }

    /**
     * Retira los índices del historial.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasIndexByName('uniq_temas_programa_fecha')) {
            $table->removeIndexByName('uniq_temas_programa_fecha')->update();
        }

        $table = $this->table('temas_programas');
        if ($table->hasIndexByName('idx_temas_fecha')) {
            $table->removeIndexByName('idx_temas_fecha')->update();
        }
    }
}
