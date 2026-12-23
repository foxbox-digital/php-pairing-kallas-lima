CREATE TABLE lessons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT NOT NULL,
    instructor_email TEXT NOT NULL,
    published_at TEXT,
    summary TEXT
);

CREATE TABLE queue_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    queue TEXT NOT NULL,
    data TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    claimed_until INTEGER NOT NULL DEFAULT 0,
    created_at INTEGER NOT NULL
);

CREATE INDEX queue_items_claim ON queue_items (queue, claimed_until, id);

CREATE TABLE lesson_search_index (
    lesson_id INTEGER PRIMARY KEY,
    terms TEXT NOT NULL,
    indexed_at TEXT NOT NULL
);
