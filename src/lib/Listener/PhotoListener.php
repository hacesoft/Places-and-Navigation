<?php
/* 2026-12-14 / 1.8.0: samostatná vrstva fotografií a její index. Předpony s text, n číslo, a pole, o objekt, h prvek či stream, b logická hodnota, fn funkce, m smíšený typ. */
declare(strict_types=1);
namespace OCA\HcNavigation\Listener;

use OCA\HcNavigation\Service\PhotoIndex;
use OCP\EventDispatcher\{Event,IEventListener};
use OCP\Files\Events\Node\{NodeRenamedEvent,NodeWrittenEvent,NodeDeletedEvent,NodeCreatedEvent};
use OCP\User\Events\UserDeletedEvent;
use Psr\Log\LoggerInterface;

final class PhotoListener implements IEventListener {
    /** Přijme index a protokol, bez zápisu. */
    public function __construct(private PhotoIndex $oIndex,private LoggerInterface $oLog) {}

    /** Zařadí změnu souboru nebo uklidí zrušený účet. Chyby fronty nezablokují nahrávání. */
    public function handle(Event $oEvent): void {
        try {
            if ($oEvent instanceof UserDeletedEvent) $this->oIndex->forget($oEvent->getUser()->getUID());
            elseif ($oEvent instanceof NodeRenamedEvent) $this->oIndex->enqueue($oEvent->getTarget());
            elseif ($oEvent instanceof NodeWrittenEvent || $oEvent instanceof NodeDeletedEvent || $oEvent instanceof NodeCreatedEvent) {
                $this->oIndex->enqueue($oEvent->getNode());
            }
        } catch (\Throwable $oError) {
            $this->oLog->warning('Photo queue unavailable',['app'=>'hc_navigation','type'=>get_class($oError)]);
        }
    }
}
