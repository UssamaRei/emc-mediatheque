<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\{Work, Edition, Contributor, Contribution};
use App\Enum\{MediaKind, ContributorRole};
use App\Value\Isbn;
use App\Exception\InvalidImport;
use Doctrine\ORM\EntityManagerInterface;
final readonly class ImportBooks
{
    public function __construct(private EntityManagerInterface $em, private OpenLibrary $library) {}
    public function import(string $input): array
    {
        $codes=$this->codes($input);
        $missing=array_filter($codes,fn($code)=>!$this->em->getRepository(Edition::class)->findOneBy(['isbn'=>$code]));
        $books=$this->library->fetch(array_values($missing));
        return $this->em->wrapInTransaction(fn()=>$this->save($codes,$books));
    }
    private function codes(string $input): array
    {
        $items=array_filter(array_map('trim',preg_split('/[\r\n,;]+/',$input)));
        if($items===[] || count($items)>20){throw new InvalidImport('Enter between 1 and 20 ISBNs, one per line.');}
        return array_values(array_unique(array_map(fn($code)=>(new Isbn($code))->value,$items)));
    }
    private function save(array $codes,array $books): array
    {
        $reports=[];
        foreach($codes as $code){
            $existing=$this->em->getRepository(Edition::class)->findOneBy(['isbn'=>$code]);
            $data=$books['ISBN:'.$code]??null;
            $title=is_array($data)&&is_string($data['title']??null)?trim($data['title']):'';
            if($existing){$reports[]=['isbn'=>$code,'message'=>'Déjà présent, fiche conservée.'];continue;}
            if($title==='' || mb_strlen($title)>255){$reports[]=['isbn'=>$code,'message'=>'Titre absent ou invalide : import ignoré.'];continue;}
            $this->create($code,$title,$data);
            $reports[]=['isbn'=>$code,'message'=>'Importé : '.$title.' — métadonnées à vérifier.'];
        }
        return $reports;
    }
    private function create(string $code,string $title,array $data): void
    {
        $work=new Work($title,MediaKind::Book); $this->em->persist($work);
        $publisher=$data['publishers'][0]['name']??null;
        $publisher=is_string($publisher)&&mb_strlen($publisher)<=255?$publisher:null;
        preg_match('/\b([12][0-9]{3})\b/',is_string($data['publish_date']??null)?$data['publish_date']:'',$year);
        $edition=new Edition($work,$code,$publisher,isset($year[1])?(int)$year[1]:null);
        $cover=$data['cover']['medium']??null;
        if(is_string($cover)&&strlen($cover)<=512&&parse_url($cover,PHP_URL_SCHEME)==='https'&&parse_url($cover,PHP_URL_HOST)==='covers.openlibrary.org'){$edition->setCover($cover);}
        $this->em->persist($edition);
        foreach(array_slice(is_array($data['authors']??null)?$data['authors']:[],0,20) as $author){$this->author($edition,$author);}
    }
    private function author(Edition $edition,mixed $data): void
    {
        $name=is_array($data)?($data['name']??null):null;
        if(!is_string($name)||trim($name)===''||mb_strlen($name)>160){return;}
        $person=new Contributor($name);
        $this->em->persist($person);
        $this->em->persist(new Contribution($edition,$person,ContributorRole::Author));
    }
}
