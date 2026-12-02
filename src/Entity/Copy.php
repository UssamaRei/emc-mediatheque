<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CopyCondition;
use App\Exception\InvalidCatalogue;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class Copy
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Edition $edition,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Library $library,
        #[ORM\Column(length: 40, unique: true)] private string $inventoryCode,
        #[ORM\Column(type: 'string', length: 10, enumType: CopyCondition::class)]
        private CopyCondition $physicalCondition = CopyCondition::Good,
    ) {
        $this->inventoryCode = u($inventoryCode)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        if ($this->inventoryCode === '' || mb_strlen($this->inventoryCode, 'UTF-8') > 40) {
            throw new InvalidCatalogue('Inventory code must contain 1 to 40 characters.');
        }
    }

    public function revise(self $values): void
    {
        $this->edition = $values->edition;
        $this->library = $values->library;
        $this->inventoryCode = $values->inventoryCode;
        $this->physicalCondition = $values->physicalCondition;
    }

    public function moveTo(Library $site): void
    {
        $this->library = $site;
    }

    public function mark(CopyCondition $condition): void { $this->physicalCondition = $condition; }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function getLibrary(): Library
    {
        return $this->library;
    }

    public function getInventoryCode(): string
    {
        return $this->inventoryCode;
    }

    public function getCondition(): CopyCondition
    {
        return $this->physicalCondition;
    }
}
