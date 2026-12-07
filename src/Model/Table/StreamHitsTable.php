<?php
declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\Validation\Validator;


class StreamHitsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('stream_hits');
        $this->setDisplayField('format');
        $this->setPrimaryKey('ID');

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                    'modified' => 'always',
                ],
            ],
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('format')->requirePresence('format', 'create')->notEmptyString('format');
        $validator->scalar('referer')->maxLength('referer', 255)->requirePresence('referer', 'create')->notEmptyString('referer');
        $validator->scalar('refererType')->requirePresence('refererType', 'create')->notEmptyString('refererType');
        $validator->scalar('ip')->maxLength('ip', 45)->requirePresence('ip', 'create')->notEmptyString('ip');
        $validator->scalar('userAgent')->maxLength('userAgent', 512)->requirePresence('userAgent', 'create')->notEmptyString('userAgent');
        $validator->scalar('country')->maxLength('country', 64)->allowEmptyString('country');
        $validator->scalar('countryCode')->maxLength('countryCode', 2)->allowEmptyString('countryCode');
        $validator->scalar('city')->maxLength('city', 64)->allowEmptyString('city');
        $validator->scalar('zip')->maxLength('zip', 10)->allowEmptyString('zip');
        $validator->decimal('lat')->allowEmptyString('lat');
        $validator->decimal('lon')->allowEmptyString('lon');

        return $validator;
    }

    /**
     * Devuelve estadísticas resumen (KPIs)
     *
     * @param DateTime $from Fecha inicio
     * @param DateTime $to Fecha fin
     * @param array<string>|null $fields Campos opcionales a devolver. Si es null, devuelve todos.
     * @return array<string, mixed>
     */
    public function getSummaryStats(DateTime $from, DateTime $to, array|null $fields = null): array
    {
        $format = 'Y-m-d H:i:s';
        $conn = $this->getConnection();
        $today = new DateTime()->format($format);
        //$from = $from->format($format);
        //$to = $to->format($format);
        $result = [];

        $defaultFields = ['totalHits', 'uniqueReferers', 'hitsToday', 'uniqueIpsToday', 'topFormat', 'topCountry', 'maxDay'];
        $requestedFields = $fields ?? $defaultFields;

        if (in_array('totalHits', $requestedFields)) {
            $result['totalHits'] = (int) ($conn->execute(
                'SELECT COUNT(*) as cnt FROM stream_hits WHERE created BETWEEN :from AND :to',
                ['from' => $from, 'to' => $to],
                ['from' => 'datetime', 'to' => 'datetime']
            )->fetch('assoc')['cnt'] ?? 0);
        }

        if (in_array('uniqueReferers', $requestedFields)) {
            $result['uniqueReferers'] = (int) ($conn->execute(
                'SELECT COUNT(DISTINCT referer) as cnt FROM stream_hits WHERE created BETWEEN :from AND :to',
                ['from' => $from, 'to' => $to],
                ['from' => 'datetime', 'to' => 'datetime']
            )->fetch('assoc')['cnt'] ?? 0);
        }

        if (in_array('hitsToday', $requestedFields)) {
            $result['hitsToday'] = (int) ($conn->execute(
                'SELECT COUNT(*) as cnt FROM stream_hits WHERE created >= :created',
                ['created' => new DateTime()->setTime(0, 0, 0, 0)],
                ['created' => 'datetime']
            )->fetch('assoc')['cnt'] ?? 0);
        }

        if (in_array('uniqueIpsToday', $requestedFields)) {
            $result['uniqueIpsToday'] = (int) ($conn->execute(
                'SELECT COUNT(DISTINCT ip) as cnt FROM stream_hits WHERE created >= :created',
                ['created' => new DateTime()->setTime(0, 0, 0, 0)],
                ['created' => 'datetime']
            )->fetch('assoc')['cnt'] ?? 0);
        }

        if (in_array('topFormat', $requestedFields)) {
            $result['topFormat'] = $conn->execute(
                'SELECT format, COUNT(*) as cnt FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY format ORDER BY cnt DESC LIMIT 1',
                ['from' => $from, 'to' => $to],
                ['from' => 'datetime', 'to' => 'datetime']
            )->fetch('assoc') ?: [];
        }

        if (in_array('topCountry', $requestedFields)) {
            $result['topCountry'] = $conn->execute(
                'SELECT country, countryCode, COUNT(*) as cnt FROM stream_hits WHERE created BETWEEN :from AND :to AND country IS NOT NULL AND country != "" GROUP BY countryCode ORDER BY cnt DESC LIMIT 1',
                ['from' => $from, 'to' => $to],
                ['from' => 'datetime', 'to' => 'datetime']
            )->fetch('assoc') ?: [];
        }

        if (in_array('maxDay', $requestedFields)) {
            $maxDayRow = $conn->execute(
                'SELECT DATE(created) as day, COUNT(*) as cnt FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY DATE(created) ORDER BY cnt DESC LIMIT 1',
                ['from' => $from, 'to' => $to],
                ['from' => 'datetime', 'to' => 'datetime']
            )->fetch('assoc');
            $dayNames = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            $result['maxDay'] = $maxDayRow ? $dayNames[(new DateTime($maxDayRow['day']))->format('w')] : null;
        }

        return $result;
    }

    /**
     * Devuelve datos para gráficas
     */
    public function getChartsData(DateTime $from, DateTime $to): array
    {
        $conn = $this->getConnection();

        $byFormat = $conn->execute('SELECT format, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY format ORDER BY total DESC LIMIT 10', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');
        $byDay = $conn->execute('SELECT DATE(created) as day, format, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY day, format ORDER BY day ASC LIMIT 14', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');
        $byHour = $conn->execute('SELECT HOUR(created) as hour, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY hour ORDER BY hour ASC', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');

        $audioVsVideo = $conn->execute(
            'SELECT DATE(created) as day, SUM(CASE WHEN format = "mp3" THEN 1 ELSE 0 END) as audio, SUM(CASE WHEN format IN ("hls", "m3u8") THEN 1 ELSE 0 END) as video FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY day ORDER BY day ASC LIMIT 14',
            ['from' => $from, 'to' => $to],
            ['from' => 'datetime', 'to' => 'datetime']
        )->fetchAll('assoc');

        return compact('byFormat', 'byDay', 'byHour', 'audioVsVideo');
    }

    /**
     * Devuelve datos de tops
     */
    public function getTopsData(DateTime $from, DateTime $to): array
    {
        $conn = $this->getConnection();

        $topDomains = $conn->execute('SELECT referer, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND refererType = "domain" GROUP BY referer ORDER BY total DESC LIMIT 15', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');
        $topApps = $conn->execute('SELECT referer, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND refererType = "app" GROUP BY referer ORDER BY total DESC LIMIT 15', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');
        $topCountries = $conn->execute('SELECT country, countryCode, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND country IS NOT NULL AND country != "" GROUP BY countryCode ORDER BY total DESC LIMIT 15', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');
        $topUserAgents = $conn->execute('SELECT userAgent, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY userAgent ORDER BY total DESC LIMIT 20', ['from' => $from, 'to' => $to], ['from' => 'datetime', 'to' => 'datetime'])->fetchAll('assoc');

        return compact('topDomains', 'topApps', 'topCountries', 'topUserAgents');
    }

    /**
     * Devuelve datos geográficos agrupados por ciudad
     */
    public function getGeoData(DateTime $from, DateTime $to): array
    {
        $conn = $this->getConnection();

        return $conn->execute(
            'SELECT country, countryCode, city, 
                    MIN(lat) as lat, MIN(lon) as lon, COUNT(*) as total 
             FROM stream_hits 
             WHERE created BETWEEN :from AND :to AND lat IS NOT NULL AND lon IS NOT NULL AND city IS NOT NULL 
             GROUP BY LOWER(TRIM(city)), country, countryCode 
             ORDER BY total DESC LIMIT 100',
            ['from' => $from, 'to' => $to],
            ['from' => 'datetime', 'to' => 'datetime']
        )->fetchAll('assoc');
    }

    /**
     * Devuelve los datos del reporte PDF de streaming para un período.
     *
     * Incluye los totales por tipo (audio/video), los principales dominios y
     * aplicaciones, los países con más conexiones y las ciudades de México.
     *
     * @param DateTime $from Fecha inicio
     * @param DateTime $to Fecha fin
     * @return array<string, mixed>
     */
    public function getReportData(DateTime $from, DateTime $to): array
    {
        $conn = $this->getConnection();
        $params = ['from' => $from, 'to' => $to];
        $types = ['from' => 'datetime', 'to' => 'datetime'];

        $byFormat = $conn->execute(
            'SELECT format, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to GROUP BY format',
            $params,
            $types
        )->fetchAll('assoc');

        $totals = $this->summarizeFormats($byFormat);

        $topDomains = $conn->execute(
            'SELECT referer, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND refererType = "domain" GROUP BY referer ORDER BY total DESC LIMIT 5',
            $params,
            $types
        )->fetchAll('assoc');

        $topApps = $conn->execute(
            'SELECT referer, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND refererType = "app" GROUP BY referer ORDER BY total DESC LIMIT 5',
            $params,
            $types
        )->fetchAll('assoc');

        $topCountries = $conn->execute(
            'SELECT country, countryCode, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND country IS NOT NULL AND country != "" GROUP BY countryCode, country ORDER BY total DESC LIMIT 5',
            $params,
            $types
        )->fetchAll('assoc');

        $topCities = $conn->execute(
            'SELECT city, country, countryCode, COUNT(*) as total FROM stream_hits WHERE created BETWEEN :from AND :to AND countryCode = "MX" AND city IS NOT NULL AND city != "" GROUP BY LOWER(TRIM(city)), country, countryCode ORDER BY total DESC LIMIT 5',
            $params,
            $types
        )->fetchAll('assoc');

        return compact('totals', 'topDomains', 'topApps', 'topCountries', 'topCities');
    }

    /**
     * Devuelve el resumen mensual completo para el archivo histórico.
     *
     * Incluye totales por tipo, gráficas, tops y datos geográficos del período.
     *
     * @param DateTime $from Fecha inicio del mes
     * @param DateTime $to Fecha fin del mes
     * @return array<string, mixed>
     */
    public function getArchiveData(DateTime $from, DateTime $to): array
    {
        $charts = $this->getChartsData($from, $to);

        return [
            'totals' => $this->summarizeFormats($charts['byFormat']),
            'charts' => $charts,
            'tops' => $this->getTopsData($from, $to),
            'geo' => $this->getGeoData($from, $to),
        ];
    }

    /**
     * Resume los totales por formato: total, audio (mp3) y video (hls/m3u8).
     *
     * @param array<int, array<string, mixed>> $byFormat Filas con claves format y total.
     * @return array{total: int, audio: int, video: int}
     */
    private function summarizeFormats(array $byFormat): array
    {
        $totals = ['total' => 0, 'audio' => 0, 'video' => 0];
        foreach ($byFormat as $row) {
            $count = (int)$row['total'];
            $totals['total'] += $count;
            if ($row['format'] === 'mp3') {
                $totals['audio'] += $count;
            } elseif (in_array($row['format'], ['hls', 'm3u8'], true)) {
                $totals['video'] += $count;
            }
        }

        return $totals;
    }

    /**
     * Devuelve datos recientes
     */
    public function getRecentData(int $limit = 50): array
    {
        $conn = $this->getConnection();

        return $conn->execute('SELECT ID, format, referer, refererType, ip, country, countryCode, city, created FROM stream_hits ORDER BY ID DESC LIMIT ' . $limit)->fetchAll('assoc');
    }
}