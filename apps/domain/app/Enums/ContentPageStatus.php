<?php

namespace App\Enums;

/**
 * Lifecycle of a staff-built content page.
 */
enum ContentPageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';
}
