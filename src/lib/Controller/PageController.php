<?php
/* 2026-12-06 / 1.1.8: verze přímo z nasazeného info.xml, bez závislosti na cache metadat. Předpony s text, a pole, m smíšená hodnota, o objekt. */
/* 2026-12-06 / 1.1.7: verze z nativních metadat Nextcloudu. */
/* 2026-12-03 / 1.0.1: Stálé názvy zdrojů a aktuální závislost Core. Maďarská notace: h = DOM prvek, o = objekt, s = řetězec, b = bool, a = pole, fn = funkce. */


declare(strict_types=1);

namespace OCA\HcNavigation\Controller;

use OCA\HcNavigation\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private IL10N $l10n,
        private IUserSession $session,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * Vrátí verzi skutečně nasazených souborů z lokálního manifestu.
     * Bez vstupů a zápisu; při nečitelném nebo neplatném manifestu vrátí
     * prázdnou hodnotu místo potenciálně zastaralé verze z cache Nextcloudu.
     */
    private function getDeployedVersion(): string {
        $sInfoPath = dirname(__DIR__, 2) . '/appinfo/info.xml';
        if (!is_readable($sInfoPath)) {
            return '';
        }
        $sInfo = file_get_contents($sInfoPath, false, null, 0, 262144);
        if ($sInfo === false || !preg_match('/<version>\s*(\d+\.\d+\.\d+)\s*<\/version>/', $sInfo, $aMatches)) {
            return '';
        }
        return $aMatches[1];
    }

    /** Zobrazí aplikaci s aktuální verzí a požadavky Core; čte lokální metadata a relaci. */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        $sManifestPath = dirname(__DIR__, 2) . '/appinfo/hc_shared_app_core.json';
        $aManifest = [];
        if (is_file($sManifestPath) && is_readable($sManifestPath)) {
            $mDecoded = json_decode((string)file_get_contents($sManifestPath), true);
            if (is_array($mDecoded)) {
                $aManifest = $mDecoded;
            }
        }

        // install.sh validates the manifest strictly. The fallback keeps a
        // useful page diagnostic visible after an incomplete manual copy.
        $sRequiredCoreVersion = (string)($aManifest['requiredVersion'] ?? '0.31.6');
        $sCoreDownloadUrl = (string)($aManifest['downloadUrl'] ?? 'https://github.com/hacesoft/core/tree/HEAD/release');

        $response = new TemplateResponse(Application::APP_ID, 'main', [
            'appName' => $this->l10n->t('Places & Navigation'),
            'appVersion' => $this->getDeployedVersion(),
            'uid' => $this->session->getUser()?->getUID() ?? '',
            'requiredCoreVersion' => $sRequiredCoreVersion,
            'requiredCoreApiVersion' => 1,
            'coreDownloadUrl' => $sCoreDownloadUrl,
        ]);
        $policy = new ContentSecurityPolicy();
        $policy->addAllowedImageDomain('blob:');
        $response->setContentSecurityPolicy($policy);
        return $response;
    }
}
