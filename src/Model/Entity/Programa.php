<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\I18n\Date;
use Cake\I18n\Time;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\Collection\Collection;
use SPC\Model\Entity\ReportesPrograma;
use SPC\Enum\PTY;
use Stringable;


class Programa extends Entity implements Stringable
{
	private const string SPOKEN_PROGRAMME_DEFAULT_IMAGE = 'programme-cover-0.jpeg';

	private const string MUSICAL_PROGRAMME_DEFAULT_IMAGE = 'programme-cover-99.jpeg';

	protected const string UO_ICON = '<i class="fa-solid fa-school"></i>';

	protected const string COLABORADOR_ICON = '<i class="fa-solid fa-user"></i>';

	protected const string MUSICAL_ICON = '<i class="fa-solid fa-music"></i>';

	protected const string UO_ICON_CLASS = 'fa-solid fa-user';

	protected const string MUSICAL_ICON_CLASS = 'fa-solid fa-music';

	protected const string DEFAULT_NAME = 'Paisajes sonoros';

	protected const string DEFAULT_PRODUCER = 'Fonoteca';

	protected const string DEFAULT_HOST = 'Radio DJ';

	//protected const int DEFAULT_PTY = 8;

	protected const string IMAGE_CDN_URL = 'https://assets.radiouas.org/covers/';

	protected array $_accessible = [
		'name' => true,
		'categoryID' => true,
		'horaInicio' => true,
		'horaFin' => true,
		'produccion' => true,
		'conduccion' => true,
		'uo' => true,
		'musical' => true,
		'reportes' => true,
		'dias' => true,
		'reportable' => true,
		'outOfAir' => true,
		'image' => true,
		'pty' => true,
		'ptn' => true,
	];

	protected array $_hidden = [
		'categoryID',
		'horaInicio',
		'horaFin',
		'music',
		'_matchingData',
		'_joinData',
	];

	protected function _getStarts(): string
	{
		return $this->horaInicio->i18nFormat("h:mm a", 'en-US');
	}

	protected function _getEnds(): string
	{
		return $this->horaFin->i18nFormat("h:mm a", 'en-US');
	}

	protected function _getStartTime(): Time
	{
		return $this->horaInicio;
	}

	protected function _getEndTime(): Time
	{
		return $this->horaFin;
	}

	protected function _getCategory(): string
	{
		if ($this->_fields['musical'])
			return 'music';
		else
			return 'standard';
		// culture, science, sports, news, entertainment, children, youth, women, 
	}

	public static function getDefaultCover(bool $musical = true): string
	{
		return self::IMAGE_CDN_URL . ($musical ? self::MUSICAL_PROGRAMME_DEFAULT_IMAGE : self::SPOKEN_PROGRAMME_DEFAULT_IMAGE);
	}

	public static function getDefaultIcon(bool $musical = true): string
	{
		return $musical ? self::MUSICAL_ICON_CLASS : self::UO_ICON_CLASS;
	}

	public static function getDefaultProduction(): string
	{
		return self::DEFAULT_PRODUCER;
	}

	public static function getDefaultName(): string
	{
		return self::DEFAULT_NAME;
	}

	protected function _getHost(): string
	{
		return $this->hasValue('conduccion') ? $this->_fields['conduccion'] : self::DEFAULT_HOST;
	}

	protected function _getProducer(): string
	{
		return $this->hasValue('produccion') ? $this->_fields['produccion'] : self::DEFAULT_PRODUCER;
	}

	protected function _getSlug(): string
	{
		return $this->_fields['categoria']['slug'] ?? 'music';
	}

	protected function _getPty(): int
	{
		return (int) $this->_fields['pty']->value ?? (int) PTY::SoftMusic->value;
	}
	/*
	protected function _getImage(): string
	{
		return $this->_getImageUrl();
	}*/

	protected function _getImageUrl(): string
	{
		if ($this->_fields['image'] == null) {
			return self::getDefaultCover((bool) ($this->_fields['music'] ?? false));
		}
		return self::IMAGE_CDN_URL . $this->_fields['image'];
	}

	protected function _getIcon(): string
	{
		if ($this->_fields['music'])
			return self::MUSICAL_ICON;
		else
			return $this->_fields['icon'] ? self::UO_ICON : self::COLABORADOR_ICON;
	}

	protected function _getXtoWord(): string
	{
		$summary = $this->getReportSummary();
		return ReportesPrograma::countAbsencesToWords($summary['grouped']);
	}

	/**
	 * Returns a structured summary of this program's reports grouped by status,
	 * ensuring all status keys are always present even if empty.
	 *
	 * @return array{grouped: array<string, array>, collection: Collection}
	 */
	public function getReportSummary(): array
	{
		$reportes = new Collection($this->reportes ?? []);
		$defaults = ['V' => [], 'G' => [], 'S' => [], 'X' => []];
		$grouped = array_merge($defaults, $reportes->groupBy('status')->toArray());

		return [
			'collection' => $reportes,
			'grouped' => $grouped,
		];
	}

	public function __toString(): string
	{
		return $this->name;
	}

	public function isReportable(): bool
	{
		return (bool) $this->reportable;
	}

	/**
	 * Calcula la fecha del siguiente episodio a partir de $from.
	 *
	 * Si el programa transmite hoy y aún no comienza, la fecha es hoy;
	 * si ya comenzó, se busca el siguiente día de transmisión.
	 * Requiere que la propiedad dias esté cargada y no vacía.
	 *
	 * @param \Cake\I18n\DateTime $from Momento de referencia.
	 * @return \Cake\I18n\Date Fecha del siguiente episodio.
	 * @throws \InvalidArgumentException Si el programa no tiene días de transmisión cargados.
	 */
	public function nextEpisodeDate(DateTime $from): Date
	{
		if (empty($this->dias)) {
			throw new \InvalidArgumentException('El programa no tiene días de transmisión cargados.');
		}

		$candidates = [];

		foreach ($this->dias as $dia) {
			$delta = ((int)$dia->ID - $from->dayOfWeek + 7) % 7;
			$candidate = $from->addDays($delta)->setTimeFromTimeString($this->horaInicio->format('H:i:s'));

			if (!$candidate->greaterThan($from)) {
				$candidate = $candidate->addDays(7);
			}

			$candidates[] = $candidate;
		}

		usort($candidates, fn(DateTime $a, DateTime $b): int => $a->getTimestamp() <=> $b->getTimestamp());

		return new Date($candidates[0]->format('Y-m-d'));
	}
}
