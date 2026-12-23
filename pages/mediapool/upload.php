<?php

use Redaxo\Core\Core;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaCategory;
use Redaxo\Core\MediaPool\MediaHandler;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function Redaxo\Core\View\escape;

assert(isset($PERMALL) && is_bool($PERMALL));
assert(isset($picker) && is_string($picker));
assert(isset($rexFileCategory) && is_int($rexFileCategory));

/** @var array{types?: string, picker?: string, language?: int, media_filter?: array<string, string>} $argUrl */
$argUrl ??= [];

if (!$PERMALL && !Core::requireUser()->getComplexPerm('media')->hasCategoryPerm($rexFileCategory)) {
    $rexFileCategory = 0;
}

$mediaMethod = Request::request('media_method', 'string');
$meta = new MetaForm(new MetaContext(MetaEntity::Media, mediaCategory: $rexFileCategory > 0 ? MediaCategory::get($rexFileCategory) : null));
$csrf = CsrfToken::factory('mediapool');

$info = '';
$warnings = [];
if ('add_file' == $mediaMethod) {
    if (!$csrf->isValid()) {
        echo Message::error(I18n::msg('csrf_token_invalid'));
    } else {
        if (Request::post('save', 'boolean') || Request::post('saveandexit', 'boolean')) {
            $types = Request::post('types', 'string');

            try {
                // one or several files, all added with the same category, title and meta values
                /** @var mixed $uploaded */
                $uploaded = Core::getRequest()->files->get('file_new');
                $files = array_values(array_filter(is_array($uploaded) ? $uploaded : [$uploaded], static fn (mixed $file): bool => $file instanceof UploadedFile));
                if ([] === $files) {
                    throw new UserMessageException(I18n::msg('pool_file_not_found'));
                }

                if (!$meta->submit()) {
                    throw new UserMessageException(I18n::msg('minfo_metadata_invalid'));
                }

                // each file is handled on its own: one that fails does not keep the others from being added
                $added = [];
                foreach ($files as $file) {
                    try {
                        $added[] = MediaHandler::add([
                            'file' => $file,
                            'category_id' => $rexFileCategory ?: null,
                            'title' => Request::request('ftitle', 'string'),
                        ], $meta->values(), types: '' === $types ? [] : explode(',', $types));
                    } catch (UserMessageException $e) {
                        $warnings[] = '<b>' . escape($file->getClientOriginalName()) . '</b>: ' . $e->getMessage();
                    }
                }

                if ([] !== $added) {
                    $info = 1 === count($added) ? I18n::msg('pool_file_added') : I18n::msg('pool_files_added', (string) count($added));
                }

                // only when every file was added the form is left; otherwise it shows what happened to each file
                if ([] === $warnings) {
                    // in picker mode "save and pick" hands the new media to the overlay, see pages/mediapool/index.php
                    $picked = '' !== $picker && Request::post('saveandexit', 'boolean')
                        ? ['picked' => array_map(static fn (Media $media): string => $media->fileName, $added)]
                        : [];

                    Response::sendRedirect(Url::backendPage('mediapool/media', ['info' => $info, ...$argUrl, ...$picked]));
                }
            } catch (UserMessageException $e) {
                $warnings[] = $e->getMessage();
            }
        }
    }
}

if ('' !== $info) {
    echo Message::success($info);
}

// one message per file that could not be added
foreach ($warnings as $warning) {
    echo Message::error($warning);
}

echo View::mediaPoolMediaForm(I18n::msg('pool_file_insert'), I18n::msg('pool_file_upload'), $rexFileCategory, true, true, $meta);
