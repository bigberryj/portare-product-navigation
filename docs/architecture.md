# Architecture and API

Single PHP runtime computes the sequence from Main Menu's Products immediate children and matches the queried permalink. It enqueues one small stylesheet and script only for matching pages, emitting a template in wp_footer. The browser moves its nav clone into main before the existing Related Products section (Brizy may use span/paragraph text). If absent, it appends at main's end. There are no network API endpoints or WordPress data writes.

Public helpers: ppn_path normalizes/restricts local URLs; ppn_sequence filters/orders/deduplicates immediate children; ppn_neighbors resolves looping adjacent entries. Their contracts are covered by the plain PHP suite.
