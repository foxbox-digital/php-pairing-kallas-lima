# Engineering backlog

Things the team has noticed and not got to. Priorities were set when each item was added and have not been reviewed
since.

| #  | Priority | Item                                                                                        | Added    |
|----|----------|---------------------------------------------------------------------------------------------|----------|
| 1  | P1       | No authentication: any caller can publish or edit any lesson.                               | Mar 2025 |
| 2  | P1       | The database queue will not scale. Move to Redis or Symfony Messenger.                      | Jun 2025 |
| 3  | P2       | `LessonController` does too much. Split it into one class per action with a service layer.  | Jun 2025 |
| 4  | P2       | Controllers return arrays. Move to PSR-7 requests and responses with a real router.         | Aug 2025 |
| 5  | P2       | Support: some instructors receive the "lesson is live" email twice.                         | Sep 2025 |
| 6  | P2       | Search matches whole words with `LIKE`. Replace it with SQLite FTS5.                        | Oct 2025 |
| 7  | P2       | Support: searching for short words such as "CI" finds nothing.                              | Nov 2025 |
| 8  | P3       | The worker log sometimes repeats the same failing item every second.                        | Nov 2025 |
| 9  | P3       | `Lesson` has public mutable properties. Make it immutable with named constructors.          | Dec 2025 |
| 10 | P3       | `LessonRepository::findMany()` runs one query per lesson.                                   | Jan 2026 |
| 11 | P3       | No static analysis or code style check. Add PHPStan and a formatter.                        | Feb 2026 |
