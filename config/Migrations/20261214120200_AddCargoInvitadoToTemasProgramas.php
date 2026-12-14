<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Agrega `cargo_invitado` a temas_programas, justo después de `invitados`.
 *
 * De paso deja el orden de columnas de la tabla como:
 * ID, ProgramaID, tema, invitados, cargo_invitado, tags, fecha,
 * observaciones, created, modified. `created` y `modified` siempre al final.
 *
 * La migración es idempotente: aplica cada cambio solo si falta.
 */
class AddCargoInvitadoToTemasProgramas extends BaseMigration
{
    /**
     * Agrega la columna si falta y reordena fecha/observaciones antes de created.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');

        if (!$table->hasColumn('cargo_invitado')) {
            $table
                ->addColumn('cargo_invitado', 'string', [
                    'limit' => 255,
                    'null' => false,
                    'default' => '',
                    'after' => 'invitados',
                ])
                ->update();
        }

        $columns = array_map(
            fn ($column) => $column->getName(),
            $this->table('temas_programas')->getColumns()
        );
        $createdPosition = array_search('created', $columns, true);
        $fechaPosition = array_search('fecha', $columns, true);
        $observacionesPosition = array_search('observaciones', $columns, true);

        if ($createdPosition !== false && $fechaPosition !== false && $fechaPosition > $createdPosition) {
            $this->table('temas_programas')
                ->changeColumn('fecha', 'date', [
                    'null' => false,
                    'after' => 'tags',
                ])
                ->update();

            $this->table('temas_programas')
                ->changeColumn('observaciones', 'text', [
                    'null' => true,
                    'default' => null,
                    'after' => 'fecha',
                ])
                ->update();
        } elseif ($createdPosition !== false && $observacionesPosition !== false && $observacionesPosition > $createdPosition) {
            $this->table('temas_programas')
                ->changeColumn('observaciones', 'text', [
                    'null' => true,
                    'default' => null,
                    'after' => 'tags',
                ])
                ->update();
        }
    }

    /**
     * Quita la columna y regresa fecha/observaciones al final (tras modified).
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasColumn('cargo_invitado')) {
            $table->removeColumn('cargo_invitado')->update();
        }

        $columns = array_map(
            fn ($column) => $column->getName(),
            $this->table('temas_programas')->getColumns()
        );
        $createdPosition = array_search('created', $columns, true);
        $fechaPosition = array_search('fecha', $columns, true);

        if ($createdPosition !== false && $fechaPosition !== false && $fechaPosition < $createdPosition) {
            $this->table('temas_programas')
                ->changeColumn('fecha', 'date', [
                    'null' => false,
                    'after' => 'modified',
                ])
                ->update();

            $this->table('temas_programas')
                ->changeColumn('observaciones', 'text', [
                    'null' => true,
                    'default' => null,
                    'after' => 'fecha',
                ])
                ->update();
        }
    }
}
