<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MediaKind;
use App\Exception\InvalidCatalogue;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class Work
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 255)] private string $title,
        #[ORM\Column(type: 'string', length: 10, enumType: MediaKind::class)] private MediaKind $kind,
    ) {
        $this->title = u($title)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        if ($this->title === '' || mb_strlen($this->title, 'UTF-8') > 255) {
            throw new InvalidCatalogue('Work title must contain 1 to 255 characters.');
        }
    }

    public function revise(self $values): void
    {
        $this->title = $values->title;
        $this->kind = $values->kind;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getKind(): MediaKind
    {
        return $this->kind;
    }
}
