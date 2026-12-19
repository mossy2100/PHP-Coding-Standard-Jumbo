<?php

// No namespace: a compound namespace or a list isn't read, as the parent reads only its first name, and deletes the
// whole statement. Jumbo.Namespaces.OneImportPerStatement splits it.
use Vendor\Package\{
    // The request.
    Request,
    Response,
};
use ArrayObject, // The list.
    Vendor\Package\Other;

// A global class on its own is still reported, and removed.
use DateTime;

new Response(new Request(), new ArrayObject(), new Other(), new DateTime());
