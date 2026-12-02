<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InvalidCatalogue;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class Contributor
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(#[ORM\Column(length: 160)] private string $name)
    {
        $this->name = u($name)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        if ($this->name === '' || mb_strlen($this->name, 'UTF-8') > 160) {
            throw new InvalidCatalogue('Contributor name must contain 1 to 160 characters.');
        }
    }

    public function revise(self $values): void
    {
        $this->name = $values->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
