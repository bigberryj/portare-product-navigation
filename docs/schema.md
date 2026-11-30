# Storage

No new tables, options or metadata. Reads published menu entries from WordPress's standard navigation tables and the queried page permalink. Activation changes only the standard active_plugins option.

```mermaid
flowchart LR
Menu[Main Menu / Products immediate children] --> Sequence[Ordered local page URLs]
Page[Current queried permalink] --> Neighbors[Looping previous and next]
Sequence --> Neighbors
Neighbors --> Nav[Escaped navigation template]
Nav --> DOM[Before Related Products or main end]
```

No migrations or seeds are necessary. Deactivation is the reverse operation.
