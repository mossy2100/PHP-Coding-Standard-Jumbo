<?php

// Dead code after a case that returns a closure.
switch ($mode) {
    case 1:
        return function () {
            return 1;
        };
        echo 'dead';
}
