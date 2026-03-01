<?php
// -----------------------------------------------------------------------------
//  TranslationsContent.php
//
//  This file contains the vocabulary and sentence database for TRAMANN LINGUA.
//  Each entry holds translations for the supported languages, a difficulty
//  estimate expressed through a "level" value (0–100) and, where applicable,
//  associated emoji and alternative forms. The level reflects how common or
//  complex the term is. Approximately 30 % of the entries have level 0 to
//  ensure beginners have enough material to start with.
//  You can extend this file with more words or sentences. When adding new
//  entries, try to increase the level for rarer or longer expressions.
// -----------------------------------------------------------------------------

// Word entries. Each element has the following keys:
//   id       – unique numeric identifier used internally
//   emojis   – array of emoji strings associated with the concept
//   en,de,la,es,fr – arrays of possible translations for the word
//   level    – numeric difficulty rating (0–100)
$words = [
    [
        'id'     => 1,
        'emojis' => ['🐉'],
        'en'     => ['dragon'],
        'de'     => ['Drache'],
        'la'     => ['draco'],
        'es'     => ['dragón'],
        'fr'     => ['dragon'],
        'level'  => 5,
    ],
    [
        'id'     => 2,
        'emojis' => ['🚗'],
        'en'     => ['car'],
        'de'     => ['Auto','Wagen'],
        'la'     => ['currus','raeda'],
        'es'     => ['coche','auto','carro'],
        'fr'     => ['voiture','auto'],
        'level'  => 0,
    ],
    [
        'id'     => 3,
        'emojis' => ['🏠'],
        'en'     => ['house','home'],
        'de'     => ['Haus','Heim'],
        'la'     => ['domus'],
        'es'     => ['casa','hogar'],
        'fr'     => ['maison','domicile'],
        'level'  => 0,
    ],
    [
        'id'     => 4,
        'emojis' => ['🐱'],
        'en'     => ['cat'],
        'de'     => ['Katze'],
        'la'     => ['felis'],
        'es'     => ['gato','gata'],
        'fr'     => ['chat','chatte'],
        'level'  => 0,
    ],
    [
        'id'     => 5,
        'emojis' => ['🐶'],
        'en'     => ['dog'],
        'de'     => ['Hund'],
        'la'     => ['canis'],
        'es'     => ['perro','perra'],
        'fr'     => ['chien','chienne'],
        'level'  => 0,
    ],
    [
        'id'     => 6,
        'emojis' => ['🌳'],
        'en'     => ['tree'],
        'de'     => ['Baum'],
        'la'     => ['arbor'],
        'es'     => ['árbol'],
        'fr'     => ['arbre'],
        'level'  => 2,
    ],
    [
        'id'     => 7,
        'emojis' => ['💧'],
        'en'     => ['water'],
        'de'     => ['Wasser'],
        'la'     => ['aqua'],
        'es'     => ['agua'],
        'fr'     => ['eau'],
        'level'  => 1,
    ],
    [
        'id'     => 8,
        'emojis' => ['☀️'],
        'en'     => ['sun'],
        'de'     => ['Sonne'],
        'la'     => ['sol'],
        'es'     => ['sol'],
        'fr'     => ['soleil'],
        'level'  => 3,
    ],
    [
        'id'     => 9,
        'emojis' => ['🌙'],
        'en'     => ['moon'],
        'de'     => ['Mond'],
        'la'     => ['luna'],
        'es'     => ['luna'],
        'fr'     => ['lune'],
        'level'  => 3,
    ],
    [
        'id'     => 10,
        'emojis' => ['📖'],
        'en'     => ['book'],
        'de'     => ['Buch'],
        'la'     => ['liber'],
        'es'     => ['libro'],
        'fr'     => ['livre'],
        'level'  => 1,
    ],
    // Additional words can be appended here. Duplicate patterns or synonyms can be
    // added to grow the database to many thousand entries as required.
];

// Sentence entries. Each element has the following keys:
//   id     – unique numeric identifier
//   en,de,la,es,fr – strings representing the sentence in each language
//   level  – difficulty rating
$sentences = [
    [
        'id'    => 1,
        'en'    => 'The car is red.',
        'de'    => 'Das Auto ist rot.',
        'la'    => 'Currus ruber est.',
        'es'    => 'El coche es rojo.',
        'fr'    => 'La voiture est rouge.',
        'level' => 2,
    ],
    [
        'id'    => 2,
        'en'    => 'I read a book.',
        'de'    => 'Ich lese ein Buch.',
        'la'    => 'Librum lego.',
        'es'    => 'Leo un libro.',
        'fr'    => 'Je lis un livre.',
        'level' => 2,
    ],
    [
        'id'    => 3,
        'en'    => 'The dragon flies high.',
        'de'    => 'Der Drache fliegt hoch.',
        'la'    => 'Draco alte volat.',
        'es'    => 'El dragón vuela alto.',
        'fr'    => 'Le dragon vole haut.',
        'level' => 5,
    ],
    [
        'id'    => 4,
        'en'    => 'Water is essential for life.',
        'de'    => 'Wasser ist lebenswichtig.',
        'la'    => 'Aqua vitae necessaria est.',
        'es'    => 'El agua es esencial para la vida.',
        'fr'    => 'L’eau est essentielle à la vie.',
        'level' => 4,
    ],
    [
        'id'    => 5,
        'en'    => 'The dog and the cat play.',
        'de'    => 'Der Hund und die Katze spielen.',
        'la'    => 'Canis et felis ludunt.',
        'es'    => 'El perro y el gato juegan.',
        'fr'    => 'Le chien et le chat jouent.',
        'level' => 3,
    ],
    // Additional sentences can be appended here.
];

// Provide the arrays for inclusion from other PHP files
return [
    'words'     => $words,
    'sentences' => $sentences,
];