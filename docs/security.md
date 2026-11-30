# Security and preservation

No endpoints, settings forms, input persistence, credentials, external calls, uploads or customer-data access. Menu URLs are restricted to the local hostname, HTTP(S), unfragmented/queryless paths; credentialed URLs are rejected. Output is escaped for HTML, URL and attributes. Immediate children only; ambiguous Products roots fail closed. Browser placement uses cloned server markup, not innerHTML from external data. Stored pages and builder templates are never edited.

Admin, nonsingular, feed and preview queries are excluded. Authorized ordinary menu edits update scope and order automatically; page caches must expire/purge for changed menu output to reach cached documents. Main Menu is the discovered site-specific source, not a generic location assumption.
