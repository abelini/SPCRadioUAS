<?php
declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\ORM\Entity;

/**
 * StreamHitsArchive Entity
 *
 * @property int $ID
 * @property \Cake\I18n\Date $period
 * @property int $totalHits
 * @property int $audioHits
 * @property int $videoHits
 * @property array<string, mixed> $tops
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 */
class StreamHitsArchive extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'ID' => true,
        'period' => true,
        'totalHits' => true,
        'audioHits' => true,
        'videoHits' => true,
        'tops' => true,
        'created' => true,
        'modified' => true,
    ];
}
