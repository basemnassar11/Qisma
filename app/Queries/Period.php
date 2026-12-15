<?php

namespace App\Queries;

use Carbon\CarbonImmutable;

/** An inclusive span of whole days (see GLOSSARY: Period); a whole calendar month or year is labelled as one. */
final readonly class Period
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /** @param  string  $month  "Y-m" */
    public static function month(string $month): self
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return new self($start, $start->endOfMonth()->startOfDay());
    }

    /** @return 'month'|'year'|'range' */
    public function kind(): string
    {
        return match (true) {
            $this->from->day === 1 && $this->to->isSameDay($this->from->endOfMonth()) => 'month',
            $this->from->dayOfYear === 1 && $this->to->isSameDay($this->from->endOfYear()) => 'year',
            default => 'range',
        };
    }

    /** "March 2026", "2026" or "12 Aug – 20 Aug 2026", in the active locale. */
    public function label(): string
    {
        // Carbon follows the app locale (Carbon's Laravel provider listens for locale changes).
        [$from, $to] = [$this->from, $this->to];

        return match ($this->kind()) {
            'month' => $from->translatedFormat('F Y'),
            'year' => $from->format('Y'),
            'range' => $from->translatedFormat($from->year === $to->year ? 'j M' : 'j M Y').' – '.$to->translatedFormat('j M Y'),
        };
    }

    /** "qisma-2026-03", "qisma-2026" or "qisma-2026-08-12_2026-08-20" (no extension). */
    public function filename(): string
    {
        return 'qisma-'.match ($this->kind()) {
            'month' => $this->from->format('Y-m'),
            'year' => $this->from->format('Y'),
            'range' => $this->from->toDateString().'_'.$this->to->toDateString(),
        };
    }

    /** @return array{from: string, to: string, kind: 'month'|'year'|'range', label: string, filename: string} */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'kind' => $this->kind(),
            'label' => $this->label(),
            'filename' => $this->filename(),
        ];
    }
}
