<?php

namespace Redaxo\Core\Content;

/** Kind of the target of a {@see Link}. */
enum LinkType: string
{
    /** Article of the structure, `redaxo://5` or `redaxo://5#section`. */
    case Article = 'article';
    /** Medium of the media pool, `media://file.pdf`. */
    case Media = 'media';
    /** Absolute `http` or `https` URL. */
    case Url = 'url';
    /** Root-relative path of the website, `/path`. */
    case Path = 'path';
    /** E-mail address, `mailto:…`. */
    case Email = 'email';
    /** Phone number, `tel:…`. */
    case Phone = 'phone';
    /** Anchor on the current page, `#section`. */
    case Anchor = 'anchor';
}
