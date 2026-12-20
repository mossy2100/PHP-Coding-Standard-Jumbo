<?php

function assertions(Repository $repo): void
{
    /** @var User $user */
    $user = $repo->find(1);
    run($user);

    // Not fixed, or only in part.
    /** @var User $user The signed-in user. */
    $user = $repo->find(1);

    /**
     * @var User $user
     *     The signed-in user.
     */
    $user = $repo->find(1);

    /**
     * @var User $user The signed-in user.
     * @var Role $role
     */
    [$user, $role] = $repo->findWithRole(1);

    /**
     * The signed-in user.
     *
     * @var User $user
     */
    $user = $repo->find(1);

    /** @var list<int> $ids The IDs. */
    $ids = $repo->ids();
}
