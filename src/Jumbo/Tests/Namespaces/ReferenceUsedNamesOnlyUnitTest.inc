<?php

// A compound namespace: the file is skipped until Jumbo.Namespaces.OneImportPerStatement splits it, as the parent
// reads Http\Request as a reference.
use Vendor\Package\{
    Http\Request,
    Response,
};

new Response(new Request());
new \Vendor\Other\Thing();
