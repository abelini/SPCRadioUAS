<?php
declare(strict_types=1);

namespace SPC\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\I18n\DateTime;

/**
 * Archiva y purga los hits de streaming de meses completos antiguos.
 *
 * Antes de borrar un mes, guarda su resumen en `stream_hits_archives`.
 * Conserva los últimos N meses completos más el mes en curso (N=3 por defecto),
 * así que con la configuración por defecto siempre quedan 3 meses completos
 * íntegros de datos crudos.
 *
 * La purga es idempotente: si el archivo de un mes ya existe, se omite y solo
 * se continúa con el borrado por lotes.
 *
 * Cron sugerido (diario a las 3:00 AM):
 *   0 3 * * * cd /ruta/SPC && bin/cake stream_hits purge
 */
class PurgeStreamHitsCommand extends Command
{
    private const int DEFAULT_KEEP_MONTHS = 3;

    private const int DELETE_BATCH_SIZE = 500;

    /**
     * Nombre del comando en la consola.
     *
     * @return string
     */
    public static function defaultName(): string
    {
        return 'stream_hits purge';
    }

    /**
     * Descripción corta mostrada en `bin/cake --help`.
     *
     * @return string
     */
    public static function getDescription(): string
    {
        return 'Archiva y purga los hits de streaming de meses completos antiguos.';
    }

    /**
     * Configura las opciones del comando.
     *
     * @param \Cake\Console\ConsoleOptionParser $parser Parser de opciones.
     * @return \Cake\Console\ConsoleOptionParser
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->setDescription(self::getDescription())
            ->addOption('keep-months', [
                'short' => 'k',
                'help' => 'Meses completos a conservar además del mes en curso.',
                'default' => self::DEFAULT_KEEP_MONTHS,
            ])
            ->addOption('dry-run', [
                'help' => 'Muestra lo que se haría sin escribir ni borrar nada.',
                'boolean' => true,
            ]);

        return $parser;
    }

    /**
     * Ejecuta el archivado y la purga.
     *
     * @param \Cake\Console\Arguments $args Argumentos de la consola.
     * @param \Cake\Console\ConsoleIo $io Salida de la consola.
     * @return int Código de salida.
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $keepMonths = (int)$args->getOption('keep-months');
        $dryRun = (bool)$args->getOption('dry-run');

        if ($keepMonths < 1) {
            $io->error('La opción --keep-months debe ser al menos 1.');

            return static::CODE_ERROR;
        }

        $cutoff = DateTime::now()->startOfMonth()->subMonths($keepMonths);
        $io->out(sprintf(
            'Conservando datos completos desde %s (%d meses completos más el mes en curso).',
            $cutoff->format('Y-m-d'),
            $keepMonths
        ));

        /** @var \SPC\Model\Table\StreamHitsTable $streamHits */
        $streamHits = $this->fetchTable('StreamHits');
        /** @var \SPC\Model\Table\StreamHitsArchivesTable $archives */
        $archives = $this->fetchTable('StreamHitsArchives');
        $connection = $streamHits->getConnection();

        $oldestRow = $connection->execute('SELECT MIN(created) AS oldest FROM stream_hits')->fetch('assoc');
        if ($oldestRow === false) {
            $io->success('No hay hits que purgar.');

            return static::CODE_SUCCESS;
        }

        $oldest = (string)$oldestRow['oldest'];
        if ($oldest === '') {
            $io->success('No hay hits que purgar.');

            return static::CODE_SUCCESS;
        }

        $month = (new DateTime($oldest))->startOfMonth();
        $archived = 0;
        $skipped = 0;

        while ($month->lessThan($cutoff)) {
            $monthStart = clone $month;
            $monthEnd = (clone $month)->endOfMonth()->setTime(23, 59, 59, 999);
            $period = $monthStart->format('Y-m-d');
            $label = $monthStart->format('Y-m');

            if ($archives->exists(['period' => $period])) {
                $io->out(sprintf('%s: ya archivado, se omite.', $label));
                $skipped++;
            } elseif ($dryRun) {
                $io->out(sprintf('%s: se archivaría (dry-run).', $label));
            } else {
                $data = $streamHits->getArchiveData($monthStart, $monthEnd);
                $archive = $archives->newEntity([
                    'period' => $period,
                    'totalHits' => $data['totals']['total'],
                    'audioHits' => $data['totals']['audio'],
                    'videoHits' => $data['totals']['video'],
                    'tops' => $data,
                ]);

                if (!$archives->save($archive)) {
                    $io->error(sprintf('%s: no se pudo guardar el archivo. Se aborta la purga.', $label));

                    return static::CODE_ERROR;
                }

                $io->success(sprintf(
                    '%s archivado: %s conexiones (%s audio, %s video).',
                    $label,
                    number_format((int)$data['totals']['total']),
                    number_format((int)$data['totals']['audio']),
                    number_format((int)$data['totals']['video'])
                ));
                $archived++;
            }

            $month = $month->addMonths(1);
        }

        if ($dryRun) {
            $pendingRow = $connection->execute(
                'SELECT COUNT(*) AS cnt FROM stream_hits WHERE created < :cutoff',
                ['cutoff' => $cutoff],
                ['cutoff' => 'datetime']
            )->fetch('assoc');
            $pending = $pendingRow === false ? 0 : (int)$pendingRow['cnt'];
            $io->out(sprintf('Se eliminarían %s filas (dry-run).', number_format($pending)));

            return static::CODE_SUCCESS;
        }

        $deleted = 0;
        do {
            $rows = $connection->execute(
                'SELECT ID FROM stream_hits WHERE created < :cutoff ORDER BY ID LIMIT ' . self::DELETE_BATCH_SIZE,
                ['cutoff' => $cutoff],
                ['cutoff' => 'datetime']
            )->fetchAll('assoc');

            if ($rows === []) {
                break;
            }

            $ids = array_map(static fn (array $row): int => (int)$row['ID'], $rows);
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $connection->execute(
                sprintf('DELETE FROM stream_hits WHERE ID IN (%s)', $placeholders),
                $ids
            );

            $deleted += count($ids);
            $io->verbose(sprintf('  %s filas eliminadas...', number_format($deleted)));
        } while (count($rows) === self::DELETE_BATCH_SIZE);

        $io->success(sprintf(
            'Purga completa: %d mes(es) archivado(s), %d ya existente(s), %s fila(s) eliminada(s).',
            $archived,
            $skipped,
            number_format($deleted)
        ));

        return static::CODE_SUCCESS;
    }
}
