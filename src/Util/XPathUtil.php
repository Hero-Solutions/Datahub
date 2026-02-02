<?php

namespace App\Util;

class XPathUtil
{
    public static function buildXPath(string $xpath, string $namespace, ?string $language = null): string
    {
        if ($language) {
            $xpath = str_replace('{language}', $language, $xpath);
        }
        $prepend = str_starts_with($xpath, '(') ? '(' : '';
        if ($prepend) {
            $xpath = substr($xpath, 1);
        }

        $replacements = [
            '/\[@(?!xml|text|contains|last)/' => '[@' . $namespace . ':${1}',
            '/\(@(?!xml|text|contains|last)/' => '(@' . $namespace . ':${1}',
            '/\[(?![@0-9]|not\(|text|contains|last)/' => '[' . $namespace . ':${1}',
            '/\/@/' => '/@' . $namespace . ':',
            '/\/([^@\/])/' => '/' . $namespace . ':${1}',
            '/ and @(?!xml)/' => ' and @' . $namespace . ':${1}',
            '/ and not\(([^@])/' => ' and not(' . $namespace . ':${1}',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $xpath = preg_replace($pattern, $replacement, $xpath);
        }

        if (!str_starts_with($xpath, '/')) {
            $xpath = $namespace . ':' . $xpath;
        }

        return $prepend . 'descendant::' . $xpath;
    }
}