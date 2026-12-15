<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Crea la tabla `keywords`: una fila por programa con su cadena de
 * palabras clave separadas por coma (texto libre, sin serializar).
 *
 * Las palabras clave pertenecen al programa, no a cada emisión: por eso
 * viven en su propia tabla relacionada 1:1 en vez de en programas o en
 * temas_programas. El backfill copia el `tags` no vacío del tema más
 * reciente de cada programa.
 */
class CreateKeywordsTable extends BaseMigration
{
    /**
     * Crea la tabla y respalda las palabras clave actuales.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('keywords', ['id' => false, 'primary_key' => ['ID']]);
        $table
            ->addColumn('ID', 'integer', [
                'autoIncrement' => true,
                'null' => false,
            ])
            ->addColumn('ProgramaID', 'integer', [
                'null' => false,
            ])
            ->addColumn('keywords', 'text', [
                'null' => true,
                'default' => null,
            ])
            ->addColumn('created', 'datetime', [
                'null' => false,
            ])
            ->addColumn('modified', 'datetime', [
                'null' => false,
            ])
            ->addIndex(['ProgramaID'], [
                'unique' => true,
                'name' => 'uniq_keywords_programa',
            ])
            ->addForeignKey('ProgramaID', 'programas', 'ID', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_keywords_programa',
            ])
            ->create();

        $this->backfillKeywords();
    }

    /**
     * Elimina la tabla.
     *
     * @return void
     */
    public function down(): void
    {
        $this->dropTable('keywords');
    }

    /**
     * Copia al programa las palabras clave de su tema más reciente.
     *
     * @return void
     */
    private function backfillKeywords(): void
    {
        $rows = $this->fetchAll(
            "SELECT ProgramaID, tags FROM temas_programas WHERE tags <> '' ORDER BY ProgramaID, fecha DESC, ID DESC"
        );
        $now = date('Y-m-d H:i:s');
        $seen = [];
        foreach ($rows as $row) {
            $programaId = (int)$row['ProgramaID'];
            if (isset($seen[$programaId])) {
                continue;
            }
            $seen[$programaId] = true;
            $this->table('keywords')
                ->insert([
                    'ProgramaID' => $programaId,
                    'keywords' => $row['tags'],
                    'created' => $now,
                    'modified' => $now,
                ])
                ->saveData();
        }
    }
}
