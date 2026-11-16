# Seed data

`seed.Run` inserts initial accounts and master records in a single transaction. It is idempotent and does not reset existing passwords or overwrite existing category/material configuration. When creating an account that is missing, its password is required through the matching environment variable; only bcrypt hashes are stored. Existing accounts do not require passwords on reruns. Existing usernames with unexpected roles and conflicting default grade-band values fail safely.

If `SEED_ACADEMIC_YEAR_START` is not set, the academic-year start is inferred from the current date using a July–June school year. Existing active academic years are retained. The global default grade scale uses KKM 75 and decimal-inclusive grade bands that preserve the integer cutoffs.
