<?php

namespace App\Model;

use App\Enum\OutingLevel;
use Symfony\Component\HttpFoundation\Request;

final readonly class OutingCriteria
{
    public function __construct(
        public ?OutingLevel $level = null,
        public string $location = '',
        public string $duration = '',
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
              level: OutingLevel::tryFrom($request->query->getString('level')),
              location: $request->query->getString('location'),
              duration: $request->query->getString('duration'),
          );
    }

    public function activeCount(): int
    {
        return ($this->level !== null ? 1 : 0)
            + ($this->location !== '' ? 1 : 0)
            + ($this->duration !== '' ? 1 : 0);
    }

}
