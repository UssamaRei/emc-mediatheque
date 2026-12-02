<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\InvalidCatalogue;
use App\Value\Isbn;
use Doctrine\ORM\Mapping as ORM;
use function Symfony\Component\String\u;

#[ORM\Entity]
class Edition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    private ?string $isbn;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $publisher;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $coverUrl = null;

    public function setCover(?string $url): void
    {
        if ($url !== null && (strlen($url)>512 || parse_url($url, PHP_URL_SCHEME)!=='https' || parse_url($url, PHP_URL_HOST)!=='covers.openlibrary.org')) {
            throw new InvalidCatalogue('Cover must be a secure Open Library cover URL.');
        }
        $this->coverUrl = $url;
    }
    public function getCoverUrl(): ?string { return $this->coverUrl; }

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Work $work,
        ?string $isbn = null,
        ?string $publisher = null,
        #[ORM\Column(type: 'smallint', nullable: true)] private ?int $year = null,
    ) {
        $this->isbn = $isbn === null || preg_match('/^[\s\p{Z}]*$/u', $isbn) ? null : (new Isbn($isbn))->value;
        $this->publisher = $this->publisherName($publisher);
        if ($year !== null && ($year < 1 || $year > 9999)) {
            throw new InvalidCatalogue('Edition year must be between 1 and 9999.');
        }
    }

    private function publisherName(?string $name): ?string
    {
        $name = $name === null ? '' : u($name)->replaceMatches('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '')->toString();
        if (mb_strlen($name, 'UTF-8') > 255) {
            throw new InvalidCatalogue('Publisher must contain at most 255 characters.');
        }

        return $name === '' ? null : $name;
    }

    public function revise(self $values): void
    {
        $this->work = $values->work;
        $this->isbn = $values->isbn;
        $this->publisher = $values->publisher;
        $this->year = $values->year;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWork(): Work
    {
        return $this->work;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }
}
