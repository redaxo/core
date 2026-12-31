<?php

namespace Redaxo\Core\Backend;

use Redaxo\Core\Addon\Addon;

/**
 * Page of an addon with settings or overviews for admins, shown in the system page under "Addons" instead of the main
 * navigation.
 *
 * An addon returns it from {@see Addon::getPages()}:
 *
 * ```php
 * public function getPages(): iterable
 * {
 *     yield new SettingsPage('my_addon', I18n::msg('my_addon_title'))->setIcon('rex-icon fa-solid fa-gear');
 * }
 * ```
 *
 * Like other addon pages, a page without an explicit sub-path uses `pages/index.php` if its key equals the addon name,
 * `pages/<key>.php` otherwise; its subpages `pages/<key>.<subkey>.php` and are shown as tabs above the content.
 * The page is only visible to admins, like the whole system page.
 */
final class SettingsPage extends Page {}
