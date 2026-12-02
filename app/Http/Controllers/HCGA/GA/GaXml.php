<?php

namespace App\Http\Controllers\HCGA\GA;

trait GaXml
{
    protected function xml($value)
    {
        $raw = (string) $value;
        $clean = @preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $raw);
        if ($clean === null) {
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $raw);
        }

        return htmlspecialchars((string) $clean, ENT_QUOTES, 'UTF-8');
    }

    protected function xmlHeader()
    {
        if (!headers_sent()) {
            header('Content-type: text/xml; charset=UTF-8');
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    }
}
