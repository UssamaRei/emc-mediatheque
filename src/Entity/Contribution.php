<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ContributorRole;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_edition_contributor_role', columns: ['edition_id', 'contributor_id', 'role'])]
class Contribution
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Edition $edition,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Contributor $contributor,
        #[ORM\Column(type: 'string', length: 15, enumType: ContributorRole::class)] private ContributorRole $role,
    ) {
    }

    public function revise(self $values): void
    {
        $this->edition = $values->edition;
        $this->contributor = $values->contributor;
        $this->role = $values->role;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function getContributor(): Contributor
    {
        return $this->contributor;
    }

    public function getRole(): ContributorRole
    {
        return $this->role;
    }
}
