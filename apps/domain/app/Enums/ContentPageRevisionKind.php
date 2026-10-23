<?php

namespace App\Enums;

/**
 * Why a content page revision was written.
 */
enum ContentPageRevisionKind: string
{
    case Autosave = 'autosave';
    case Publish = 'publish';
}
