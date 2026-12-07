<?php
declare(strict_types=1);

namespace SPC\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * StreamHitsFixture
 */
class StreamHitsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'ID' => 1,
                'format' => 'mp3',
                'referer' => 'radio.garden',
                'refererType' => 'domain',
                'ip' => '10.0.0.1',
                'userAgent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'country' => 'United States',
                'countryCode' => 'US',
                'city' => 'Dallas',
                'zip' => '75201',
                'lat' => 32.7767,
                'lon' => -96.7970,
                'created' => '2026-04-02 10:00:00',
                'modified' => '2026-04-02 10:00:00',
            ],
            [
                'ID' => 2,
                'format' => 'mp3',
                'referer' => 'radio.garden',
                'refererType' => 'domain',
                'ip' => '10.0.0.2',
                'userAgent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'country' => 'United States',
                'countryCode' => 'US',
                'city' => 'Dallas',
                'zip' => '75201',
                'lat' => 32.7767,
                'lon' => -96.7970,
                'created' => '2026-04-03 11:00:00',
                'modified' => '2026-04-03 11:00:00',
            ],
            [
                'ID' => 3,
                'format' => 'mp3',
                'referer' => 'tunein.com',
                'refererType' => 'domain',
                'ip' => '10.0.0.3',
                'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                'country' => 'Mexico',
                'countryCode' => 'MX',
                'city' => 'Culiacán',
                'zip' => '80000',
                'lat' => 24.8091,
                'lon' => -107.3940,
                'created' => '2026-04-04 12:00:00',
                'modified' => '2026-04-04 12:00:00',
            ],
            [
                'ID' => 4,
                'format' => 'hls',
                'referer' => 'android',
                'refererType' => 'app',
                'ip' => '10.0.0.4',
                'userAgent' => 'RadioUAS/Android',
                'country' => 'Mexico',
                'countryCode' => 'MX',
                'city' => 'Culiacán',
                'zip' => '80000',
                'lat' => 24.8091,
                'lon' => -107.3940,
                'created' => '2026-04-05 13:00:00',
                'modified' => '2026-04-05 13:00:00',
            ],
            [
                'ID' => 5,
                'format' => 'm3u8',
                'referer' => 'rrum-ios-app',
                'refererType' => 'app',
                'ip' => '10.0.0.5',
                'userAgent' => 'RRUM/iOS',
                'country' => 'Mexico',
                'countryCode' => 'MX',
                'city' => 'Mexico City',
                'zip' => '01000',
                'lat' => 19.4326,
                'lon' => -99.1332,
                'created' => '2026-04-06 14:00:00',
                'modified' => '2026-04-06 14:00:00',
            ],
            [
                'ID' => 6,
                'format' => 'hls',
                'referer' => 'android',
                'refererType' => 'app',
                'ip' => '10.0.0.6',
                'userAgent' => 'RadioUAS/Android',
                'country' => 'Mexico',
                'countryCode' => 'MX',
                'city' => 'Culiacán',
                'zip' => '80000',
                'lat' => 24.8091,
                'lon' => -107.3940,
                'created' => '2026-04-07 15:00:00',
                'modified' => '2026-04-07 15:00:00',
            ],
            [
                'ID' => 7,
                'format' => 'mp3',
                'referer' => 'uas.edu.mx',
                'refererType' => 'domain',
                'ip' => '10.0.0.7',
                'userAgent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                'country' => 'Mexico',
                'countryCode' => 'MX',
                'city' => 'Hermosillo',
                'zip' => '83000',
                'lat' => 29.0729,
                'lon' => -110.9559,
                'created' => '2026-05-15 16:00:00',
                'modified' => '2026-05-15 16:00:00',
            ],
        ];
        parent::init();
    }
}
