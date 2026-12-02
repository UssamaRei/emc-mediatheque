<?php
declare(strict_types=1);
namespace App\Entity;
use App\Enum\AccountRole;
use App\Exception\InvalidRecord;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\{UserInterface, PasswordAuthenticatedUserInterface};
#[ORM\Entity]
class Account implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    public function __construct(
        #[ORM\Column(length: 64, unique: true)] private string $login,
        #[ORM\Column(length: 255)] private string $password,
        #[ORM\Column(type: 'string', length: 12, enumType: AccountRole::class)] private AccountRole $role,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, unique: true)] private ?Member $member = null,
    ) {
        if (!preg_match('/^[a-z0-9._-]{3,64}$/D', $login) || !password_get_info($password)['algo']) {
            throw new InvalidRecord('Invalid login or password hash.');
        }
        if ($role === AccountRole::Member && !$member) { throw new InvalidRecord('A reader account needs a member.'); }
    }
    public function getId(): ?int { return $this->id; }
    public function getUserIdentifier(): string { return $this->login; }
    public function getPassword(): string { return $this->password; }
    public function getMember(): ?Member { return $this->member; }
    public function getRoles(): array
    {
        return match ($this->role) {
            AccountRole::Admin => ['ROLE_ADMIN','ROLE_STAFF'],
            AccountRole::Librarian => ['ROLE_STAFF'],
            AccountRole::Member => ['ROLE_MEMBER'],
        };
    }
    public function eraseCredentials(): void {}
}
