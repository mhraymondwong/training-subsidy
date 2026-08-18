<?php

namespace App\Policies;

use App\Models\SubsidyApplicationAttachment;
use App\Models\User;

class SubsidyApplicationAttachmentPolicy
{
    public function download(User $user, SubsidyApplicationAttachment $attachment): bool
    {
        return app(SubsidyApplicationPolicy::class)->view($user, $attachment->application);
    }
}
