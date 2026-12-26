<?php
declare(strict_types=1);
namespace OCA\HcNavigation\Controller;
use OCA\HcNavigation\Service\TrackService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
/** 2026-12-25 / 1.9.8: uložení osobní viditelnosti tras.
 * 2026-12-06 / 1.1.7: autentizované API GPS tras, standardní CSRF.
 * Předpony o objekt, s řetězec, a pole, n číslo, fn funkce, b bool. Parametry endpointů jsou smluvní klíče.
 */
final class TrackController extends Controller {
    /** Vstup služby; bez zápisů. */
    public function __construct(IRequest $oRequest,private TrackService $oService){parent::__construct('hc_navigation',$oRequest);}
    /** Převádí doménové chyby na HTTP; neočekávané chyby zůstávají v logu Nextcloudu. */
    private function run(\Closure $fnAction): Response {try{return $fnAction();}catch(\InvalidArgumentException $oError){return new DataResponse(['error'=>$oError->getMessage()],400);}catch(\RuntimeException $oError){$nCode=$oError->getCode();if(!in_array($nCode,[403,404,409,413],true))throw $oError;return new DataResponse(['error'=>$oError->getMessage()],$nCode);}}
    /** Vrátí dostupné trasy. */
    #[NoAdminRequired] public function index(): Response {return $this->run(fn()=>new DataResponse(['items'=>$this->oService->listing()]));}

    //** -------------------------------------------------------------------
    /** Zapíše změny výběru, případně celý osobní výběr vyprázdní. */
    #[NoAdminRequired]
    public function visibility(array $shown = [], array $hidden = [], bool $clear = false): Response {
        return $this->run(function () use ($shown, $hidden, $clear): Response {
            $this->oService->saveVisibility($shown, $hidden, $clear);
            return new DataResponse(['ok' => true]);
        });
    }
    /** Uloží originál a metadata; validace v službě. */
    #[NoAdminRequired] public function create(string $filename='',string $name='',int $trackIndex=0,string $data=''): Response {return $this->run(fn()=>new DataResponse($this->oService->create($filename,$name,$trackIndex,$data)));}
    /** Vrátí originál jen po kontrole oprávnění; bez cache. */
    #[NoAdminRequired] public function file(string $id): Response {return $this->run(function()use($id){$aFile=$this->oService->original($id);$oResponse=new DataDownloadResponse($aFile['bytes'],$aFile['filename'],'application/octet-stream');$oResponse->addHeader('Cache-Control','private, no-store');return $oResponse;});}
    /** Změní název oprávněného záznamu. */
    #[NoAdminRequired] public function rename(string $id,string $name=''): Response {return $this->run(fn()=>new DataResponse($this->oService->rename($id,$name)));}
    /** Odebere trasu logicky, nikoliv soubor z disku. */
    #[NoAdminRequired] public function remove(string $id): Response {return $this->run(function()use($id){$this->oService->remove($id);return new DataResponse(['ok'=>true]);});}
    /** Načte ACL vlastníka. */
    #[NoAdminRequired] public function shares(string $id): Response {return $this->run(fn()=>new DataResponse(['items'=>$this->oService->shares($id)]));}
    /** Změní nebo odebere sdílení. */
    #[NoAdminRequired] public function share(string $id,string $type='',string $target='',string $permission=''): Response {return $this->run(fn()=>new DataResponse(['items'=>$this->oService->share($id,$type,$target,$permission)]));}
    /** Export vybraných originálů v ZIP; všechny ACL se kontrolují znovu; žádné cesty z klienta. */
    #[NoAdminRequired] public function export(array $ids=[]): Response {return $this->run(function()use($ids){
        if(!$ids||count($ids)>24)throw new \InvalidArgumentException('Track import limit reached');foreach($ids as $mId)if(!is_string($mId)||!preg_match('/^[a-f0-9]{32}$/D',$mId))throw new \InvalidArgumentException('Invalid file.');
        if(!class_exists(\ZipArchive::class))throw new \RuntimeException('ZIP unavailable');
        $sTemp=tempnam(sys_get_temp_dir(),'hcnav-');if($sTemp===false)throw new \RuntimeException('ZIP unavailable');$oZip=new \ZipArchive();$bOpen=false;
        try{if($oZip->open($sTemp,\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('ZIP unavailable');$bOpen=true;$nBytes=0;$aNames=[];
            foreach(array_unique($ids) as $sId){$aFile=$this->oService->original($sId);$nBytes+=strlen($aFile['bytes']);if($nBytes>24*1024*1024)throw new \RuntimeException('Track import limit reached',413);
                $sName=$aFile['filename'];$nSuffix=1;while(isset($aNames[strtolower($sName)]))$sName=$nSuffix++.'-'.$aFile['filename'];$aNames[strtolower($sName)]=true;if(!$oZip->addFromString($sName,$aFile['bytes']))throw new \RuntimeException('ZIP unavailable');}
            if(!$oZip->close())throw new \RuntimeException('ZIP unavailable');$bOpen=false;$sZip=file_get_contents($sTemp);if($sZip===false)throw new \RuntimeException('ZIP unavailable');$oResponse=new DataDownloadResponse($sZip,'GPS-tracks.zip','application/zip');$oResponse->addHeader('Cache-Control','private, no-store');return $oResponse;
        }finally{if($bOpen){try{$oZip->close();}catch(\Throwable $oIgnored){}}@unlink($sTemp);}
    });}
}
