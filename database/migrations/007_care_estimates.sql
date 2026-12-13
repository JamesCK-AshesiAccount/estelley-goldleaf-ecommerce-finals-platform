-- I used AI explanations and suggestions to help with this part: price snapshots. Estimates are not approved quotations or payment amounts.
ALTER TABLE estelley.care_requests
    ADD COLUMN requested_visits INTEGER CHECK (requested_visits BETWEEN 1 AND 366),
    ADD COLUMN estimate_rate_minor BIGINT CHECK (estimate_rate_minor > 0),
    ADD COLUMN estimated_total_minor BIGINT CHECK (estimated_total_minor > 0),
    ADD CONSTRAINT care_estimate_consistent CHECK (
        (requested_visits IS NULL AND estimate_rate_minor IS NULL AND estimated_total_minor IS NULL)
        OR (requested_visits IS NOT NULL AND estimate_rate_minor IS NOT NULL AND estimated_total_minor IS NOT NULL
            AND estimated_total_minor = requested_visits::bigint * estimate_rate_minor)
    );
