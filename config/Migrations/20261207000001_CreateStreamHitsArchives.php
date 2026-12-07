<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Crea la tabla de archivo mensual de hits de streaming.
 *
 * Guarda un resumen por mes antes de que el comando `stream_hits purge`
 * elimine las filas crudas correspondientes.
 */
class CreateStreamHitsArchives extends BaseMigration
{
    /**
     * Crea la tabla stream_hits_archives.
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('stream_hits_archives', ['id' => false, 'primary_key' => ['ID']]);
        $table
            ->addColumn('ID', 'biginteger', [
                'autoIncrement' => true,
                'signed' => false,
                'null' => false,
            ])
            ->addColumn('period', 'date', [
                'null' => false,
            ])
            ->addColumn('totalHits', 'biginteger', [
                'signed' => false,
                'default' => 0,
                'null' => false,
            ])
            ->addColumn('audioHits', 'biginteger', [
                'signed' => false,
                'default' => 0,
                'null' => false,
            ])
            ->addColumn('videoHits', 'biginteger', [
                'signed' => false,
                'default' => 0,
                'null' => false,
            ])
            ->addColumn('tops', 'json', [
                'null' => false,
            ])
            ->addColumn('created', 'datetime', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addColumn('modified', 'datetime', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addIndex(['period'], ['unique' => true, 'name' => 'ux_stream_hits_archives_period'])
            ->create();
    }
}
