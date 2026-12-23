<?php

declare(strict_types=1);

use Foxbox\Pairing\App;
use Foxbox\Pairing\Database;
use Foxbox\Pairing\Repository\LessonRepository;
use Foxbox\Pairing\Search\LessonSearchIndex;

require dirname(__DIR__) . '/vendor/autoload.php';

$var = dirname(__DIR__) . '/var';
is_dir($var) || mkdir($var, 0777, true);

// Start from a clean slate: database, mail log and AI sandbox state.
foreach (glob($var . '/*') ?: [] as $file) {
    is_file($file) && unlink($file);
}

$app = App::boot();
Database::install($app->get(PDO::class));

$repository = $app->get(LessonRepository::class);
$searchIndex = $app->get(LessonSearchIndex::class);

$lessons = [
    [
        'Introduction to HTTP APIs',
        'HTTP APIs let two systems exchange data over the web. In this lesson we look at requests, responses, '
        . 'status codes and headers, and we call a public API from the command line.',
        'ana.instructor@example.com',
    ],
    [
        'Testing PHP Applications',
        'Automated tests give you the confidence to change code. We cover unit tests, test doubles, and how to '
        . 'decide what is worth testing first in an existing codebase. Then we run them in CI on every push.',
        'ana.instructor@example.com',
    ],
    [
        'Caching Strategies for Busy Sites',
        'Caching trades freshness for speed. This lesson compares page, fragment and object caching, and explains '
        . 'how to invalidate each of them safely.',
        'bruno.instructor@example.com',
    ],
    [
        'Writing Accessible Course Content',
        'Accessible content reaches more learners. We review headings, alternative text, colour contrast and '
        . 'captions, with a checklist you can apply to every lesson you publish.',
        'bruno.instructor@example.com',
    ],
];

foreach ($lessons as [$title, $content, $email]) {
    $lesson = $repository->create($title, $content, $email);
    $searchIndex->index($lesson);
}

// Lesson 4 was published a while ago.
$published = $repository->find(4);
$published->publishedAt = new DateTimeImmutable('-3 days');
$published->summary = 'In this lesson: Accessible content reaches more learners.';
$repository->save($published);

echo 'Database ready with ' . count($lessons) . ' lessons (1 to 3 are drafts, 4 is published).' . PHP_EOL;
echo 'Next: composer test, then composer dev.' . PHP_EOL;
