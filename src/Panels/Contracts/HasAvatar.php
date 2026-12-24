<?php

declare(strict_types=1);

namespace Duo\Panels\Contracts;

/** For a user model with a photo. Without one, the initials are shown. */
interface HasAvatar
{
    /** The address of the photo, or null. */
    public function panelAvatar(): ?string;
}
