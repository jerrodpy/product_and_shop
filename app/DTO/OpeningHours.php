<?php

namespace App\DTO;

use App\Enums\DayOfWeekEnum;
use Illuminate\Support\Arr;

class OpeningHours
{
    public const string day = 'day';

    public const string from = 'from';

    public const string to = 'to';

    public function __construct(
        public readonly DayOfWeekEnum $day,
        public readonly ?string $from,
        public readonly ?string $to,
    ) {
    }

    public function isClosed(): bool
    {
        return $this->from === null || $this->to === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            self::day => $this->day->value,
            self::from => $this->from,
            self::to => $this->to,
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            day: DayOfWeekEnum::from(Arr::get($data, self::day)),
            from: Arr::get($data, self::from),
            to: Arr::get($data, self::to),
        );
    }
}
