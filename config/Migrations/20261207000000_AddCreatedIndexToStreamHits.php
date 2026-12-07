<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Agrega el índice sobre `created` de stream_hits.
 *
 * Esa columna se usa en todos los filtros por rango de fechas del dashboard y
 * del reporte PDF. La migración es idempotente: si el índice ya existe (por
 * ejemplo, aplicado manualmente en producción) no hace nada.
 */
class AddCreatedIndexToStreamHits extends BaseMigration
{
    /**
     * Agrega el índice si no existe.
     *
     * @return void
     */
    public function up(): void
    {
        $streamHits = $this->table('stream_hits');

        if (!$streamHits->hasIndex(['created'])) {
            $streamHits
                ->addIndex(['created'], ['name' => 'idx_stream_hits_created'])
                ->update();
        }
    }

    /**
     * Elimina el índice si existe.
     *
     * @return void
     */
    public function down(): void
    {
        $streamHits = $this->table('stream_hits');

        if ($streamHits->hasIndex(['created'])) {
            $streamHits
                ->removeIndex(['created'])
                ->update();
        }
    }
}
