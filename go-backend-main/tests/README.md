# Tests

Run the suite with:

```sh
go test ./...
```

PostgreSQL integration tests read `TEST_DATABASE_URL`. When it is unset, those tests skip. When set, each test creates a uniquely named schema, applies `migrations/000001_initial_schema.up.sql`, seeds it, and drops only that schema during cleanup. Use a disposable test database account that can create/drop schemas and install `pgcrypto` if it is not already available.

Integration coverage includes idempotent seeding and bcrypt login, student CRUD/duplicate NIS, transactional attendance and summary, assessment score boundaries and bulk rollback, Tahfidz values and bulk rollback, report calculations and semester isolation, and role/resource authorization. Unit tests cover grade boundaries, KKM, malformed scales, and annual report aggregation.
