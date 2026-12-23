# Foxbox AI Pairing Exercise

A small PHP application for publishing online course lessons. It is plain PHP with no framework: a front controller,
a SQLite database, a database-backed queue with a worker process, and a third-party AI provider that writes lesson
summaries. Services are wired with [PHP-DI](https://php-di.org), which autowires classes from their constructor types.
HTTP calls go through Guzzle.

Please wait for the interviewer to give you the product requirement before changing anything. You may use your
preferred AI development assistant throughout.

## Requirements

One of these:

- Docker with Compose. Nothing else to install.
- PHP 8.2 or newer with the `pdo_sqlite` extension (`php -m | grep pdo_sqlite`), and Composer.

## Run it with Docker

```bash
docker compose up
```

The first run builds the image, installs the dependencies and creates the database with four sample lessons. After
that it starts in a couple of seconds. Your project folder is mounted into the container, so edit the files on your
machine as usual; `vendor/` and `var/` appear in the folder.

In a second terminal:

```bash
docker compose exec app composer test         # run the tests
docker compose exec app composer app:setup    # reset the database and the sandbox
docker compose restart                        # after changing code the worker runs
```

- If a port is taken: `APP_PORT=9001 AI_PORT=9002 docker compose up`.
- On Linux, if your user id is not 1000: `DOCKER_UID=$(id -u) DOCKER_GID=$(id -g) docker compose up`.

## Run it without Docker

```bash
composer install
composer app:setup   # creates var/app.sqlite with four sample lessons; run it again to reset everything
composer test
composer dev
```

- If a port is taken: `APP_PORT=9001 AI_PORT=9002 composer dev`.
- Restart `composer dev` after changing code the worker runs.

## What is running

Either way, three processes start and print their logs in one terminal:

| Process     | Address                 | What it is                                                     |
|-------------|-------------------------|----------------------------------------------------------------|
| App         | `http://127.0.0.1:8765` | The application (`public/index.php`)                           |
| AI sandbox  | `http://127.0.0.1:8766` | Local copy of the third-party AI provider                      |
| Worker      |                         | One process that drains every queue in turn (`bin/worker.php`) |

The worker is a long-running process, which is why it needs a restart to pick up code changes.

## Try it

```bash
# Read a lesson
curl http://127.0.0.1:8765/lessons/1

# Publish a lesson (prints the status code and how long it took)
curl -X POST http://127.0.0.1:8765/lessons/1/publish -w '\n%{http_code} in %{time_total}s\n'

# Edit a lesson, then search for it
curl -X PATCH http://127.0.0.1:8765/lessons/2 -d '{"content": "All about webhooks."}'
curl 'http://127.0.0.1:8765/search?q=webhooks'
```

Lessons 1 to 3 are drafts and lesson 4 is already published.

The AI sandbox misbehaves at random, as the real provider does. `docs/ai-provider.md` explains how to force a
behaviour.

## Where things are

| Path                                  | What it holds                                                    |
|---------------------------------------|------------------------------------------------------------------|
| `public/index.php`                    | Front controller and routes                                      |
| `src/Controller/LessonController.php` | Lesson actions, including the publishing flow                    |
| `config/services.php`                 | Service definitions, settings and the list of queue workers      |
| `src/Queue/`                          | The queue, the worker interface and the runner                   |
| `src/Search/`                         | Search index, rebuilt by a queue worker after a lesson is edited |
| `src/Service/`                        | AI provider client and mailer                                    |
| `database/schema.sql`                 | Database schema, applied by `composer app:setup`                 |
| `docs/ai-provider.md`                 | The AI provider's API, and how to control the local sandbox      |
| `docs/BACKLOG.md`                     | Known problems the team has not got to                           |
| `tests/`                              | Test suite; it runs against an in-memory database                |
| `fake-ai/`, `bin/dev.php`, `docker/`  | Local tooling. You should not need to read or change these       |

### What you can skip

You can use these parts without reading how they are built. Start with the code your task touches, and come back here
only if you need to.

- `src/Queue/`: `createItem()` adds an item to a queue and a worker handles it. `SearchIndexWorker` is a complete example
  of a worker, and workers are registered in `config/services.php`.
- `bin/`, `docker/` and `fake-ai/`: they start the app, the worker and the AI sandbox.
- `config/services.php`: PHP-DI finds most classes from their constructor types, so a new class rarely needs an entry.

Local files written while the app runs:

- `var/mail.log` holds every email the application sent
- `var/ai-usage.log` holds every summary the AI provider billed
