<?php
// -----------------------------------------------------------------------------
//  TranslationsUI.php
//
//  This file exposes a helper function used to translate static UI strings
//  throughout the TRAMANN LINGUA application. It defines a nested array
//  structure where each supported language (identified by its ISO code) maps
//  onto a set of UI labels. Whenever a translation for a requested key is
//  missing in the selected language, the English fallback is used. Feel free
//  to extend this file with additional languages or labels.
// -----------------------------------------------------------------------------

/**
 * Return a translated string for the given key and language.
 *
 * @param string $key  Identifier for the UI string (e.g. 'start').
 * @param string $lang ISO 639‑1 code representing the language. Supported
 *                     languages are: 'en' (English), 'de' (German),
 *                     'la' (Latin), 'es' (Spanish) and 'fr' (French).
 * @return string
 */
function getUIString(string $key, string $lang = 'en'): string
{
    $strings = [
        'en' => [
            'title'               => 'TRAMANN LINGUA',
            'own_language'        => 'Own language',
            'language_to_learn'   => 'Language to learn',
            'level'               => 'Level',
            'level_placeholder'   => '0 to 100',
            'darkmode'            => 'Dark mode',
            'lightmode'           => 'Light mode',
            'start'               => 'START',
            'contact'             => 'CONTACT',
            'open_source_code'    => 'OPEN SOURCE CODE',
            'imprint'             => 'IMPRINT',
            'data_security'       => 'DATA SECURITY',
            'terms'               => 'GENERAL TERMS OF SERVICE',
            'menu'                => 'menu',
            'points'              => 'points',
            'return'              => 'RETURN',
            'all'                 => 'ALL',
            'level_up'            => 'LEVEL UP!',
            'score_today'         => 'points today'
        ],
        'de' => [
            'title'               => 'TRAMANN LINGUA',
            'own_language'        => 'Eigene Sprache',
            'language_to_learn'   => 'Zu lernende Sprache',
            'level'               => 'Level',
            'level_placeholder'   => '0 bis 100',
            'darkmode'            => 'Dunkelmodus',
            'lightmode'           => 'Hellmodus',
            'start'               => 'START',
            'contact'             => 'KONTAKT',
            'open_source_code'    => 'QUELLEN',
            'imprint'             => 'IMPRESSUM',
            'data_security'       => 'DATENSCHUTZ',
            'terms'               => 'AGB',
            'menu'                => 'Menü',
            'points'              => 'Punkte',
            'return'              => 'ZURÜCK',
            'all'                 => 'ALLE',
            'level_up'            => 'LEVEL UP!',
            'score_today'         => 'Punkte heute'
        ],
        'la' => [
            'title'               => 'TRAMANN LINGUA',
            'own_language'        => 'Lingua propria',
            'language_to_learn'   => 'Lingua discenda',
            'level'               => 'Gradus',
            'level_placeholder'   => '0 ad 100',
            'darkmode'            => 'Modus obscurus',
            'lightmode'           => 'Modus clarus',
            'start'               => 'START',
            'contact'             => 'CONTACTUS',
            'open_source_code'    => 'CODICES',
            'imprint'             => 'IMPRINTUM',
            'data_security'       => 'SECURITAS DATAE',
            'terms'               => 'CONDITIONES GENERALES',
            'menu'                => 'Menu',
            'points'              => 'Puncta',
            'return'              => 'RETRO',
            'all'                 => 'OMNIA',
            'level_up'            => 'GRADUS SUPERIOR!',
            'score_today'         => 'puncta hodie'
        ],
        'es' => [
            'title'               => 'TRAMANN LINGUA',
            'own_language'        => 'Idioma propio',
            'language_to_learn'   => 'Idioma a aprender',
            'level'               => 'Nivel',
            'level_placeholder'   => '0 a 100',
            'darkmode'            => 'Modo oscuro',
            'lightmode'           => 'Modo claro',
            'start'               => 'INICIAR',
            'contact'             => 'CONTACTO',
            'open_source_code'    => 'CÓDIGO ABIERTO',
            'imprint'             => 'IMPRESIÓN',
            'data_security'       => 'SEGURIDAD DE DATOS',
            'terms'               => 'TÉRMINOS GENERALES',
            'menu'                => 'menú',
            'points'              => 'puntos',
            'return'              => 'VOLVER',
            'all'                 => 'TODOS',
            'level_up'            => '¡SUBIR DE NIVEL!',
            'score_today'         => 'puntos hoy'
        ],
        'fr' => [
            'title'               => 'TRAMANN LINGUA',
            'own_language'        => 'Langue maternelle',
            'language_to_learn'   => 'Langue à apprendre',
            'level'               => 'Niveau',
            'level_placeholder'   => '0 à 100',
            'darkmode'            => 'Mode sombre',
            'lightmode'           => 'Mode clair',
            'start'               => 'COMMENCER',
            'contact'             => 'CONTACT',
            'open_source_code'    => 'CODE SOURCE',
            'imprint'             => 'MENTIONS LÉGALES',
            'data_security'       => 'CONFIDENTIALITÉ',
            'terms'               => 'CONDITIONS GÉNÉRALES',
            'menu'                => 'menu',
            'points'              => 'points',
            'return'              => 'RETOUR',
            'all'                 => 'TOUS',
            'level_up'            => 'NIVEAU SUPÉRIEUR !',
            'score_today'         => 'points aujourd\'hui'
        ],
    ];
    return $strings[$lang][$key] ?? ($strings['en'][$key] ?? $key);
}