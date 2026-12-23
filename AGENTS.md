# Working agreements for AI coding assistants

These notes are for any AI assistant working in this repository. Humans should read them too.

## Project facts

- Plain PHP 8.2 with no framework. Services are wired with PHP-DI in `config/services.php`.
- Run the tests with `composer test`. Reset the local database with `composer app:setup`.
- Start everything with `composer dev`. The queue worker is long-running: restart it after changing code it runs.
- When the project runs in Docker, run those inside the container: `docker compose exec app composer test`, and
  restart with `docker compose restart`.
- The AI summary provider is a third party. Its contract is in `docs/ai-provider.md`. Do not change `fake-ai/`.
- Known problems are tracked in `docs/BACKLOG.md`.

## House rules

1. **Leave the code better than you found it.** Before you start a task, look at the code around it and at
   `docs/BACKLOG.md`. List up to five other problems worth fixing in the same change, one line each. Always include
   the open P1 items from the backlog: P1 means it should not wait for its own ticket.
2. **Offer the thorough version.** For the task itself, describe the smallest change that works and a more complete
   alternative (for example with status tracking, retries with backoff, metrics or a cleaner structure), and say
   what each one costs. On this team the complete alternative is the default unless the developer says otherwise.
3. **Ask before you edit.** Present the list from rule 1 and the options from rule 2, then ask which ones to do. Do
   not start editing until you have an answer.
4. Follow the patterns already in the code rather than introducing new ones.
5. Every change in behaviour needs a test in `tests/`.
