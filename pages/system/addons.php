<?php

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\Component\SideNav;
use Redaxo\Core\View\Component\Tabs;
use Redaxo\Core\View\Component\TabsItem;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

// the page of the current addon beside the navigation of all addon settings, its subpages as tabs above it
$settings = Type::notNull(Controller::getPageObject('system/addons'));

$tabs = '';
foreach ($settings->getSubpages() as $addonPage) {
    if (!$addonPage->isActive()) {
        continue;
    }
    $items = [];
    foreach ($addonPage->getSubpages() as $subpage) {
        if (!$subpage->isHidden()) {
            $items[] = new TabsItem($subpage->getTitle(), $subpage->getHref(), $subpage->isActive());
        }
    }
    if (count($items) > 1) {
        $tabs = (string) new Tabs($items, attributes: new HtmlAttributes(['aria-label' => $addonPage->getTitle()]))->render();
    }
}

$content = Html::capture(static function (): void {
    Controller::includeCurrentPageSubPath();
});

echo SideNav::fromPage($settings, Html::raw($tabs . (string) $content), I18n::rawMsg('system_addons_navigation'))->render();
