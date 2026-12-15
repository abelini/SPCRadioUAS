<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Elimina `tags` de temas_programas.
 *
 * Las palabras clave son del programa, no de cada emisión; ahora viven en
 * la tabla `keywords` (ver CreateKeywordsTable, que ya respalda los datos).
 * El `down()` restaura la columna vacía: los datos quedan en `keywords`.
 */
class RemoveTagsFromTemasProgramas extends BaseMigration
{
    /**
     * Elimina la columna si existe.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasColumn('tags')) {
            $table->removeColumn('tags')->update();
        }
    }

    /**
     * Restaura la columna si falta.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('temas_programas');

        if (!$table->hasColumn('tags')) {
            $table
                ->addColumn('tags', 'string', [
                    'limit' => 255,
                    'null' => false,
                    'default' => '',
                    'after' => 'cargo_invitado',
                ])
                ->update();
        }
    }
}
