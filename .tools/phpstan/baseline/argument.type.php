<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $data of function gzwrite expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/compressor.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 ...$arrays of function array_merge expects array, list<string>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$arrays of function array_merge expects array, list<string>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, array<int<0, max>, string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/pages/export.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $timestamp of function date expects int|null, int<0, max>|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/pages/import.server.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of static method rex_formatter::intlDate() expects DateTimeInterface|int|string|null, int|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/form.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $class of static method rex_cronjob::factory() expects class-string<rex_cronjob>, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of method rex_cronjob_manager_sql::setExecutionStart() expects int, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of method rex_cronjob_manager_sql::setNextTime() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $job of method rex_cronjob_manager_sql::tryExecuteJob() expects array{id: int, interval: string, name: string, parameters: string|null, type: class-string<rex_cronjob>}, array<string, bool|float|int|string|null> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $job of method rex_cronjob_manager_sql::tryExecuteJob() expects array{id: int, interval: string, name: string, parameters: string|null, type: class-string<rex_cronjob>}, non-empty-array<string, bool|float|int|string|null> given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(string, bool, string): void expects string, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $interval of method rex_cronjob_manager_sql::setNextTime() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $class of function class_exists expects string, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/pages/cronjobs.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $haystack of function str_contains expects string, bool|float|int|string|null given.',
    'count' => 4,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/pages/cronjobs.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of static method rex_string::normalize() expects string, int<min, -1>|int<1, max>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/pages/cronjobs.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $values of method rex_sql::in() expects list<int>|list<string>, array<mixed, mixed> given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/plugins/article_status/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $subject of function str_replace expects array<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/debug/boot.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $subject of function preg_replace expects array<float|int|string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/debug/install.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $messages of method Symfony\\Component\\Console\\Style\\SymfonyStyle::writeln() expects iterable<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/command/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $haystack of function str_starts_with expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/package/package_download.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $addon of static method rex_path::addon() expects non-empty-string, \'\' given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/pages/packages.upload.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of static method rex_file::extension() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_convert2img.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $src of method rex_managed_media::setImage() expects GdImage, GdImage|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_convert2img.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_crop.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_crop.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $color of function imagecolorsforindex expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $red of function imagecolorallocate expects int<0, 255>, int<min, 255> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $green of function imagecolorallocate expects int<0, 255>, int<min, 255> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $blue of function imagecolorallocate expects int<0, 255>, int<min, 255> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagesetpixel expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_colorize.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_sharpen.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_sharpen.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagesetpixel expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_filter_sharpen.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_image_format.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $color of function imagecolortransparent expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_image_format.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_image_format.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagefill expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_image_format.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $color of function imagecolorsforindex expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_mirror.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_mirror.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagefill expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_mirror.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagesetpixel expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_mirror.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #5 $alpha of function imagecolorallocatealpha expects int<0, 127>, int<47, max> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_mirror.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $gdImage of method rex_effect_abstract::keepTransparent() expects GdImage, GdImage|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rotate.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $src of method rex_managed_media::setImage() expects GdImage, GdImage|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rotate.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $color of function imagecolortransparent expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $red of function imagecolorallocate expects int<0, 255>, float|int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $src_image of function imagecopymerge expects GdImage, GdImage|false given.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $green of function imagecolorallocate expects int<0, 255>, float|int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $blue of function imagecolorallocate expects int<0, 255>, float|int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagefill expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #6 $color of function imagefilledellipse expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_rounded_corners.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $width of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_workspace.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $height of function imagecreatetruecolor expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_workspace.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $color of function imagefill expects int, int<0, max>|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/effects/effect_workspace.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $lastModified of static method rex_response::sendLastModified() expects int|null, int|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/media_manager.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of method rex_sql::escapeLikeWildcards() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/media_manager.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $data of static method rex_media_service::addMedia() expects array{category_id: int, title: string, file: array{name: string, path?: string, tmp_name?: string, error?: int}}, non-empty-array given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/functions/function_rex_mediapool.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $data of static method rex_media_service::updateMedia() expects array{category_id: int, title: string, file?: array{name: string, path?: string, tmp_name?: string, error?: int}}, array{category_id: mixed, title: mixed, file?: non-empty-array} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/functions/function_rex_mediapool.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_media::getInstance() expects (callable(mixed ...): (static|null))|null, Closure(mixed): (static|null) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/lib/media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_media::getInstanceList() expects callable(mixed ...): (static|null), Closure(string): static given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/lib/media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_media_category::getInstanceList() expects callable(mixed ...): (rex_media|null), Closure(string): (rex_media|null) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/lib/media_category.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_media_category::getInstanceList() expects callable(mixed ...): (static|null), Closure(int): (static|null) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/lib/media_category.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $createListCallback of static method rex_media_category::getInstanceList() expects (callable(mixed ...): array<mixed>)|null, Closure(mixed): array<mixed> given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/lib/media_category.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $categoryId of method rex_media_perm::hasCategoryPerm() expects int, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/pages/media.detail.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $timestamp of callable array{\'rex_media_manager\', \'getUrl\'} expects int|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/pages/media.list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $data of static method rex_media_service::addMedia() expects array{category_id: int, title: string, file: array{name: string, path?: string, tmp_name?: string, error?: int}}, array{title: mixed, category_id: int, filename: string, file: array{name: string, path: non-empty-string}} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/mediapool/pages/sync.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, array{bool}|array{float}|array{int}|list<string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/handler/handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of method rex_input<int>::setValue() expects int, bool|float|int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/handler/handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of method rex_select::setId() expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input/date.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of method rex_select::setId() expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input/select.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of method rex_select::setName() expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input/select.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, array<string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input/select.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $data of method rex_socket::doPost() expects array<string, string>|(callable(resource): void)|string, non-empty-string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/phpmailer/lib/mailer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $content of static method rex_file::put() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/phpmailer/lib/mailer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $newPrio of static method rex_article_service::newArtPrio() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/service_article.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_structure_element::getInstanceList() expects callable(mixed ...): (static|null), Closure(mixed): (static|null) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/structure_element.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $createListCallback of static method rex_structure_element::getInstanceList() expects (callable(mixed ...): array<mixed>)|null, Closure(mixed, mixed): array<mixed> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/structure_element.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/pages/index.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $values of method rex_sql::in() expects list<int>|list<string>, non-empty-array given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/pages/index.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $lastModified of static method rex_response::sendPage() expects int|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/boot.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $replace of function str_replace expects array<string>|string, list<int> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of method rex_article_content_base::replaceCommonVars() expects string, string|false|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_content_base.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of method rex_article_content_base::replaceLinks() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_content_base.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $replace of function str_replace expects array<string>|string, array<int, int|string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_content_base.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method rex_var::parse() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/cache_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $column of method rex_sql::getValue() expects string, float|int|string|false|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $column of method rex_sql::setValue() expects string, float|int|string|false|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of static method rex_structure_element::get() expects int, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $clang of static method rex_structure_element::get() expects int|null, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, float|int<min, -1>|int<1, max>|non-falsy-string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/select_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $text of static method rex_i18n::translate() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/select_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of method rex_article_content_base::replaceCommonVars() expects string, string|false|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/var_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $content of static method rex_stream::factory() expects string, string|false|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/var_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $templateId of method rex_article_content_base::replaceCommonVars() expects int|null, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/var_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $categoryId of method rex_structure_perm::hasCategoryPerm() expects int, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/content.functions.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $moduleId of method rex_module_perm::hasPerm() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/content.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of static method rex_i18n::msg() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.actions.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of function array_flip expects array<int|string>, list<bool|float|int|string|null> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of static method rex_article_cache::delete() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of static method rex_clang::get() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of static method rex_structure_element::get() expects int, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $text of static method rex_i18n::translate() expects string, bool|float|int|string|null given.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $clang of static method rex_structure_element::get() expects int|null, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $value of method rex_select::addOption() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of static method rex_i18n::msg() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of static method rex_i18n::msg() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/templates.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $haystack of function str_contains expects string, int<min, -1>|int<1, max>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/lib/select_element.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of method rex_select::addOption() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/pages/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $selected of method rex_select::setSelected() expects int|list<int|string>|string, bool|float|int|string|null given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/pages/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $string of function explode expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/pages/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $string of function explode expects string, float|int|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/pages/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $value of method rex_select::addOption() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/users/pages/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method rex_response::sendPage() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/backend.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $relPath of static method rex_path::absolute() expects non-empty-string, string given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/fragments/core/top.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method rex_response::sendPage() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/frontend.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function trim expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/functions/function_rex_other.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $callback of function spl_autoload_register expects (callable(string): void)|null, Closure(string): bool given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/autoload.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function trim expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/autoload.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $callback of function call_user_func expects callable(): mixed, array{rex_be_page, non-falsy-string} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/be/controller.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $file of method rex_package_interface::includeFile() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/be/controller.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $json of function json_decode expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/config.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $dir of static method rex_finder::factory() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/assets_sync.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $search of function str_replace expects array<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/assets_sync.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $key of method rex_package_interface::getProperty() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/config/get.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $messages of method Symfony\\Component\\Console\\Output\\OutputInterface::writeln() expects iterable<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/config/get.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of static method rex_sql_table::get() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/db/dump_schema.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $messages of method Symfony\\Component\\Console\\Style\\SymfonyStyle::writeln() expects iterable<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/console/package/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function mb_strlen expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/error_handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function str_pad expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/error_handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $key of method Whoops\\Handler\\PrettyPageHandler::hideSuperglobalKey() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/error_handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function trim expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/checkbox.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $options of method rex_form_options_element::addOptions() expects array<array{0: string, 1?: int|string}|string>, list<array<int, bool|float|int|string|null>> given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/options.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable passed to call_user_func() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/prio.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $prioColumnName of static method rex_sql_util::organizePriorities() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/prio.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of static method rex_i18n::rawMsg() expects int|string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/prio.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of method rex_select::setName() expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/select.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function trim expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/select.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $tableName of class rex_form constructor expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/form.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of method rex_list::formatValue() expects string, bool|float|int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $hash of static method rex_login::passwordNeedsRehash() expects string, float|int<min, -1>|int<1, max>|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/backend_login.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $previousPasswords of method rex_backend_password_policy::cleanUpPreviousPasswords() expects list<array{string, int}>, array given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/backend_password_policy.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $options of function session_set_cookie_params expects array{lifetime?: int, path?: string|null, domain?: string|null, secure?: bool|null, httponly?: bool|null, samesite?: \'Lax\'|\'lax\'|\'None\'|\'none\'|\'Strict\'|\'strict\'}, array{lifetime: int|null, path: string|null, domain: string|null, secure: bool|null, httponly: bool|null, samesite: string|null} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/login.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $count of method rex_password_policy::matchesCount() expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/password_policy.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of static method rex_user_role_interface::get() expects string, float|int<min, -1>|int<1, max>|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_user::getInstance() expects (callable(mixed ...): (static|null))|null, Closure(int): (static|null) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/package.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fgets expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/package.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of method rex_package::__construct() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/plugins/plugin.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $vartype of static method rex_type::cast() expects (callable(mixed): mixed)|list<array{0: string, 1: (callable(mixed): mixed)|list<mixed>|string, 2?: mixed}>|list<BackedEnum|int|string|null>|string, non-empty-array<mixed> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/request.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method rex_response::sendContent() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $lastModified of static method rex_response::sendLastModified() expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $datetime of function strtotime expects string, float|int<min, -1>|int<1, max>|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $json of function json_decode expects string, bool|float|int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_sql_table::getInstance() expects (callable(mixed ...): (static|null))|null, Closure(int, string): static given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/table.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $sql of static method rex_sql_util::splitSqlFile() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/util.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $db of static method rex_sql::factory() expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/system_report.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of static method rex_formatter::bytes() expects int|string, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $mtime of function touch expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $atime of function touch expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $subject of function str_replace expects array<string>|string, string|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/formatter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $replacements of static method rex_i18n::getMsg() expects list<int|string>, array<int<0, max>, mixed> given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/i18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function strlen expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/log_file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $timestamp of class rex_log_entry constructor expects int, int|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/log_file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $callback of function set_error_handler expects (callable(int, string, string, int): bool)|null, Closure(mixed, mixed): void given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function feof expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fread expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $data of function fwrite expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $length of function fread expects int<1, max>, int given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket_response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $subject of function preg_match expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/stream.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $vartype of static method rex_type::cast() expects (callable(mixed): mixed)|list<array{0: string, 1: (callable(mixed): mixed)|list<mixed>|string, 2?: mixed}>|list<BackedEnum|int|string|null>|string, array<int<0, max>, mixed>|(callable(mixed): mixed)|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/type.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $subject of function preg_match expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/version.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $line of method rex_editor::getUrl() expects int|numeric-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/var_dumper.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/credits.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fgets expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/credits.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function nl2br expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/packages.license.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of function array_reverse expects array, array<mixed>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/system.log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of function is_file expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/system.log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of function is_readable expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/system.log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of static method rex_i18n::msg() expects int|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/system.log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $version of static method rex_version::isUnstable() expects string, bool|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/pages/system.report.html.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_test_instance_list_pool::getInstanceList() expects callable(mixed ...): (object|null), Closure(mixed, mixed): void given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_list_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $getInstanceCallback of static method rex_test_instance_list_pool::getInstanceList() expects callable(mixed ...): (rex_test_instance_list_pool|null), Closure(int): rex_test_instance_list_pool given.',
    'count' => 4,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_list_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $createListCallback of static method rex_test_instance_list_pool::getInstanceList() expects (callable(mixed ...): array<mixed>)|null, Closure(mixed): array{1, 2} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_list_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $createListCallback of static method rex_test_instance_list_pool::getInstanceList() expects (callable(mixed ...): array<mixed>)|null, Closure(mixed, mixed): array{} given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_list_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_test_instance_pool_base::getInstance() expects (callable(mixed ...): (rex_test_instance_pool_1|null))|null, Closure(mixed): rex_test_instance_pool_1 given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_test_instance_pool_base::getInstance() expects (callable(mixed ...): (rex_test_instance_pool_1|null))|null, Closure(mixed, mixed): void given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $createCallback of static method rex_test_instance_pool_base::getInstance() expects (callable(mixed ...): (rex_test_instance_pool_2|null))|null, Closure(mixed): rex_test_instance_pool_2 given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/base/instance_pool_trait_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $values of method rex_sql::in() expects list<int>|list<string>, list<int|string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/sql/sql_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method rex_formatter::intlDate() expects 0|1|2|3|string|null, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/formatter_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method rex_formatter::intlDateTime() expects 0|1|2|3|array{0: -1|0|1|2|3, 1: -1|0|1|2|3}|string|null, array{int, int}|int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/formatter_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method rex_formatter::intlTime() expects 0|1|2|3|string|null, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/formatter_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $timestamp of class rex_log_entry constructor expects int, int|false given.',
    'count' => 5,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/log_file_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of method rex_socket_response_test::getResponse() expects string, string|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $resource of method rex_socket_response::writeBodyTo() expects resource|string, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of class rex_socket_response constructor expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fread expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fseek expects resource, resource|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fwrite expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $body of method rex_socket_response_test::createResponseWithEncoding() expects string, string|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_response_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fread expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fseek expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/util/socket_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function addcslashes expects string, string|false given.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/var/var_test.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function htmlspecialchars expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/var/var_test.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
