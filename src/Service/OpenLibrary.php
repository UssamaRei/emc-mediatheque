<?php
declare(strict_types=1);
namespace App\Service;
use App\Exception\InvalidImport;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\{TransportExceptionInterface, DecodingExceptionInterface};
final readonly class OpenLibrary
{
    public function __construct(private HttpClientInterface $http) {}
    public function fetch(array $codes): array
    {
        if ($codes === []) { return []; }
        try {
            $response=$this->http->request('GET','https://openlibrary.org/api/books',['query'=>[
                'bibkeys'=>implode(',',array_map(fn($code)=>'ISBN:'.$code,$codes)),'format'=>'json','jscmd'=>'data'],
                'headers'=>['User-Agent'=>'EMC-Mediatheque-PFE/1.0'],'timeout'=>8,'max_duration'=>12,'max_redirects'=>2]);
            if($response->getStatusCode()!==200){throw new InvalidImport('Open Library is unavailable; retry later.');}
            return $response->toArray(false);
        } catch(TransportExceptionInterface|DecodingExceptionInterface $error) {
            throw new InvalidImport('Open Library could not be read; no data was changed.',0,$error);
        }
    }
}
