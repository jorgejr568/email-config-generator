-- Tables for the email config tutorial generator (SQLite).
-- The tutorial catalog (templates/tutorials/*.html.twig) is the source of truth for
-- which tutorials exist; only the log + analytics tables are persisted.

CREATE TABLE IF NOT EXISTS CE_log (
    id_log     INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL,
    tutorial   TEXT NOT NULL,
    data_hora  TEXT NOT NULL,
    IP         TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_log_tutorial ON CE_log(tutorial);

CREATE TABLE IF NOT EXISTS CE_analytics (
    id_analytic INTEGER PRIMARY KEY AUTOINCREMENT,
    id_log      INTEGER NOT NULL,
    funcionou   INTEGER NOT NULL,
    FOREIGN KEY (id_log) REFERENCES CE_log(id_log)
);
CREATE INDEX IF NOT EXISTS idx_an_log ON CE_analytics(id_log);
