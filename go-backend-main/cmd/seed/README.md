# Seed command

After applying SQL migrations, configure database values and the four required seed passwords in `.env` (or the process environment), then run:

```sh
go run ./cmd/seed
```

The command loads `.env` without overriding variables already present in the process, connects to PostgreSQL, and runs all seed inserts in one transaction. Rerunning it is safe: existing accounts are not reset and existing master records are preserved.
