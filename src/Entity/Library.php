<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InvalidCatalogue;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class Library
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 20, unique: true)] private string $code,
        #[ORM\Column(length: 120)] private string $name,
    ) {
        $this->code = u($code)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        $this->name = u($name)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        if ($this->code === '' || mb_strlen($this->code, 'UTF-8') > 20) {
            throw new InvalidCatalogue('Library code must contain 1 to 20 characters.');
        }
        if ($this->name === '' || mb_strlen($this->name, 'UTF-8') > 120) {
            throw new InvalidCatalogue('Library name must contain 1 to 120 characters.');
        }
    }

    public function revise(self $values): void
    {
        $this->code = $values->code;
        $this->name = $values->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
